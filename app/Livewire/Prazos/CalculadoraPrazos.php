<?php

namespace App\Livewire\Prazos;

use Illuminate\Support\Facades\Gate;
use App\Domain\Prazos\CalculadoraPrazo;
use App\Domain\Prazos\Calendario;
use App\Domain\Prazos\MarcoInicial;
use App\Domain\Prazos\ResultadoPrazo;
use App\Livewire\Concerns\ValidaDoEscritorio;
use App\Models\CalendarioForense;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.app')]
class CalculadoraPrazos extends Component
{
    use ValidaDoEscritorio;

    #[Url(as: 'processo')]
    public ?int $processo_id = null;

    public string $marco = 'disponibilizacao';
    #[Url(as: 'data')]
    public string $data = '';
    public ?int $dias = 15;
    public string $abrangencia = '';

    public string $titulo = '';
    public string $prioridade = 'alta';
    public ?string $data_interna = null;
    public ?int $responsavel_id = null;

    /** Travado: o navegador não consegue alterar o resultado calculado. */
    #[Locked]
    public ?array $resultado = null;

    public ?string $salvo = null;

    public function mount(): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->data)) {
            $this->data = now()->format('Y-m-d');
        }
        $this->responsavel_id = Auth::id();
        $this->aplicarProcesso();
    }

    public function updated(string $campo): void
    {
        if ($campo === 'processo_id') {
            $this->aplicarProcesso();
            $this->resultado = null;
        }

        if (in_array($campo, ['marco', 'data', 'dias', 'abrangencia'], true)) {
            $this->resultado = null;
            $this->salvo = null;
        }
    }

    public function calcular(): void
    {
        $this->validate($this->regrasDoCalculo());
        $this->salvo = null;

        try {
            $this->resultado = $this->executar()->toArray();
        } catch (InvalidArgumentException|RuntimeException $erro) {
            $this->resultado = null;
            $this->addError('data', $erro->getMessage());
        }
    }

    public function confirmar(): void
    {
        Gate::authorize('prazos.confirmar');

        if ($this->resultado === null) {
            return;
        }

        $this->validate($this->regrasDoCalculo() + [
            'titulo'         => ['required', 'string', 'max:255'],
            'prioridade'     => ['required', 'in:baixa,media,alta'],
            'processo_id'    => ['nullable', $this->doEscritorio('processos')],
            'responsavel_id' => ['nullable', $this->doEscritorio('users')],
            'data_interna'   => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$this->resultado['vencimento']],
        ]);

        // Recalcula na hora de gravar: o calendário pode ter mudado desde a consulta.
        try {
            $atual = $this->executar()->toArray();
        } catch (InvalidArgumentException|RuntimeException $erro) {
            $this->resultado = null;
            $this->addError('data', $erro->getMessage());

            return;
        }

        if ($atual['vencimento'] !== $this->resultado['vencimento']) {
            $this->resultado = $atual;
            $this->addError('titulo', 'O calendário mudou e o vencimento também. Confira a nova data antes de confirmar.');

            return;
        }

        Prazo::create([
            'escritorio_id'   => Auth::user()->escritorio_id,
            'processo_id'     => $this->processo_id,
            'responsavel_id'  => $this->responsavel_id,
            'titulo'          => $this->titulo,
            'tipo'            => 'processual',
            'data_prazo'      => $this->data_interna ?: $atual['vencimento'],
            'data_fatal'      => $atual['vencimento'],
            'prioridade'      => $this->prioridade,
            'status'          => 'pendente',
            'memoria_calculo' => $atual + ['abrangencia' => $this->abrangencia ?: null],
            'confirmado_por'  => Auth::id(),
            'confirmado_em'   => now(),
        ]);

        $this->salvo = 'Prazo salvo com vencimento em '
            .date('d/m/Y', strtotime($atual['vencimento'])).'.';
        $this->reset(['titulo', 'data_interna', 'resultado']);
    }

    public function render()
    {
        $eid = Auth::user()->escritorio_id;

        return view('livewire.prazos.calculadora-prazos', [
            'marcos'       => MarcoInicial::cases(),
            'processos'    => Processo::where('escritorio_id', $eid)->with('cliente')->orderByDesc('id')->get(),
            'responsaveis' => User::where('escritorio_id', $eid)->orderBy('name')->get(),
            'abrangencias' => CalendarioForense::where('escritorio_id', $eid)
                ->whereNotNull('abrangencia')->distinct()->orderBy('abrangencia')->pluck('abrangencia'),
        ]);
    }

    private function regrasDoCalculo(): array
    {
        return [
            'marco'       => ['required', Rule::enum(MarcoInicial::class)],
            'data'        => ['required', 'date_format:Y-m-d'],
            'dias'        => ['required', 'integer', 'between:1,365'],
            'abrangencia' => ['nullable', 'string', 'max:60'],
        ];
    }

    private function executar(): ResultadoPrazo
    {
        $ocorrencias = CalendarioForense::where('escritorio_id', Auth::user()->escritorio_id)
            ->where(fn ($q) => $q->whereNull('abrangencia')->orWhere('abrangencia', $this->abrangencia))
            ->get()
            ->map(fn (CalendarioForense $item) => $item->paraDominio())
            ->all();

        return (new CalculadoraPrazo(new Calendario($ocorrencias)))
            ->calcular(MarcoInicial::from($this->marco), $this->data, (int) $this->dias);
    }

    /** Valida o processo escolhido e sugere o tribunal dele, se houver datas cadastradas. */
    private function aplicarProcesso(): void
    {
        if (! $this->processo_id) {
            return;
        }

        $eid = Auth::user()->escritorio_id;
        $processo = Processo::where('escritorio_id', $eid)->find($this->processo_id);

        if (! $processo) {
            $this->processo_id = null;

            return;
        }

        $tribunal = mb_strtoupper(trim((string) $processo->tribunal));
        $existe = $tribunal !== '' && CalendarioForense::where('escritorio_id', $eid)
            ->where('abrangencia', $tribunal)->exists();

        $this->abrangencia = $existe ? $tribunal : '';
    }
}
