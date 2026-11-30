<?php

namespace Tests\Feature;

use App\Livewire\Documentos\DocumentoPainel;
use App\Livewire\Documentos\GerarDocumento;
use App\Models\Documento;
use App\Models\ModeloPeca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class DocumentosTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_envia_baixa_e_exclui_um_documento_do_processo(): void
    {
        Storage::fake('local');
        $escritorio = $this->escritorio();
        $usuario = $this->usuario($escritorio, 'advogado');
        $processo = $this->processo($escritorio);

        Livewire::actingAs($usuario)->test(DocumentoPainel::class, ['processoId' => $processo->id])
            ->set('arquivo', UploadedFile::fake()->create('procuracao.pdf', 100, 'application/pdf'))
            ->call('enviar')
            ->assertHasNoErrors()
            ->assertSee('procuracao.pdf');

        $documento = Documento::sole();
        $this->assertSame($processo->cliente_id, $documento->cliente_id);
        $this->assertStringStartsWith("documentos/{$escritorio->id}/", $documento->arquivo_path);
        Storage::disk('local')->assertExists($documento->arquivo_path);

        $this->actingAs($usuario)->get(route('documentos.baixar', $documento))
            ->assertOk()
            ->assertDownload('procuracao.pdf');

        $this->actingAs($usuario)->get(route('processos.show', ['processo' => $processo]))->assertOk();
        $this->actingAs($usuario)->get(route('clientes.show', $processo->cliente_id))->assertOk()->assertSee('procuracao.pdf');

        Livewire::actingAs($usuario)->test(DocumentoPainel::class)->call('excluir', $documento->id);

        $this->assertDatabaseCount('documentos', 0);
        Storage::disk('local')->assertMissing($documento->arquivo_path);
    }

    public function test_recusa_tipo_de_arquivo_perigoso(): void
    {
        Storage::fake('local');
        $usuario = $this->usuario($this->escritorio());

        Livewire::actingAs($usuario)->test(DocumentoPainel::class)
            ->set('arquivo', UploadedFile::fake()->create('pagina.html', 5, 'text/html'))
            ->call('enviar')
            ->assertHasErrors('arquivo');

        $this->assertDatabaseCount('documentos', 0);
    }

    public function test_outro_escritorio_nao_baixa_nem_ve(): void
    {
        Storage::fake('local');
        $dono = $this->escritorio('A');
        Storage::disk('local')->put("documentos/{$dono->id}/a.pdf", 'x');
        $documento = Documento::create([
            'escritorio_id' => $dono->id, 'nome' => 'segredo.pdf', 'arquivo_path' => "documentos/{$dono->id}/a.pdf",
        ]);
        $intruso = $this->usuario($this->escritorio('B'));

        $this->actingAs($intruso)->get(route('documentos.baixar', $documento))->assertForbidden();
        Livewire::actingAs($intruso)->test(DocumentoPainel::class)->assertDontSee('segredo.pdf');
        Livewire::actingAs($intruso)->test(DocumentoPainel::class, ['processoId' => $this->processo($dono)->id])
            ->assertForbidden();
    }

    public function test_estagiario_envia_mas_nao_exclui(): void
    {
        Storage::fake('local');
        $escritorio = $this->escritorio();
        $estagiario = $this->usuario($escritorio, 'estagiario');
        $documento = Documento::create(['escritorio_id' => $escritorio->id, 'nome' => 'a.pdf', 'arquivo_path' => 'documentos/a.pdf']);

        Livewire::actingAs($estagiario)->test(DocumentoPainel::class)
            ->set('arquivo', UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'))
            ->call('enviar')
            ->assertHasNoErrors();

        Livewire::actingAs($estagiario)->test(DocumentoPainel::class)
            ->call('excluir', $documento->id)
            ->assertForbidden();

        $this->assertDatabaseCount('documentos', 2);
    }

    public function test_gera_documento_do_modelo_com_os_dados_do_processo(): void
    {
        Storage::fake('local');
        $escritorio = $this->escritorio('Lima Advocacia');
        $usuario = $this->usuario($escritorio, 'advogado', ['name' => 'Dra. Ana']);
        $cliente = $this->cliente($escritorio, 'Maria da Silva');
        $processo = $this->processo($escritorio, ['cliente_id' => $cliente->id, 'advogado_id' => $usuario->id, 'valor_causa' => 1200]);
        $processo->partes()->create(['tipo' => 'reu', 'nome' => 'Empresa Ré']);
        $modelo = ModeloPeca::create([
            'escritorio_id' => $escritorio->id, 'titulo' => 'Procuração',
            'conteudo' => '{{cliente}} contra {{parte_contraria}}, {{valor_causa_extenso}}, por {{advogado}} da {{escritorio}}. RG {{cliente_rg}}',
        ]);

        Livewire::actingAs($usuario)->test(GerarDocumento::class)
            ->set('modelo_id', $modelo->id)
            ->set('processo_id', $processo->id)
            ->call('preencher')
            ->assertHasNoErrors()
            ->assertSet('texto', 'Maria da Silva contra Empresa Ré, mil e duzentos reais, por Dra. Ana da Lima Advocacia. RG {{cliente_rg}}')
            ->assertSee('RG do cliente')
            ->call('baixar')
            ->assertFileDownloaded('Procuração - Maria da Silva.docx')
            ->call('guardar')
            ->assertHasNoErrors();

        $documento = Documento::sole();
        $this->assertSame($cliente->id, $documento->cliente_id);
        $this->assertSame($processo->id, $documento->processo_id);
        Storage::disk('local')->assertExists($documento->arquivo_path);
        $this->actingAs($usuario)->get(route('dna.index'))->assertOk();
    }

    public function test_nao_usa_modelo_de_outro_escritorio(): void
    {
        $usuario = $this->usuario($this->escritorio('A'));
        $alheio = ModeloPeca::create(['escritorio_id' => $this->escritorio('B')->id, 'titulo' => 'Segredo', 'conteudo' => 'x']);

        Livewire::actingAs($usuario)->test(GerarDocumento::class)
            ->set('modelo_id', $alheio->id)
            ->call('preencher')
            ->assertHasErrors('modelo_id')
            ->assertSet('texto', '');
    }
}
