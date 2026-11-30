<?php

namespace Tests\Feature;

use App\Livewire\Clientes\ClienteForm;
use App\Livewire\Processos\ProcessoForm;
use App\Livewire\Processos\ProcessoShow;
use App\Models\Auditoria;
use App\Models\Compromisso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class AuditoriaBuscaTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_registra_quem_mudou_o_que_sem_guardar_senha(): void
    {
        $escritorio = $this->escritorio();
        $admin = $this->usuario($escritorio);
        $this->actingAs($admin);

        $cliente = $this->cliente($escritorio, 'Nome Antigo');
        $cliente->update(['nome' => 'Nome Novo']);
        $admin->update(['password' => 'outra-senha-longa']);
        $parte = $this->processo($escritorio)->partes()->create(['tipo' => 'reu', 'nome' => 'Parte Contrária']);
        $parte->delete();

        $alteracao = Auditoria::where('modelo', 'Cliente')->where('acao', 'alterou')->firstOrFail();
        $this->assertSame(['Nome Antigo', 'Nome Novo'], $alteracao->alteracoes['nome']);
        $this->assertSame($admin->id, $alteracao->user_id);

        $senha = Auditoria::where('modelo', 'User')->where('acao', 'alterou')->latest('id')->firstOrFail();
        $this->assertSame(['password' => null], $senha->alteracoes);

        $this->assertSame(1, Auditoria::where('modelo', 'Parte')->where('acao', 'excluiu')->where('escritorio_id', $escritorio->id)->count());

        $this->get(route('auditoria.index'))->assertOk()->assertSee('Nome Novo');
    }

    public function test_acoes_das_telas_entram_no_historico(): void
    {
        $escritorio = $this->escritorio();
        $admin = $this->usuario($escritorio);
        $processo = $this->processo($escritorio);
        $parte = $processo->partes()->create(['tipo' => 'reu', 'nome' => 'Fulano']);

        Livewire::actingAs($admin)->test(ProcessoShow::class, ['processo' => $processo])->call('removerParte', $parte->id);

        $this->assertDatabaseHas('auditoria', ['modelo' => 'Parte', 'acao' => 'excluiu', 'user_id' => $admin->id]);
    }

    public function test_historico_e_so_do_admin_e_do_proprio_escritorio(): void
    {
        $meu = $this->escritorio();
        $outro = $this->escritorio('Outro');
        $this->cliente($outro, 'Cliente Alheio');

        $this->actingAs($this->usuario($meu, 'advogado'))->get(route('auditoria.index'))->assertForbidden();
        $this->actingAs($this->usuario($meu))->get(route('auditoria.index'))->assertOk()->assertDontSee('Cliente Alheio');
    }

    public function test_busca_geral_acha_por_nome_e_numero_sem_vazar_outro_escritorio(): void
    {
        $meu = $this->escritorio();
        $outro = $this->escritorio('Outro');
        $cliente = $this->cliente($meu, 'Josefa Andrade');
        $cliente->update(['cpf_cnpj' => '529.982.247-25']);
        $this->processo($meu, ['cliente_id' => $cliente->id, 'numero_processo' => '1234567-04.2024.8.05.0001']);
        $this->cliente($outro, 'Josefa de Outro Escritório');
        $usuario = $this->usuario($meu);

        $this->actingAs($usuario)->get(route('busca', ['q' => 'Josefa']))
            ->assertOk()->assertSee('Josefa Andrade')->assertSee('1234567-04.2024.8.05.0001')
            ->assertDontSee('Josefa de Outro Escritório');
        $this->actingAs($usuario)->get(route('busca', ['q' => '52998224725']))->assertSee('Josefa Andrade');
        $this->actingAs($usuario)->get(route('busca', ['q' => '12345670420248050001']))->assertSee('1234567-04.2024.8.05.0001');
    }

    public function test_cadastro_recusa_cpf_errado_mas_nao_trava_o_antigo(): void
    {
        $escritorio = $this->escritorio();
        $admin = $this->usuario($escritorio);

        Livewire::actingAs($admin)->test(ClienteForm::class)
            ->set('nome', 'Teste')->set('cpf_cnpj', '123.456.789-00')->call('save')
            ->assertHasErrors('cpf_cnpj');

        $antigo = $this->cliente($escritorio);
        $antigo->update(['cpf_cnpj' => '123.456.789-00']);

        Livewire::actingAs($admin)->test(ClienteForm::class, ['cliente' => $antigo->fresh()])
            ->set('nome', 'Nome corrigido')->call('save')
            ->assertHasNoErrors();
    }

    public function test_numero_cnj_e_conferido_e_preenche_o_tribunal(): void
    {
        $escritorio = $this->escritorio();
        $admin = $this->usuario($escritorio);
        $cliente = $this->cliente($escritorio);

        Livewire::actingAs($admin)->test(ProcessoForm::class)
            ->set('cliente_id', $cliente->id)->set('numero_processo', '1234567-05.2024.8.05.0001')->call('save')
            ->assertHasErrors('numero_processo');

        Livewire::actingAs($admin)->test(ProcessoForm::class)
            ->set('numero_processo', '12345670420248050001')
            ->assertSet('numero_processo', '1234567-04.2024.8.05.0001')
            ->assertSet('tribunal', 'TJBA');
    }

    public function test_agenda_exporta_so_o_que_e_de_quem_pediu(): void
    {
        $escritorio = $this->escritorio();
        $eu = $this->usuario($escritorio);
        $colega = $this->usuario($escritorio, 'advogado');
        foreach ([[$eu, 'Minha audiência'], [$colega, 'Audiência do colega']] as [$dono, $titulo]) {
            Compromisso::create(['escritorio_id' => $escritorio->id, 'responsavel_id' => $dono->id, 'titulo' => $titulo, 'tipo' => 'audiencia', 'inicio' => now()->addDay(), 'status' => 'agendado']);
        }

        $resposta = $this->actingAs($eu)->get(route('agenda.exportar'))->assertOk();

        $this->assertStringContainsString('Minha audiência', $resposta->getContent());
        $this->assertStringNotContainsString('Audiência do colega', $resposta->getContent());
    }
}
