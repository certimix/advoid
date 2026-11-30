<?php

namespace Tests\Feature;

use App\Livewire\Processos\ProcessoForm;
use App\Livewire\Processos\ProcessoKanban;
use App\Models\FaseProcesso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class IsolamentoTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_nao_abre_processo_de_outro_escritorio(): void
    {
        $meu = $this->usuario($this->escritorio('A'));
        $alheio = $this->processo($this->escritorio('B'));

        $this->actingAs($meu)->get(route('processos.show', $alheio))->assertForbidden();
        $this->actingAs($meu)->get(route('processos.edit', $alheio))->assertForbidden();
    }

    public function test_nao_vincula_cliente_ou_advogado_de_outro_escritorio(): void
    {
        $meu = $this->usuario($this->escritorio('A'));
        $outro = $this->escritorio('B');

        Livewire::actingAs($meu)->test(ProcessoForm::class)
            ->set('cliente_id', $this->cliente($outro)->id)
            ->set('advogado_id', $this->usuario($outro)->id)
            ->call('save')
            ->assertHasErrors(['cliente_id', 'advogado_id']);

        $this->assertDatabaseCount('processos', 0);
    }

    public function test_salva_processo_com_dados_do_proprio_escritorio(): void
    {
        $escritorio = $this->escritorio();
        $usuario = $this->usuario($escritorio);

        Livewire::actingAs($usuario)->test(ProcessoForm::class)
            ->set('cliente_id', $this->cliente($escritorio)->id)
            ->set('advogado_id', $usuario->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('processos', 1);
    }

    public function test_kanban_recusa_fase_de_outro_escritorio(): void
    {
        $escritorio = $this->escritorio('A');
        $processo = $this->processo($escritorio);
        $fase = FaseProcesso::create(['escritorio_id' => $this->escritorio('B')->id, 'nome' => 'Fase', 'quadro' => 'judicial']);

        Livewire::actingAs($this->usuario($escritorio))->test(ProcessoKanban::class)
            ->call('mover', $processo->id, $fase->id)
            ->assertForbidden();

        $this->assertNull($processo->refresh()->fase_id);
    }
}
