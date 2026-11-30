<?php

namespace App\Livewire\Documentos;

use App\Livewire\Concerns\ValidaDoEscritorio;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Escritorio;
use App\Models\ModeloPeca;
use App\Models\Processo;
use App\Support\Docx;
use App\Support\Extenso;
use App\Support\Marcadores;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Escolhe um modelo, preenche com os dados do cliente e do processo e gera o Word. */
#[Layout('layouts.app')]
class GerarDocumento extends Component
{
    use ValidaDoEscritorio;

    #[Url(as: 'modelo')]
    public ?int $modelo_id = null;

    #[Url(as: 'cliente')]
    public ?int $cliente_id = null;

    #[Url(as: 'processo')]
    public ?int $processo_id = null;

    public string $nome = '';
    public string $texto = '';

    public function boot(): void
    {
        Gate::authorize('documentos.enviar');
    }

    public function updatedProcessoId(): void
    {
        if ($this->processo_id && $processo = $this->processo()) {
            $this->cliente_id = $processo->cliente_id;
        }
    }

    public function preencher(): void
    {
        $this->validate([
            'modelo_id'   => ['required', $this->doEscritorio('modelos_peca')],
            'cliente_id'  => ['nullable', $this->doEscritorio('clientes')],
            'processo_id' => ['nullable', $this->doEscritorio('processos')],
        ], ['modelo_id.required' => 'Escolha um modelo.']);

        $escritorio = Auth::user()->escritorio_id;
        $modelo = ModeloPeca::where('escritorio_id', $escritorio)->findOrFail($this->modelo_id);
        $processo = $this->processo();

        if ($processo) {
            $this->cliente_id = $processo->cliente_id;
        }

        $cliente = $this->cliente_id
            ? Cliente::where('escritorio_id', $escritorio)->find($this->cliente_id)
            : null;

        $this->texto = Marcadores::preencher((string) $modelo->conteudo, $this->valores($cliente, $processo))['texto'];
        $this->nome = Str::limit($modelo->titulo.($cliente ? ' - '.$cliente->nome : ''), 200, '');
    }

    public function baixar()
    {
        $this->validarTexto();
        $bytes = Docx::gerar($this->texto);

        return response()->streamDownload(
            function () use ($bytes) { echo $bytes; },
            $this->nomeDoArquivo(),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        );
    }

    public function guardar(): void
    {
        $this->validarTexto();

        $this->validate([
            'cliente_id'  => ['nullable', $this->doEscritorio('clientes')],
            'processo_id' => ['nullable', $this->doEscritorio('processos')],
        ]);

        $escritorio = Auth::user()->escritorio_id;
        $processo = $this->processo();
        $bytes = Docx::gerar($this->texto);
        $caminho = "documentos/{$escritorio}/".bin2hex(random_bytes(20)).'.docx';

        if (! Storage::disk('local')->put($caminho, $bytes)) {
            $this->addError('texto', 'Não foi possível guardar o arquivo. Tente de novo.');

            return;
        }

        Documento::create([
            'escritorio_id' => $escritorio,
            'cliente_id'    => $processo?->cliente_id ?? $this->cliente_id,
            'processo_id'   => $processo?->id,
            'created_by'    => Auth::id(),
            'nome'          => $this->nomeDoArquivo(),
            'tipo'          => 'Gerado de modelo',
            'arquivo_path'  => $caminho,
            'tamanho'       => strlen($bytes),
        ]);

        session()->flash('ok', 'Documento guardado. Ele está em Documentos e na ficha do cliente ou processo.');
    }

    public function render()
    {
        $escritorio = Auth::user()->escritorio_id;

        return view('livewire.documentos.gerar-documento', [
            'modelos'     => ModeloPeca::where('escritorio_id', $escritorio)->orderBy('titulo')->get(),
            'clientes'    => Cliente::where('escritorio_id', $escritorio)->orderBy('nome')->get(),
            'processos'   => Processo::where('escritorio_id', $escritorio)->with('cliente')->orderByDesc('id')->get(),
            'pendentes'   => Marcadores::pendentes($this->texto),
            'disponiveis' => Marcadores::DISPONIVEIS,
        ]);
    }

    private function validarTexto(): void
    {
        $this->validate([
            'nome'  => ['required', 'string', 'max:200'],
            'texto' => ['required', 'string', 'max:500000'],
        ], ['texto.required' => 'Preencha um modelo antes.']);
    }

    private function nomeDoArquivo(): string
    {
        $limpo = trim(str_replace(['/', '\\', '%', '"'], '-', $this->nome));

        return preg_replace('/\.docx$/i', '', $limpo).'.docx';
    }

    private function processo(): ?Processo
    {
        return $this->processo_id
            ? Processo::where('escritorio_id', Auth::user()->escritorio_id)->with(['partes', 'advogado'])->find($this->processo_id)
            : null;
    }

    /** @return array<string, ?string> */
    private function valores(?Cliente $cliente, ?Processo $processo): array
    {
        $escritorio = Escritorio::findOrFail(Auth::user()->escritorio_id);
        $advogado = $processo?->advogado ?? Auth::user();
        $valorCausa = $processo?->valor_causa;

        return [
            'cliente'             => $cliente?->nome,
            'cliente_cpf_cnpj'    => $cliente?->cpf_cnpj,
            'cliente_rg'          => $cliente?->rg,
            'cliente_endereco'    => $cliente ? Marcadores::endereco($cliente) : null,
            'cliente_email'       => $cliente?->email,
            'cliente_telefone'    => $cliente?->celular ?: $cliente?->telefone,
            'processo_numero'     => $processo?->numero_processo,
            'tipo_acao'           => $processo?->tipo_acao,
            'vara'                => $processo?->vara,
            'comarca'             => $processo?->comarca,
            'tribunal'            => $processo?->tribunal,
            'valor_causa'         => $valorCausa !== null ? 'R$ '.number_format((float) $valorCausa, 2, ',', '.') : null,
            'valor_causa_extenso' => $valorCausa !== null ? Extenso::reais((string) $valorCausa) : null,
            'parte_contraria'     => $processo && $cliente ? $this->partesContrarias($processo, $cliente) : null,
            'advogado'            => $advogado->name,
            'advogado_oab'        => $advogado->oab,
            'escritorio'          => $escritorio->nome,
            'escritorio_cnpj'     => $escritorio->cnpj,
            'escritorio_endereco' => Marcadores::endereco($escritorio),
            'cidade'              => $escritorio->cidade,
            'data'                => today()->format('d/m/Y'),
            'data_extenso'        => Marcadores::dataPorExtenso(today()),
        ];
    }

    /** Se o cliente está como réu, a parte contrária é o autor; caso contrário, o réu. */
    private function partesContrarias(Processo $processo, Cliente $cliente): ?string
    {
        $mesmoNome = fn ($parte) => mb_strtolower(trim($parte->nome)) === mb_strtolower(trim($cliente->nome));
        $clienteEhReu = $processo->partes->contains(fn ($p) => $p->tipo === 'reu' && $mesmoNome($p));

        return $processo->partes
            ->where('tipo', $clienteEhReu ? 'autor' : 'reu')
            ->reject($mesmoNome)
            ->pluck('nome')
            ->implode(', ') ?: null;
    }
}
