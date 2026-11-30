<?php

namespace Tests\Feature;

use App\Livewire\Publicacoes\PublicacaoIndex;
use App\Models\Publicacao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class DjenTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        Http::preventStrayRequests();
    }

    public function test_importa_vincula_ao_processo_e_nao_duplica(): void
    {
        Http::fake(['*' => Http::response(['count' => 2, 'items' => [
            $this->item(1, '00012345620268050001', ['texto' => '<p>Intime-se&nbsp;a parte.</p><script>alert(1)</script><br>Prazo de 15 dias.']),
            $this->item(2, '99999999920268050001', ['link' => 'javascript:alert(1)']),
            $this->item(3, '1', ['data_cancelamento' => '2026-11-29']),
        ]])]);

        $escritorio = $this->escritorio();
        $advogado = $this->usuario($escritorio, 'advogado', ['oab' => 'OAB/BA 12.345']);
        $processo = $this->processo($escritorio, ['numero_processo' => '0001234-56.2026.8.05.0001', 'advogado_id' => $advogado->id]);

        $this->artisan('publicacoes:buscar')->assertExitCode(0);
        $this->artisan('publicacoes:buscar')->assertExitCode(0);

        $this->assertSame(2, Publicacao::count());
        $primeira = Publicacao::where('externo_id', '1')->sole();
        $this->assertSame($processo->id, $primeira->processo_id);
        $this->assertSame($advogado->id, $primeira->responsavel_id);
        $this->assertSame("Intime-se a parte.\n\nPrazo de 15 dias.", $primeira->conteudo);
        $this->assertNull(Publicacao::where('externo_id', '2')->sole()->link);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/comunicacao?')
            && $r['numeroOab'] === '12345' && $r['ufOab'] === 'BA');

        $this->actingAs($advogado)->get(route('publicacoes.index'))->assertOk()->assertSee('Calcular prazo');
    }

    public function test_botao_explica_quando_o_djen_recusa(): void
    {
        Http::fake(['*' => Http::response('', 403)]);
        $escritorio = $this->escritorio();
        $usuario = $this->usuario($escritorio, 'advogado', ['oab' => 'BA1']);

        Livewire::actingAs($usuario)->test(PublicacaoIndex::class)
            ->call('buscarNoDjen')
            ->assertHasErrors('djen')
            ->assertSee('fora do Brasil');
    }

    public function test_sem_oab_nao_chama_o_servico(): void
    {
        Http::fake();
        $usuario = $this->usuario($this->escritorio());

        Livewire::actingAs($usuario)->test(PublicacaoIndex::class)
            ->call('buscarNoDjen')
            ->assertHasErrors('djen');

        Http::assertNothingSent();
    }

    private function item(int $id, string $numero, array $extra = []): array
    {
        return array_merge([
            'id' => $id, 'numero_processo' => $numero, 'data_disponibilizacao' => '2026-11-27',
            'siglaTribunal' => 'TJBA', 'nomeOrgao' => '1ª Vara', 'tipoComunicacao' => 'Intimação',
            'texto' => 'Texto', 'link' => 'https://exemplo.jus.br/doc',
        ], $extra);
    }
}
