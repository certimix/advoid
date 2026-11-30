<?php

namespace Tests\Feature;

use App\Livewire\Prazos\CalculadoraPrazos;
use App\Livewire\Prazos\CalendarioForenseIndex;
use App\Models\CalendarioForense;
use App\Models\Prazo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class PrazosTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_calcula_com_o_calendario_do_escritorio_e_grava_a_memoria(): void
    {
        $escritorio = $this->escritorio();
        $usuario = $this->usuario($escritorio);

        Livewire::actingAs($usuario)->test(CalendarioForenseIndex::class)
            ->set('inicio', '2026-12-08')
            ->set('nome', 'Feriado de teste')
            ->set('fonte', 'Ato de teste')
            ->call('adicionar')
            ->assertHasNoErrors();

        Livewire::actingAs($usuario)->test(CalculadoraPrazos::class)
            ->set('data', '2026-11-26')
            ->set('dias', 10)
            ->call('calcular')
            ->assertHasNoErrors()
            ->assertSet('resultado.vencimento', '2026-12-14')
            ->assertSee('14/12/2026')
            ->set('titulo', 'Contestação')
            ->call('confirmar')
            ->assertHasNoErrors();

        $prazo = Prazo::sole();
        $this->assertSame('2026-12-14', $prazo->data_fatal->format('Y-m-d'));
        $this->assertSame($usuario->id, $prazo->confirmado_por);
        $this->assertSame('2026-11-27', $prazo->memoria_calculo['publicacao']);
    }

    public function test_calendario_de_outro_escritorio_nao_interfere(): void
    {
        CalendarioForense::create([
            'escritorio_id' => $this->escritorio('B')->id, 'tipo' => 'feriado',
            'inicio' => '2026-12-08', 'fim' => '2026-12-08', 'nome' => 'Alheio', 'fonte' => 'Ato',
        ]);

        Livewire::actingAs($this->usuario($this->escritorio('A')))->test(CalculadoraPrazos::class)
            ->set('data', '2026-11-26')
            ->set('dias', 10)
            ->call('calcular')
            ->assertSet('resultado.vencimento', '2026-12-11');
    }

    public function test_exige_fonte_e_recusa_periodo_enorme(): void
    {
        Livewire::actingAs($this->usuario($this->escritorio()))->test(CalendarioForenseIndex::class)
            ->set('inicio', '2026-01-10')
            ->set('nome', 'X')
            ->call('adicionar')
            ->assertHasErrors('fonte')
            ->set('fonte', 'Ato')
            ->set('fim', '2027-01-10')
            ->call('adicionar')
            ->assertHasErrors('fim');

        $this->assertDatabaseCount('calendario_forense', 0);
    }
}
