<?php

namespace Tests\Feature;

use App\Livewire\Financeiro\FinanceiroIndex;
use App\Livewire\Financeiro\LancamentoForm;
use App\Models\LancamentoFinanceiro;
use App\Support\Parcelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class FinanceiroTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_parcelas_somam_o_total_e_respeitam_o_fim_do_mes(): void
    {
        $lista = Parcelas::gerar('100', 3, '2027-01-31');

        $this->assertSame(['33.34', '33.33', '33.33'], array_column($lista, 'valor'));
        $this->assertSame(['2027-01-31', '2027-02-28', '2027-03-31'], array_column($lista, 'vencimento'));
        $this->assertSame(['50.00', '50.00'], array_column(Parcelas::gerar('50', 2, '2026-12-15', false), 'valor'));
        $this->assertSame('2027-01-15', Parcelas::gerar('50', 2, '2026-12-15', false)[1]['vencimento']);
    }

    public function test_formulario_cria_as_parcelas(): void
    {
        $usuario = $this->usuario($this->escritorio(), 'financeiro');

        Livewire::actingAs($usuario)->test(LancamentoForm::class)
            ->set('descricao', 'Honorários')
            ->set('valor', '1000')
            ->set('vencimento', '2026-12-10')
            ->set('parcelas', 4)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(4, LancamentoFinanceiro::count());
        $this->assertEquals(1000, LancamentoFinanceiro::sum('valor'));
        $this->assertDatabaseHas('lancamentos_financeiros', ['descricao' => 'Honorários (4/4)']);
        $this->actingAs($usuario)->get(route('financeiro.index', ['periodo' => 'todos']))->assertOk();
    }

    public function test_recibo_so_de_receita_recebida_e_do_proprio_escritorio(): void
    {
        $escritorio = $this->escritorio('Lima Advocacia');
        $usuario = $this->usuario($escritorio);
        $cliente = $this->cliente($escritorio, 'Maria da Silva');
        $lancamento = LancamentoFinanceiro::create([
            'escritorio_id' => $escritorio->id, 'cliente_id' => $cliente->id, 'tipo' => 'receita',
            'descricao' => 'Consulta', 'valor' => 350.5, 'status' => 'pendente',
        ]);

        $this->actingAs($usuario)->get(route('financeiro.recibo', $lancamento))->assertNotFound();

        Livewire::actingAs($usuario)->test(FinanceiroIndex::class)->call('marcarPago', $lancamento->id);

        $this->actingAs($usuario)->get(route('financeiro.recibo', $lancamento))
            ->assertOk()
            ->assertSee('Maria da Silva')
            ->assertSee('350,50')
            ->assertSee('trezentos e cinquenta reais e cinquenta centavos');

        $this->actingAs($this->usuario($escritorio, 'advogado'))->get(route('financeiro.recibo', $lancamento))->assertForbidden();
        $this->actingAs($this->usuario($this->escritorio('B')))->get(route('financeiro.recibo', $lancamento))->assertForbidden();
    }
}
