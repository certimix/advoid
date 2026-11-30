<?php

namespace Tests\Feature;

use App\Livewire\Tarefas\TarefaPainel;
use App\Models\Tarefa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class TarefasTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_cria_conclui_e_aparece_no_painel_do_responsavel(): void
    {
        $escritorio = $this->escritorio();
        $chefe = $this->usuario($escritorio);
        $colega = $this->usuario($escritorio, 'estagiario');
        $processo = $this->processo($escritorio, ['numero_processo' => 'ABC-1']);

        Livewire::actingAs($chefe)->test(TarefaPainel::class)
            ->set('titulo', 'Juntar comprovantes')
            ->set('responsavel_id', $colega->id)
            ->set('processo_id', $processo->id)
            ->set('data_limite', today()->addDays(2)->format('Y-m-d'))
            ->call('salvar')
            ->assertHasNoErrors()
            ->assertDontSee('Juntar comprovantes'); // filtro padrão: só as minhas

        $this->actingAs($colega)->get(route('dashboard'))->assertOk()->assertSee('Juntar comprovantes');
        $this->actingAs($colega)->get(route('processos.show', $processo))->assertOk();

        $tarefa = Tarefa::sole();
        Livewire::actingAs($colega)->test(TarefaPainel::class)
            ->assertSee('Juntar comprovantes')
            ->call('alternar', $tarefa->id);

        $this->assertNotNull($tarefa->refresh()->concluida_em);
        $this->actingAs($colega)->get(route('dashboard'))->assertDontSee('Juntar comprovantes');
    }

    public function test_nao_atribui_nem_altera_tarefa_de_outro_escritorio(): void
    {
        $meu = $this->usuario($this->escritorio('A'));
        $outro = $this->escritorio('B');
        $alheia = Tarefa::create(['escritorio_id' => $outro->id, 'titulo' => 'Segredo']);

        Livewire::actingAs($meu)->test(TarefaPainel::class)
            ->set('titulo', 'Teste')
            ->set('responsavel_id', $this->usuario($outro)->id)
            ->call('salvar')
            ->assertHasErrors('responsavel_id');

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($meu)->test(TarefaPainel::class)->call('alternar', $alheia->id);
    }

    public function test_so_o_autor_ou_advogado_apaga(): void
    {
        $escritorio = $this->escritorio();
        $autor = $this->usuario($escritorio, 'secretaria');
        $tarefa = Tarefa::create(['escritorio_id' => $escritorio->id, 'titulo' => 'X', 'created_by' => $autor->id]);

        Livewire::actingAs($this->usuario($escritorio, 'estagiario'))->test(TarefaPainel::class)
            ->call('excluir', $tarefa->id)
            ->assertForbidden();

        Livewire::actingAs($autor)->test(TarefaPainel::class)->call('excluir', $tarefa->id);

        $this->assertDatabaseCount('tarefas', 0);
    }
}
