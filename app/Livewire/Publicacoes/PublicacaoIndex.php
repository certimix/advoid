<?php

namespace App\Livewire\Publicacoes;

use Illuminate\Support\Facades\Gate;
use App\Models\Publicacao;
use App\Models\Escritorio;
use App\Services\Djen;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class PublicacaoIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $busca = '';

    #[Url]
    public string $filtro = 'nao_lidas'; // nao_lidas, lidas, todas

    /** @var list<string> */
    public array $avisos = [];

    public function buscarNoDjen(Djen $djen): void
    {
        Gate::authorize('publicacoes.tratar');

        $this->resetErrorBag();
        $this->avisos = [];
        $escritorio = Escritorio::findOrFail(Auth::user()->escritorio_id);

        if (! RateLimiter::attempt('djen:'.$escritorio->id, 3, fn () => true, 300)) {
            $this->addError('djen', 'A busca já foi feita há pouco. Espere alguns minutos.');

            return;
        }

        try {
            $r = $djen->importar($escritorio, today()->subDays(7), today());
        } catch (RuntimeException $e) {
            $this->addError('djen', $e->getMessage());

            return;
        }

        $this->avisos = $r['avisos'];

        if ($r['oabs'] === 0) {
            $this->addError('djen', 'Nenhum usuário ativo tem OAB reconhecida. Cadastre em Usuários, no formato BA12345.');

            return;
        }

        $this->resetPage();
        session()->flash('ok', "Busca dos últimos 7 dias: {$r['novas']} publicações novas, {$r['repetidas']} já estavam aqui.");
    }

    public function updating($name): void
    {
        if ($name !== 'page') {
            $this->resetPage();
        }
    }

    public function toggleLida(int $id): void
    {
        Gate::authorize('publicacoes.tratar');

        $pub = Publicacao::where('escritorio_id', Auth::user()->escritorio_id)->findOrFail($id);
        $pub->update(['lida' => ! $pub->lida]);
    }

    public function marcarTodasLidas(): void
    {
        Gate::authorize('publicacoes.tratar');

        Publicacao::where('escritorio_id', Auth::user()->escritorio_id)->where('lida', false)->update(['lida' => true]);
    }

    public function render()
    {
        $eid = Auth::user()->escritorio_id;

        $publicacoes = Publicacao::query()
            ->where('escritorio_id', $eid)
            ->with(['processo', 'responsavel'])
            ->when($this->filtro === 'nao_lidas', fn ($q) => $q->where('lida', false))
            ->when($this->filtro === 'lidas', fn ($q) => $q->where('lida', true))
            ->when($this->busca, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('conteudo', 'like', "%{$this->busca}%")
                        ->orWhere('numero_processo', 'like', "%{$this->busca}%")
                        ->orWhere('diario', 'like', "%{$this->busca}%");
                });
            })
            ->orderByDesc('data_publicacao')
            ->paginate(15);

        $naoLidas = Publicacao::where('escritorio_id', $eid)->where('lida', false)->count();

        return view('livewire.publicacoes.publicacao-index', compact('publicacoes', 'naoLidas'));
    }
}
