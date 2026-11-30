<?php

namespace App\Livewire\Documentos;

use App\Livewire\Concerns\ValidaDoEscritorio;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Processo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/** Lista e envio de arquivos: sozinho em /documentos ou dentro de um processo ou cliente. */
#[Layout('layouts.app')]
class DocumentoPainel extends Component
{
    use ValidaDoEscritorio, WithFileUploads, WithPagination;

    public const EXTENSOES = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'xls', 'xlsx', 'ods', 'csv',
        'jpg', 'jpeg', 'png', 'webp', 'p7s', 'zip', 'mp3', 'mp4', 'eml',
    ];

    /** Em KB. É o mesmo teto do envio temporário do Livewire. */
    public const TAMANHO_MAXIMO = 12288;

    #[Locked]
    public ?int $processoId = null;

    #[Locked]
    public ?int $clienteId = null;

    public $arquivo = null;
    public string $nome = '';
    public string $tipo = '';
    public ?int $processo_id = null;
    public ?int $cliente_id = null;
    public string $busca = '';

    public function mount(?int $processoId = null, ?int $clienteId = null): void
    {
        $escritorio = Auth::user()->escritorio_id;

        if ($processoId) {
            abort_unless(Processo::where('escritorio_id', $escritorio)->whereKey($processoId)->exists(), 403);
        }
        if ($clienteId) {
            abort_unless(Cliente::where('escritorio_id', $escritorio)->whereKey($clienteId)->exists(), 403);
        }

        $this->processoId = $processoId;
        $this->clienteId = $clienteId;
    }

    public function updatingBusca(): void
    {
        $this->resetPage();
    }

    public function enviar(): void
    {
        Gate::authorize('documentos.enviar');

        $dados = $this->validate([
            'arquivo'     => ['required', 'file', 'max:'.self::TAMANHO_MAXIMO, 'extensions:'.implode(',', self::EXTENSOES)],
            'nome'        => ['nullable', 'string', 'max:255'],
            'tipo'        => ['nullable', 'string', 'max:100'],
            'processo_id' => ['nullable', $this->doEscritorio('processos')],
            'cliente_id'  => ['nullable', $this->doEscritorio('clientes')],
        ], [
            'arquivo.required'   => 'Escolha um arquivo.',
            'arquivo.max'        => 'O arquivo passa de 12 MB.',
            'arquivo.extensions' => 'Este tipo de arquivo não é aceito.',
        ]);

        $escritorio = Auth::user()->escritorio_id;
        $processo = $this->processoId ?? ($dados['processo_id'] ?? null);
        $cliente = $this->clienteId
            ?? ($processo ? Processo::where('escritorio_id', $escritorio)->whereKey($processo)->value('cliente_id') : null)
            ?? ($dados['cliente_id'] ?? null);

        $original = $this->arquivo->getClientOriginalName();
        $extensao = strtolower($this->arquivo->getClientOriginalExtension());
        $tamanho = $this->arquivo->getSize();
        $caminho = $this->arquivo->storeAs(
            "documentos/{$escritorio}",
            bin2hex(random_bytes(20)).'.'.$extensao,
            'local'
        );

        if (! $caminho) {
            $this->addError('arquivo', 'Não foi possível guardar o arquivo. Tente de novo.');

            return;
        }

        Documento::create([
            'escritorio_id' => $escritorio,
            'cliente_id'    => $cliente,
            'processo_id'   => $processo,
            'created_by'    => Auth::id(),
            'nome'          => $dados['nome'] ?: $original,
            'tipo'          => $dados['tipo'] ?: null,
            'arquivo_path'  => $caminho,
            'tamanho'       => $tamanho,
        ]);

        $this->reset('arquivo', 'nome', 'tipo', 'processo_id', 'cliente_id');
        session()->flash('documento_ok', 'Documento guardado.');
    }

    public function excluir(int $id): void
    {
        Gate::authorize('documentos.excluir');

        $documento = $this->consulta()->findOrFail($id);
        Storage::disk('local')->delete($documento->arquivo_path);
        $documento->delete();
    }

    public function render()
    {
        $escritorio = Auth::user()->escritorio_id;
        $solto = ! $this->processoId && ! $this->clienteId;

        return view('livewire.documentos.documento-painel', [
            'documentos' => $this->consulta()
                ->with(['processo', 'cliente', 'autor'])
                ->when($this->busca !== '', fn ($q) => $q->where(fn ($s) => $s
                    ->where('nome', 'like', "%{$this->busca}%")
                    ->orWhere('tipo', 'like', "%{$this->busca}%")))
                ->latest()->latest('id')
                ->paginate(15),
            'solto'     => $solto,
            'processos' => $solto ? Processo::where('escritorio_id', $escritorio)->with('cliente')->orderByDesc('id')->get() : collect(),
            'clientes'  => $solto ? Cliente::where('escritorio_id', $escritorio)->orderBy('nome')->get() : collect(),
        ]);
    }

    private function consulta()
    {
        return Documento::query()
            ->where('escritorio_id', Auth::user()->escritorio_id)
            ->when($this->processoId, fn ($q) => $q->where('processo_id', $this->processoId))
            ->when($this->clienteId, fn ($q) => $q->where('cliente_id', $this->clienteId));
    }
}
