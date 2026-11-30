<?php

namespace Tests\Feature;

use App\Livewire\Documentos\DocumentoPainel;
use App\Models\Documento;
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
}
