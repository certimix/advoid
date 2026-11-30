<?php

namespace Tests\Feature;

use App\Livewire\Agenda\AgendaIndex;
use App\Models\Compromisso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

class AgendaFeedTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    public function test_link_secreto_entrega_so_a_agenda_de_quem_pediu(): void
    {
        $escritorio = $this->escritorio();
        $eu = $this->usuario($escritorio);
        $colega = $this->usuario($escritorio, 'advogado');

        foreach ([[$eu, 'Minha audiência'], [$colega, 'Audiência do colega']] as [$dono, $titulo]) {
            Compromisso::create([
                'escritorio_id' => $escritorio->id, 'responsavel_id' => $dono->id, 'titulo' => $titulo,
                'tipo' => 'audiencia', 'inicio' => now()->addDay(), 'status' => 'agendado',
            ]);
        }

        Livewire::actingAs($eu)->test(AgendaIndex::class)->call('gerarLinkDaAgenda');
        $token = $eu->fresh()->token_agenda;
        $this->assertSame(48, strlen((string) $token));

        // sem login: é assim que o Google e o Outlook leem
        $conteudo = $this->get(route('agenda.feed', ['token' => $token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')
            ->getContent();

        $this->assertStringContainsString('Minha audiência', $conteudo);
        $this->assertStringNotContainsString('Audiência do colega', $conteudo);
    }

    public function test_link_errado_trocado_ou_de_usuario_desligado_nao_abre(): void
    {
        $escritorio = $this->escritorio();
        $usuario = $this->usuario($escritorio);

        $this->get('/agenda/'.str_repeat('z', 48).'.ics')->assertNotFound();

        Livewire::actingAs($usuario)->test(AgendaIndex::class)->call('gerarLinkDaAgenda');
        $antigo = $usuario->fresh()->token_agenda;

        Livewire::actingAs($usuario->fresh())->test(AgendaIndex::class)->call('gerarLinkDaAgenda');
        $this->get(route('agenda.feed', ['token' => $antigo]))->assertNotFound();

        $novo = $usuario->fresh()->token_agenda;
        $this->get(route('agenda.feed', ['token' => $novo]))->assertOk();

        $usuario->fresh()->update(['ativo' => false]);
        $this->get(route('agenda.feed', ['token' => $novo]))->assertNotFound();
    }
}
