<?php

namespace App\Livewire\Tarefas;

use App\Livewire\Concerns\ValidaDoEscritorio;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Tarefas do escritório: sozinho em /tarefas ou dentro de um processo. */
#[Layout('layouts.app')]
class TarefaPainel extends Component
{
    use ValidaDoEscritorio, WithPagination;

    #[Locked]
    public ?int $processoId = null;

    #[Locked]
    public ?int $editando = null;

    #[Url]
    public string $de = 'minhas'; // minhas, todas

    #[Url]
    public string $situacao = 'abertas'; // abertas, concluidas

    public string $titulo = '';
    public ?string $descricao = null;
    public ?string $data_limite = null;
    public string $prioridade = 'media';
    public ?int $responsavel_id = null;
    public ?int $processo_id = null;

    public function mount(?int $processoId = null): void
    {
        if ($processoId) {
            abort_unless(Processo::where('escritorio_id', Auth::user()->escritorio_id)->whereKey($processoId)->exists(), 403);
            $this->processoId = $processoId;
            $this->de = 'todas';
        }

        $this->responsavel_id = Auth::id();
    }

    public function updating($nome): void
    {
        if (in_array($nome, ['de', 'situacao'], true)) {
            $this->resetPage();
        }
    }

    public function salvar(): void
    {
        Gate::authorize('tarefas.editar');

        $dados = $this->validate([
            'titulo'         => ['required', 'string', 'max:255'],
            'descricao'      => ['nullable', 'string', 'max:5000'],
            'data_limite'    => ['nullable', 'date_format:Y-m-d'],
            'prioridade'     => ['required', 'in:baixa,media,alta'],
            'responsavel_id' => ['required', $this->doEscritorio('users')],
            'processo_id'    => ['nullable', $this->doEscritorio('processos')],
        ]);

        $dados['data_limite'] = $dados['data_limite'] ?: null;

        if ($this->processoId) {
            $dados['processo_id'] = $this->processoId;
        }

        if ($this->editando) {
            $this->daEscritorio($this->editando)->update($dados);
        } else {
            Tarefa::create($dados + [
                'escritorio_id' => Auth::user()->escritorio_id,
                'created_by'    => Auth::id(),
            ]);
        }

        $this->limpar();
    }

    public function editar(int $id): void
    {
        Gate::authorize('tarefas.editar');

        $tarefa = $this->daEscritorio($id);
        $this->editando = $tarefa->id;
        $this->titulo = $tarefa->titulo;
        $this->descricao = $tarefa->descricao;
        $this->data_limite = $tarefa->data_limite?->format('Y-m-d');
        $this->prioridade = $tarefa->prioridade;
        $this->responsavel_id = $tarefa->responsavel_id;
        $this->processo_id = $tarefa->processo_id;
        $this->resetValidation();
    }

    public function limpar(): void
    {
        $this->reset('editando', 'titulo', 'descricao', 'data_limite', 'prioridade', 'processo_id');
        $this->responsavel_id = Auth::id();
        $this->resetValidation();
    }

    public function alternar(int $id): void
    {
        Gate::authorize('tarefas.editar');

        $tarefa = $this->daEscritorio($id);
        $tarefa->update(['concluida_em' => $tarefa->concluida_em ? null : now()]);
    }

    /** Apaga quem criou a tarefa, advogado ou administrador. */
    public function excluir(int $id): void
    {
        $tarefa = $this->daEscritorio($id);
        abort_unless($tarefa->created_by === Auth::id() || Gate::allows('tarefas.excluir'), 403);

        $tarefa->delete();

        if ($this->editando === $id) {
            $this->limpar();
        }
    }

    public function render()
    {
        $escritorio = Auth::user()->escritorio_id;

        $tarefas = Tarefa::query()
            ->where('escritorio_id', $escritorio)
            ->when($this->processoId, fn ($q) => $q->where('processo_id', $this->processoId))
            ->when($this->de === 'minhas', fn ($q) => $q->where('responsavel_id', Auth::id()))
            ->when($this->situacao === 'concluidas',
                fn ($q) => $q->whereNotNull('concluida_em')->latest('concluida_em'),
                fn ($q) => $q->whereNull('concluida_em')
                    ->orderByRaw('data_limite IS NULL')
                    ->orderBy('data_limite')
                    ->orderByRaw("CASE prioridade WHEN 'alta' THEN 0 WHEN 'media' THEN 1 ELSE 2 END"))
            ->with(['responsavel', 'processo.cliente'])
            ->orderBy('id')
            ->paginate(20);

        return view('livewire.tarefas.tarefa-painel', [
            'tarefas'   => $tarefas,
            'usuarios'  => User::where('escritorio_id', $escritorio)->where('ativo', true)->orderBy('name')->get(),
            'processos' => $this->processoId ? collect() : Processo::where('escritorio_id', $escritorio)->with('cliente')->orderByDesc('id')->get(),
        ]);
    }

    private function daEscritorio(int $id): Tarefa
    {
        return Tarefa::where('escritorio_id', Auth::user()->escritorio_id)
            ->when($this->processoId, fn ($q) => $q->where('processo_id', $this->processoId))
            ->findOrFail($id);
    }
}
