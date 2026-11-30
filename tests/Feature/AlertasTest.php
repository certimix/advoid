<?php

namespace Tests\Feature;

use App\Mail\ResumoDiario;
use App\Models\Prazo;
use App\Models\Tarefa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class AlertasTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_cada_um_recebe_o_seu_uma_vez_por_dia(): void
    {
        Mail::fake();
        $escritorio = $this->escritorio();
        $admin = $this->usuario($escritorio);
        $advogado = $this->usuario($escritorio, 'advogado');
        $semNada = $this->usuario($escritorio, 'secretaria');
        $inativo = $this->usuario($escritorio, 'advogado', ['ativo' => false]);

        $this->prazo($escritorio->id, $advogado->id, 'Contestação', 2);
        $this->prazo($escritorio->id, $advogado->id, 'Longe', 20);
        $this->prazo($escritorio->id, $advogado->id, 'Já feito', 1, 'cumprido');
        $this->prazo($escritorio->id, null, 'Sem dono', 0);
        $this->prazo($escritorio->id, $inativo->id, 'De quem saiu', -1);
        Tarefa::create(['escritorio_id' => $escritorio->id, 'responsavel_id' => $advogado->id, 'titulo' => 'Ligar', 'data_limite' => today()]);

        $this->artisan('alertas:prazos')->assertExitCode(0);
        $this->artisan('alertas:prazos')->assertExitCode(0);

        Mail::assertSent(ResumoDiario::class, 2);
        Mail::assertSent(ResumoDiario::class, function (ResumoDiario $m) use ($advogado) {
            if (! $m->hasTo($advogado->email)) {
                return false;
            }
            $m->assertSeeInHtml('Contestação');
            $m->assertSeeInHtml('Ligar');
            $m->assertDontSeeInHtml('Longe');
            $m->assertDontSeeInHtml('Já feito');
            $m->assertDontSeeInHtml('Sem dono');

            return true;
        });
        Mail::assertSent(ResumoDiario::class, fn (ResumoDiario $m) => $m->hasTo($admin->email)
            && $m->prazos->pluck('titulo')->sort()->values()->all() === ['De quem saiu', 'Sem dono']);
        Mail::assertNotSent(ResumoDiario::class, fn (ResumoDiario $m) => $m->hasTo($semNada->email) || $m->hasTo($inativo->email));
    }

    public function test_nao_mistura_escritorios(): void
    {
        Mail::fake();
        $a = $this->escritorio('A');
        $b = $this->escritorio('B');
        $adminA = $this->usuario($a);
        $this->prazo($b->id, null, 'Do outro', 0);

        $this->artisan('alertas:prazos')->assertExitCode(0);

        Mail::assertNothingSent();
        $this->assertNotNull($adminA);
    }

    private function prazo(int $escritorio, ?int $responsavel, string $titulo, int $emDias, string $status = 'pendente'): Prazo
    {
        return Prazo::create([
            'escritorio_id' => $escritorio, 'responsavel_id' => $responsavel, 'titulo' => $titulo,
            'data_prazo' => today()->addDays($emDias), 'status' => $status,
        ]);
    }
}
