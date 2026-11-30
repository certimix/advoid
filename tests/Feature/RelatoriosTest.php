<?php

namespace Tests\Feature;

use App\Livewire\Relatorios\RelatorioIndex;
use App\Models\LancamentoFinanceiro;
use App\Models\Prazo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class RelatoriosTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_conta_prazos_processos_parados_e_inadimplencia(): void
    {
        $this->travelTo('2026-11-30 10:00:00');
        $escritorio = $this->escritorio('A');
        $outro = $this->escritorio('B');
        $admin = $this->usuario($escritorio);
        $cliente = $this->cliente($escritorio, 'Devedor Silva');

        foreach ([[$escritorio, 'Meu atrasado', '2026-11-10', 'pendente'], [$escritorio, 'Feito', '2026-11-30', 'cumprido'], [$outro, 'Alheio', '2026-11-10', 'pendente']] as [$e, $titulo, $data, $status]) {
            Prazo::create(['escritorio_id' => $e->id, 'titulo' => $titulo, 'data_prazo' => $data, 'status' => $status, 'concluido_em' => $status === 'cumprido' ? now() : null]);
        }

        $parado = $this->processo($escritorio, ['numero_processo' => 'PARADO-1', 'cliente_id' => $cliente->id]);
        $parado->movimentacoes()->create(['data' => '2026-08-01', 'descricao' => 'antigo']);
        $this->processo($escritorio, ['numero_processo' => 'NOVO-2'])->movimentacoes()->create(['data' => '2026-11-29', 'descricao' => 'recente']);

        LancamentoFinanceiro::create(['escritorio_id' => $escritorio->id, 'cliente_id' => $cliente->id, 'tipo' => 'receita', 'descricao' => 'Parcela', 'valor' => 500, 'valor_pago' => 100, 'status' => 'pago_parcial', 'vencimento' => '2026-11-05']);

        $tela = Livewire::actingAs($admin)->test(RelatorioIndex::class)
            ->assertSee('Meu atrasado')
            ->assertDontSee('Alheio')
            ->assertViewHas('totais', ['Cumprido no prazo' => 1, 'Cumprido com atraso' => 0, 'Pendente' => 0, 'Atrasado' => 1]);
        $tela->call('exportar')->assertFileDownloaded('relatorio-prazos-2026-11-30.csv');

        $tela->set('aba', 'processos')->assertSee('PARADO-1')->assertDontSee('NOVO-2')
            ->call('exportar')->assertFileDownloaded('relatorio-processos-2026-11-30.csv');

        $tela->set('aba', 'financeiro')->assertSee('Devedor Silva')->assertSee('R$ 400,00')
            ->call('exportar')->assertFileDownloaded('relatorio-financeiro-2026-11-30.csv');
    }

    public function test_advogado_nao_ve_relatorio_financeiro_e_estagiario_nao_entra(): void
    {
        $escritorio = $this->escritorio();

        Livewire::actingAs($this->usuario($escritorio, 'advogado'))->test(RelatorioIndex::class)
            ->set('aba', 'financeiro')
            ->assertForbidden();

        $this->actingAs($this->usuario($escritorio, 'estagiario'))->get(route('relatorios.index'))->assertForbidden();
    }
}
