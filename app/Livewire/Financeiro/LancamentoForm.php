<?php

namespace App\Livewire\Financeiro;

use Illuminate\Support\Facades\Gate;
use App\Livewire\Concerns\ValidaDoEscritorio;
use App\Models\CategoriaFinanceira;
use App\Models\Cliente;
use App\Models\LancamentoFinanceiro;
use App\Models\Processo;
use App\Support\Parcelas;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LancamentoForm extends Component
{
    use ValidaDoEscritorio;

    public ?LancamentoFinanceiro $lancamento = null;

    public string $tipo = 'receita';
    public string $descricao = '';
    public ?string $valor = null;
    public ?string $vencimento = null;
    public ?int $categoria_id = null;
    public ?int $cliente_id = null;
    public ?int $processo_id = null;
    public string $status = 'pendente';
    public ?string $forma_pagamento = null;
    public ?string $observacoes = null;
    public ?string $valor_pago = null;
    public int $parcelas = 1;
    public string $modo = 'dividir'; // dividir o valor ou repetir todo mês

    public function boot(): void
    {
        Gate::authorize('financeiro.gerir');
    }

    public function mount(?LancamentoFinanceiro $lancamento = null): void
    {
        if ($lancamento && $lancamento->exists) {
            abort_unless($lancamento->escritorio_id === Auth::user()->escritorio_id, 403);
            $this->lancamento = $lancamento;
            $this->fill($lancamento->only([
                'tipo', 'descricao', 'valor', 'categoria_id', 'cliente_id', 'processo_id',
                'status', 'forma_pagamento', 'observacoes', 'valor_pago',
            ]));
            $this->vencimento = optional($lancamento->vencimento)->format('Y-m-d');
        } else {
            $this->vencimento = now()->format('Y-m-d');
        }
    }

    protected function rules(): array
    {
        return [
            'tipo'            => ['required', 'in:receita,despesa,transferencia'],
            'descricao'       => ['required', 'string', 'max:255'],
            'valor'           => ['required', 'numeric', 'min:0'],
            'vencimento'      => ['nullable', 'date'],
            'categoria_id'    => ['nullable', $this->doEscritorio('categorias_financeiras')],
            'cliente_id'      => ['nullable', $this->doEscritorio('clientes')],
            'processo_id'     => ['nullable', $this->doEscritorio('processos')],
            'status'          => ['required', 'string'],
            'forma_pagamento' => ['nullable', 'string', 'max:255'],
            'observacoes'     => ['nullable', 'string'],
            'valor_pago'      => ['nullable', 'required_if:status,pago_parcial', 'numeric', 'min:0', 'lte:valor'],
            'parcelas'        => ['required', 'integer', 'min:1', 'max:120'],
            'modo'            => ['required', 'in:dividir,repetir'],
        ];
    }

    public function save()
    {
        $dados = $this->validate();
        $parcelas = (int) $dados['parcelas'];
        $modo = $dados['modo'];
        unset($dados['parcelas'], $dados['modo']);

        $dados['escritorio_id'] = Auth::user()->escritorio_id;
        $dados['responsavel_id'] = Auth::id();
        $dados['vencimento'] = $dados['vencimento'] ?: null;

        // o que foi pago acompanha o status, para recibo e relatórios baterem
        if ($dados['status'] === 'pago') {
            $dados['valor_pago'] = $dados['valor'];
            $dados['pago_em'] = $this->lancamento?->pago_em ?? today();
        } elseif ($dados['status'] === 'pago_parcial') {
            $dados['pago_em'] = $this->lancamento?->pago_em ?? today();
        } else {
            $dados['valor_pago'] = 0;
            $dados['pago_em'] = null;
        }

        if ($this->lancamento) {
            $this->lancamento->update($dados);
        } elseif ($parcelas === 1) {
            LancamentoFinanceiro::create($dados);
        } else {
            if (! $dados['vencimento']) {
                $this->addError('vencimento', 'Informe o vencimento da primeira parcela.');

                return;
            }
            if ($dados['status'] !== 'pendente') {
                $this->addError('status', 'Parcelas são criadas como pendentes. Dê baixa em cada uma quando receber.');

                return;
            }

            try {
                $lista = Parcelas::gerar($dados['valor'], $parcelas, $dados['vencimento'], $modo === 'dividir');
            } catch (InvalidArgumentException $e) {
                $this->addError('parcelas', $e->getMessage());

                return;
            }

            DB::transaction(function () use ($lista, $dados, $parcelas) {
                foreach ($lista as $parcela) {
                    $sufixo = " ({$parcela['numero']}/{$parcelas})";
                    LancamentoFinanceiro::create(array_merge($dados, [
                        'descricao'  => mb_substr($dados['descricao'], 0, 255 - mb_strlen($sufixo)).$sufixo,
                        'valor'      => $parcela['valor'],
                        'vencimento' => $parcela['vencimento'],
                    ]));
                }
            });
        }

        session()->flash('ok', $parcelas > 1 && ! $this->lancamento ? "{$parcelas} parcelas criadas." : 'Lançamento salvo.');

        return $this->redirectRoute('financeiro.index', navigate: true);
    }

    public function render()
    {
        $eid = Auth::user()->escritorio_id;

        return view('livewire.financeiro.lancamento-form', [
            'categorias' => CategoriaFinanceira::where('escritorio_id', $eid)->orderBy('nome')->get(),
            'clientes'   => Cliente::where('escritorio_id', $eid)->orderBy('nome')->get(),
            'processos'  => Processo::where('escritorio_id', $eid)->orderByDesc('id')->get(),
        ]);
    }
}
