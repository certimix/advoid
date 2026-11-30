<?php

namespace App\Livewire\Processos;

use Illuminate\Support\Facades\Gate;
use App\Models\Processo;
use App\Support\CpfCnpj;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class ProcessoShow extends Component
{
    public Processo $processo;
    public string $aba = 'dados';

    public string $parte_tipo = 'reu';
    public string $parte_nome = '';
    public ?string $parte_cpf_cnpj = null;
    public ?string $parte_advogado_adverso = null;

    public string $mov_data = '';
    public string $mov_tipo = 'andamento';
    public string $mov_descricao = '';

    public string $prazo_titulo = '';
    public string $prazo_data = '';
    public ?string $prazo_fatal = null;
    public string $prazo_prioridade = 'media';

    public function mount(Processo $processo): void
    {
        abort_unless($processo->escritorio_id === Auth::user()->escritorio_id, 403);
        $this->processo = $processo;
        $this->mov_data = now()->format('Y-m-d');
    }

    public function addParte(): void
    {
        Gate::authorize('processos.editar');

        $this->validate([
            'parte_nome' => ['required', 'string', 'max:255'],
            'parte_tipo' => ['required', 'string'],
            'parte_cpf_cnpj' => ['nullable', 'string', 'max:18', fn (string $campo, mixed $valor, \Closure $falhar) => CpfCnpj::valido($valor) ?: $falhar('CPF ou CNPJ inválido.')],
        ]);

        $this->processo->partes()->create([
            'tipo'             => $this->parte_tipo,
            'nome'             => $this->parte_nome,
            'cpf_cnpj'         => $this->parte_cpf_cnpj,
            'advogado_adverso' => $this->parte_advogado_adverso,
        ]);

        $this->reset(['parte_nome', 'parte_cpf_cnpj', 'parte_advogado_adverso']);
        $this->parte_tipo = 'reu';
        $this->processo->refresh();
    }

    public function removerParte(int $id): void
    {
        Gate::authorize('processos.editar');

        $this->processo->partes()->whereKey($id)->get()->each->delete();
        $this->processo->refresh();
    }

    public function addMovimentacao(): void
    {
        Gate::authorize('andamentos.lancar');

        $this->validate([
            'mov_data'      => ['required', 'date'],
            'mov_descricao' => ['required', 'string'],
            'mov_tipo'      => ['required', 'string'],
        ]);

        $this->processo->movimentacoes()->create([
            'data'       => $this->mov_data,
            'tipo'       => $this->mov_tipo,
            'descricao'  => $this->mov_descricao,
            'origem'     => 'manual',
            'created_by' => Auth::id(),
        ]);

        $this->reset(['mov_descricao']);
        $this->mov_tipo = 'andamento';
        $this->mov_data = now()->format('Y-m-d');
        $this->processo->refresh();
    }

    public function addPrazo(): void
    {
        Gate::authorize('prazos.confirmar');

        $this->validate([
            'prazo_titulo' => ['required', 'string', 'max:255'],
            'prazo_data'   => ['required', 'date'],
            'prazo_fatal'  => ['nullable', 'date'],
            'prazo_prioridade' => ['required', 'in:baixa,media,alta'],
        ]);

        $this->processo->prazos()->create([
            'escritorio_id'  => $this->processo->escritorio_id,
            'responsavel_id' => $this->processo->advogado_id,
            'titulo'         => $this->prazo_titulo,
            'data_prazo'     => $this->prazo_data,
            'data_fatal'     => $this->prazo_fatal,
            'prioridade'     => $this->prazo_prioridade,
            'status'         => 'pendente',
        ]);

        $this->reset(['prazo_titulo', 'prazo_data', 'prazo_fatal']);
        $this->prazo_prioridade = 'media';
        $this->processo->refresh();
    }

    public function concluirPrazo(int $id): void
    {
        Gate::authorize('prazos.confirmar');

        $this->processo->prazos()->whereKey($id)->get()->each->update([
            'status'       => 'cumprido',
            'concluido_em' => now(),
        ]);
        $this->processo->refresh();
    }

    public function render()
    {
        if ($this->aba === 'financeiro') {
            Gate::authorize('financeiro.gerir');
        }

        $this->processo->load([
            'cliente', 'advogado', 'fase', 'partes', 'movimentacoes',
            'prazos' => fn ($q) => $q->orderByRaw("CASE status WHEN 'pendente' THEN 0 WHEN 'atrasado' THEN 1 WHEN 'cumprido' THEN 2 ELSE 3 END")->orderBy('data_prazo'),
        ]);

        if (Gate::allows('financeiro.gerir')) {
            $this->processo->load(['lancamentos' => fn ($q) => $q->latest('vencimento')]);
        }

        return view('livewire.processos.processo-show');
    }
}
