<?php

namespace App\Livewire\Relatorios;

use App\Models\LancamentoFinanceiro;
use App\Models\Prazo;
use App\Models\Processo;
use App\Support\Csv;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class RelatorioIndex extends Component
{
    #[Url]
    public string $aba = 'prazos'; // prazos, processos, financeiro

    #[Url]
    public string $de = '';

    #[Url]
    public string $ate = '';

    #[Url]
    public int $parado = 60;

    public function boot(): void
    {
        Gate::authorize('relatorios.ver');
    }

    public function mount(): void
    {
        $this->de = $this->de ?: today()->startOfMonth()->format('Y-m-d');
        $this->ate = $this->ate ?: today()->endOfMonth()->format('Y-m-d');
    }

    public function exportar()
    {
        $dados = $this->dados();

        $linhas = match ($this->aba) {
            'processos' => [['Processo', 'Cliente', 'Advogado', 'Área', 'Último andamento', 'Dias parado'],
                ...$dados['parados']->map(fn ($p) => [$p['numero'], $p['cliente'], $p['advogado'], $p['area'], $p['ultimo'] ?? 'nenhum', $p['dias']])->all()],
            'financeiro' => [['Vencimento', 'Tipo', 'Descrição', 'Cliente', 'Status', 'Valor', 'Valor pago'],
                ...$dados['lancamentos']->map(fn ($l) => [
                    $l->vencimento?->format('d/m/Y'), $l->tipo, $l->descricao, $l->cliente?->nome, str_replace('_', ' ', $l->status),
                    number_format((float) $l->valor, 2, ',', ''), number_format((float) $l->valor_pago, 2, ',', ''),
                ])->all()],
            default => [['Vencimento', 'Prazo', 'Processo', 'Responsável', 'Situação', 'Cumprido em'],
                ...$dados['prazos']->map(fn ($p) => [
                    $p->data_prazo->format('d/m/Y'), $p->titulo, $p->processo?->numero_processo, $p->responsavel?->name,
                    $this->situacao($p), $p->concluido_em?->format('d/m/Y'),
                ])->all()],
        };

        $csv = Csv::gerar($linhas);

        return response()->streamDownload(
            function () use ($csv) { echo $csv; },
            "relatorio-{$this->aba}-".today()->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    public function render()
    {
        return view('livewire.relatorios.relatorio-index', $this->dados());
    }

    private function dados(): array
    {
        if (! in_array($this->aba, ['prazos', 'processos', 'financeiro'], true)) {
            $this->aba = 'prazos';
        }

        return match ($this->aba) {
            'processos'  => $this->processos(),
            'financeiro' => $this->financeiro(),
            default      => $this->prazos(),
        };
    }

    /** @return array{0: string, 1: string} datas válidas, na ordem certa */
    private function periodo(): array
    {
        $ler = function (string $texto, Carbon $padrao) {
            return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                ? $texto
                : $padrao->format('Y-m-d');
        };

        $datas = [$ler($this->de, today()->startOfMonth()), $ler($this->ate, today()->endOfMonth())];
        sort($datas);

        return $datas;
    }

    private function situacao(Prazo $prazo): string
    {
        if ($prazo->status === 'cumprido') {
            return $prazo->concluido_em && $prazo->concluido_em->startOfDay()->gt($prazo->data_prazo)
                ? 'Cumprido com atraso'
                : 'Cumprido no prazo';
        }

        if ($prazo->status === 'cancelado') {
            return 'Cancelado';
        }

        return $prazo->data_prazo->lt(today()) ? 'Atrasado' : 'Pendente';
    }

    private function prazos(): array
    {
        [$de, $ate] = $this->periodo();

        $prazos = Prazo::where('escritorio_id', Auth::user()->escritorio_id)
            ->whereDate('data_prazo', '>=', $de)->whereDate('data_prazo', '<=', $ate)
            ->with(['processo', 'responsavel'])
            ->orderBy('data_prazo')->get();

        $situacoes = ['Cumprido no prazo', 'Cumprido com atraso', 'Pendente', 'Atrasado'];
        $contar = fn (Collection $grupo) => collect($situacoes)
            ->mapWithKeys(fn ($s) => [$s => $grupo->filter(fn ($p) => $this->situacao($p) === $s)->count()])->all();

        return [
            'prazos'          => $prazos,
            'situacoes'       => $situacoes,
            'totais'          => $contar($prazos),
            'porResponsavel'  => $prazos->groupBy(fn ($p) => $p->responsavel?->name ?? 'Sem responsável')->map($contar)->sortKeys(),
            'situacaoDe'      => $prazos->mapWithKeys(fn ($p) => [$p->id => $this->situacao($p)]),
        ];
    }

    private function processos(): array
    {
        $dias = max(1, min(3650, $this->parado));

        $todos = Processo::where('escritorio_id', Auth::user()->escritorio_id)
            ->with(['cliente', 'advogado'])
            ->withMax('movimentacoes', 'data')
            ->get();

        $contar = fn (callable $por) => $todos->groupBy($por)->map->count()->sortDesc();

        $parados = $todos->where('status', 'ativo')->map(function (Processo $p) {
            $ultimo = $p->movimentacoes_max_data ? Carbon::parse($p->movimentacoes_max_data)->startOfDay() : null;
            $referencia = $ultimo ?? $p->created_at->copy()->startOfDay();

            return [
                'id' => $p->id,
                'numero' => $p->numero_processo ?: 'Proc. #'.$p->id,
                'cliente' => $p->cliente?->nome,
                'advogado' => $p->advogado?->name,
                'area' => $p->area,
                'ultimo' => $ultimo?->format('d/m/Y'),
                'dias' => max(0, (int) $referencia->diffInDays(today())),
            ];
        })->filter(fn ($p) => $p['dias'] >= $dias)->sortByDesc('dias')->values();

        return [
            'total'       => $todos->count(),
            'porStatus'   => $contar(fn ($p) => ucfirst($p->status)),
            'porArea'     => $contar(fn ($p) => $p->area ? ucfirst($p->area) : 'Sem área'),
            'porAdvogado' => $contar(fn ($p) => $p->advogado?->name ?? 'Sem advogado'),
            'parados'     => $parados,
        ];
    }

    private function financeiro(): array
    {
        Gate::authorize('financeiro.gerir');

        [$de, $ate] = $this->periodo();
        $base = fn () => LancamentoFinanceiro::where('escritorio_id', Auth::user()->escritorio_id)
            ->where('status', '!=', 'cancelado')->with('cliente');

        $lancamentos = $base()->whereDate('vencimento', '>=', $de)->whereDate('vencimento', '<=', $ate)
            ->orderBy('vencimento')->get();

        $somar = fn (Collection $g) => [
            'receita_prevista' => (float) $g->where('tipo', 'receita')->sum('valor'),
            'receita_recebida' => (float) $g->where('tipo', 'receita')->sum('valor_pago'),
            'despesa_prevista' => (float) $g->where('tipo', 'despesa')->sum('valor'),
            'despesa_paga'     => (float) $g->where('tipo', 'despesa')->sum('valor_pago'),
        ];

        // inadimplência olha tudo o que já venceu, não só o período escolhido
        $atrasados = $base()->where('tipo', 'receita')->whereIn('status', ['pendente', 'pago_parcial'])
            ->whereDate('vencimento', '<', today())->get()
            ->groupBy(fn ($l) => $l->cliente?->nome ?? 'Sem cliente')
            ->map(fn ($g) => [
                'parcelas' => $g->count(),
                'valor' => (float) $g->sum(fn ($l) => (float) $l->valor - (float) $l->valor_pago),
                'desde' => $g->min('vencimento'),
            ])->sortByDesc('valor');

        return [
            'lancamentos' => $lancamentos,
            'totais'      => $somar($lancamentos),
            'porMes'      => $lancamentos->groupBy(fn ($l) => $l->vencimento->format('m/Y'))->map($somar),
            'atrasados'   => $atrasados,
        ];
    }
}
