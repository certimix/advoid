<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class AcessoTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_visitante_e_levado_ao_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
    }

    public function test_login_com_senha_certa_entra_no_painel(): void
    {
        $usuario = $this->usuario($this->escritorio());

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_login_bloqueia_depois_de_cinco_erros(): void
    {
        foreach (range(1, 5) as $tentativa) {
            $this->post('/login', ['email' => 'x@exemplo.com', 'password' => 'errada'])->assertStatus(302);
        }

        $this->post('/login', ['email' => 'x@exemplo.com', 'password' => 'errada'])->assertStatus(429);
    }

    public function test_todas_as_telas_abrem(): void
    {
        $escritorio = $this->escritorio();
        $usuario = $this->usuario($escritorio);
        $processo = $this->processo($escritorio, ['advogado_id' => $usuario->id, 'numero_processo' => '1']);

        $rotas = [
            'dashboard', 'processos.index', 'processos.create', 'processos.kanban',
            'atendimentos.index', 'atendimentos.create', 'agenda.index', 'agenda.create',
            'financeiro.index', 'financeiro.create', 'clientes.index', 'clientes.create',
            'dna.index', 'dna.create', 'publicacoes.index', 'publicacoes.create',
            'equipes.index', 'equipes.create', 'escritorio.settings',
            'prazos.calculadora', 'prazos.calendario', 'usuarios.index', 'conta', 'documentos.index', 'busca', 'auditoria.index', 'agenda.exportar', 'relatorios.index', 'documentos.gerar', 'tarefas.index',
        ];

        foreach ($rotas as $rota) {
            $resposta = $this->actingAs($usuario)->get(route($rota));
            $this->assertSame(200, $resposta->status(), "Rota {$rota}: ".$resposta->exception?->getMessage());
        }

        $this->actingAs($usuario)->get(route('processos.show', $processo))->assertOk();
        $this->actingAs($usuario)->get(route('processos.edit', $processo))->assertOk();
        $this->actingAs($usuario)->get(route('clientes.show', $processo->cliente_id))->assertOk();
        $this->actingAs($usuario)->get(route('prazos.calculadora', ['processo' => $processo->id]))->assertOk();
    }
}
