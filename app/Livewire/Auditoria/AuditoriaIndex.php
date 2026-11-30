<?php

namespace App\Livewire\Auditoria;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class AuditoriaIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $quem = '';

    #[Url]
    public string $tipo = '';

    #[Url(as: 'q')]
    public string $busca = '';

    public function boot(): void
    {
        Gate::authorize('auditoria.ver');
    }

    public function updating($nome): void
    {
        if (in_array($nome, ['quem', 'tipo', 'busca'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $escritorio = Auth::user()->escritorio_id;

        return view('livewire.auditoria.auditoria-index', [
            'registros' => Auditoria::where('escritorio_id', $escritorio)
                ->when($this->quem !== '', fn ($q) => $q->where('user_id', (int) $this->quem))
                ->when($this->tipo !== '', fn ($q) => $q->where('modelo', $this->tipo))
                ->when($this->busca !== '', fn ($q) => $q->where('rotulo', 'like', "%{$this->busca}%"))
                ->with('usuario')
                ->orderByDesc('id')
                ->paginate(30),
            'usuarios' => User::where('escritorio_id', $escritorio)->orderBy('name')->get(),
            'tipos' => [
                'Processo' => 'Processo', 'Cliente' => 'Cliente', 'Parte' => 'Parte', 'Movimentacao' => 'Andamento',
                'Prazo' => 'Prazo', 'Tarefa' => 'Tarefa', 'Compromisso' => 'Compromisso', 'Atendimento' => 'Atendimento',
                'Publicacao' => 'Publicação', 'Documento' => 'Documento', 'LancamentoFinanceiro' => 'Lançamento',
                'ModeloPeca' => 'Modelo', 'User' => 'Usuário', 'Equipe' => 'Equipe', 'Escritorio' => 'Escritório',
                'CalendarioForense' => 'Calendário forense',
            ],
        ]);
    }
}
