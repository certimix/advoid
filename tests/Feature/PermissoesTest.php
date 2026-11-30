<?php

namespace Tests\Feature;

use App\Livewire\Conta\MinhaConta;
use App\Livewire\Processos\ProcessoShow;
use App\Livewire\Usuarios\UsuarioIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class PermissoesTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_cada_cargo_abre_so_o_que_pode(): void
    {
        $escritorio = $this->escritorio();
        $esperado = [
            // rota => cargos que entram
            'financeiro.index'    => ['admin', 'financeiro'],
            'financeiro.create'   => ['admin', 'financeiro'],
            'usuarios.index'      => ['admin'],
            'escritorio.settings' => ['admin'],
            'equipes.index'       => ['admin'],
            'auditoria.index'     => ['admin'],
            'processos.create'    => ['admin', 'advogado', 'secretaria'],
            'dna.create'          => ['admin', 'advogado'],
            'clientes.create'     => ['admin', 'advogado', 'secretaria', 'estagiario'],
            'processos.index'     => ['admin', 'advogado', 'secretaria', 'estagiario', 'financeiro', 'desconhecido'],
        ];

        foreach (['admin', 'advogado', 'estagiario', 'financeiro', 'secretaria', 'desconhecido'] as $cargo) {
            $usuario = $this->usuario($escritorio, $cargo);

            foreach ($esperado as $rota => $cargos) {
                $status = $this->actingAs($usuario)->get(route($rota))->status();
                $deveEntrar = in_array($cargo, $cargos, true);
                $this->assertSame($deveEntrar ? 200 : 403, $status, "{$cargo} em {$rota}");
            }
        }
    }

    public function test_ficha_do_processo_esconde_o_financeiro_e_recusa_acao(): void
    {
        $escritorio = $this->escritorio();
        $processo = $this->processo($escritorio);
        $estagiario = $this->usuario($escritorio, 'estagiario');

        Livewire::actingAs($estagiario)->test(ProcessoShow::class, ['processo' => $processo])
            ->assertDontSee('Financeiro')
            ->set('prazo_titulo', 'Contestação')
            ->set('prazo_data', '2026-12-30')
            ->call('addPrazo')
            ->assertForbidden();

        Livewire::actingAs($estagiario)->test(ProcessoShow::class, ['processo' => $processo])
            ->set('aba', 'financeiro')
            ->assertForbidden();

        $this->assertDatabaseCount('prazos', 0);
    }

    public function test_admin_cria_usuario_so_no_proprio_escritorio(): void
    {
        $escritorio = $this->escritorio('A');
        $admin = $this->usuario($escritorio);
        $alheio = $this->usuario($this->escritorio('B'));

        Livewire::actingAs($admin)->test(UsuarioIndex::class)
            ->set('name', 'Nova Pessoa')
            ->set('email', 'nova@exemplo.com')
            ->set('cargo', 'secretaria')
            ->set('senha', 'senha-bem-longa')
            ->call('salvar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'nova@exemplo.com', 'escritorio_id' => $escritorio->id, 'cargo' => 'secretaria']);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        Livewire::actingAs($admin)->test(UsuarioIndex::class)->call('editar', $alheio->id);
    }

    public function test_admin_nao_tira_o_proprio_acesso(): void
    {
        $admin = $this->usuario($this->escritorio());

        Livewire::actingAs($admin)->test(UsuarioIndex::class)
            ->call('editar', $admin->id)
            ->set('cargo', 'advogado')
            ->call('salvar')
            ->assertHasErrors('cargo');

        $this->assertSame('admin', $admin->refresh()->cargo);
    }

    public function test_usuario_desativado_nao_entra_e_cai_se_ja_estava_logado(): void
    {
        $usuario = $this->usuario($this->escritorio(), 'advogado', ['ativo' => false]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($usuario)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_troca_de_senha_exige_a_senha_atual(): void
    {
        $usuario = $this->usuario($this->escritorio());

        Livewire::actingAs($usuario)->test(MinhaConta::class)
            ->set('senha_atual', 'errada')
            ->set('senha', 'outra-senha-longa')
            ->set('senha_confirmation', 'outra-senha-longa')
            ->call('trocarSenha')
            ->assertHasErrors('senha_atual');

        Livewire::actingAs($usuario)->test(MinhaConta::class)
            ->set('senha_atual', 'password')
            ->set('senha', 'outra-senha-longa')
            ->set('senha_confirmation', 'outra-senha-longa')
            ->call('trocarSenha')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('outra-senha-longa', $usuario->refresh()->password));
    }

    public function test_comando_define_o_cargo(): void
    {
        $usuario = $this->usuario($this->escritorio(), 'advogado');

        $this->artisan('usuarios:cargo', ['email' => $usuario->email, 'cargo' => 'admin'])->assertExitCode(0);
        $this->assertSame('admin', $usuario->refresh()->cargo);

        $this->artisan('usuarios:cargo', ['email' => $usuario->email, 'cargo' => 'chefe'])->assertExitCode(1);
    }
}
