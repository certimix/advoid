<?php

namespace App\Livewire\Busca;

use App\Models\Atendimento;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Processo;
use App\Models\Tarefa;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class BuscaGlobal extends Component
{
    public string $q = '';

    // lido direto da requisição: o #[Url] trata um número longo como JSON e estraga o nº CNJ colado só com dígitos
    public function mount(): void
    {
        $q = request()->query('q');
        $this->q = is_string($q) ? $q : '';
    }

    public function render()
    {
        $termo = trim($this->q);
        $grupos = [];

        if (mb_strlen($termo) >= 2) {
            $escritorio = Auth::user()->escritorio_id;
            $como = '%'.$termo.'%';
            // "123.456" também encontra "123456", e o contrário
            $digitos = preg_replace('/\D/', '', $termo);
            $soNumeros = fn (string $coluna) => "REPLACE(REPLACE(REPLACE({$coluna}, '.', ''), '-', ''), '/', '') LIKE ?";
            $porNumero = strlen($digitos) >= 3 && ! preg_match('/\p{L}/u', $termo);
            $base = fn (string $modelo) => $modelo::query()->where('escritorio_id', $escritorio)->latest('id')->limit(15);

            $grupos['Clientes'] = $base(Cliente::class)
                ->where(fn ($s) => $s->where('nome', 'like', $como)->orWhere('cpf_cnpj', 'like', $como)->orWhere('email', 'like', $como)
                    ->when($porNumero, fn ($n) => $n->orWhereRaw($soNumeros('cpf_cnpj'), ["%{$digitos}%"])))
                ->get()->map(fn ($c) => [route('clientes.show', $c), $c->nome, $c->cpf_cnpj]);

            $grupos['Processos'] = $base(Processo::class)->with('cliente')
                ->where(fn ($s) => $s->where('numero_processo', 'like', $como)->orWhere('numero_pasta', 'like', $como)->orWhere('tipo_acao', 'like', $como)
                    ->orWhereHas('cliente', fn ($c) => $c->where('nome', 'like', $como))
                    ->orWhereHas('partes', fn ($p) => $p->where('nome', 'like', $como))
                    ->when($porNumero, fn ($n) => $n->orWhereRaw($soNumeros('numero_processo'), ["%{$digitos}%"])))
                ->get()->map(fn ($p) => [route('processos.show', $p), $p->numero_processo ?: 'Proc. #'.$p->id, implode(', ', array_filter([$p->cliente?->nome, $p->tipo_acao]))]);

            $grupos['Atendimentos'] = $base(Atendimento::class)->with('cliente')->where('assunto', 'like', $como)
                ->get()->map(fn ($a) => [route('atendimentos.show', $a), $a->assunto, $a->cliente?->nome]);

            $grupos['Documentos'] = $base(Documento::class)->where('nome', 'like', $como)
                ->get()->map(fn ($d) => [route('documentos.baixar', $d), $d->nome, 'Baixar']);

            $grupos['Tarefas'] = $base(Tarefa::class)->where('titulo', 'like', $como)
                ->get()->map(fn ($t) => [$t->processo_id ? route('processos.show', $t->processo_id) : route('tarefas.index', ['de' => 'todas']), $t->titulo, $t->concluida_em ? 'Concluída' : 'Aberta']);
        }

        return view('livewire.busca.busca-global', [
            'grupos' => array_filter($grupos, fn ($g) => $g->isNotEmpty()),
        ]);
    }
}
