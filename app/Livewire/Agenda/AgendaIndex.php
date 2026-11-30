<?php

namespace App\Livewire\Agenda;

use Illuminate\Support\Facades\Gate;
use App\Models\Compromisso;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class AgendaIndex extends Component
{
    #[Url(as: 'q')]
    public string $busca = '';

    #[Url]
    public string $tipo = '';

    #[Url]
    public string $status = 'agendado';

    #[Url]
    public string $periodo = 'semana';

    public function marcarRealizado(int $id): void
    {
        Gate::authorize('agenda.editar');

        Compromisso::where('escritorio_id', Auth::user()->escritorio_id)
            ->whereKey($id)->get()->each->update(['status' => 'realizado']);
    }

    public function cancelar(int $id): void
    {
        Gate::authorize('agenda.editar');

        Compromisso::where('escritorio_id', Auth::user()->escritorio_id)
            ->whereKey($id)->get()->each->update(['status' => 'cancelado']);
    }

    /** Cria o link na primeira vez; chamado de novo, troca o link e derruba o antigo. */
    public function gerarLinkDaAgenda(): void
    {
        $usuario = Auth::user();
        $novo = $usuario->token_agenda === null;
        $usuario->update(['token_agenda' => Str::random(48)]);

        session()->flash('ok', $novo
            ? 'Link da agenda criado. Assine no Google Agenda ou no Outlook.'
            : 'Link trocado. O link anterior parou de funcionar; assine o novo.');
    }

    public function limparFiltros(): void
    {
        $this->reset(['busca', 'tipo']);
        $this->status = 'agendado';
        $this->periodo = 'todos';
    }

    public function render()
    {
        $escritorioId = Auth::user()->escritorio_id;
        $token = Auth::user()->token_agenda;

        [$inicio, $fim] = match ($this->periodo) {
            'hoje'   => [now()->startOfDay(), now()->endOfDay()],
            'semana' => [now()->startOfWeek(), now()->endOfWeek()],
            'mes'    => [now()->startOfMonth(), now()->endOfMonth()],
            default  => [null, null],
        };

        $compromissos = Compromisso::query()
            ->where('escritorio_id', $escritorioId)
            ->with(['processo', 'responsavel'])
            ->when($this->status !== 'todos', fn ($q) => $q->where('status', $this->status))
            ->when($this->tipo, fn ($q) => $q->where('tipo', $this->tipo))
            ->when($inicio, fn ($q) => $q->whereBetween('inicio', [$inicio, $fim]))
            ->when($this->busca, fn ($q) => $q->where('titulo', 'like', "%{$this->busca}%"))
            ->orderBy('inicio')
            ->get()
            ->groupBy(fn ($c) => $c->inicio->format('Y-m-d'));

        $contagem = Compromisso::query()
            ->where('escritorio_id', $escritorioId)
            ->where('status', 'agendado')
            ->when($inicio, fn ($q) => $q->whereBetween('inicio', [$inicio, $fim]))
            ->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return view('livewire.agenda.agenda-index', compact('compromissos', 'contagem', 'token'));
    }
}
