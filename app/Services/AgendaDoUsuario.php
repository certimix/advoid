<?php

namespace App\Services;

use App\Models\Compromisso;
use App\Models\Prazo;
use App\Models\Tarefa;
use App\Models\User;

/** Monta os eventos de agenda de uma pessoa: compromissos, prazos e tarefas sob sua responsabilidade. */
class AgendaDoUsuario
{
    /** @return list<array<string, mixed>> */
    public function eventos(User $usuario): array
    {
        $meus = fn (string $modelo) => $modelo::query()
            ->where('escritorio_id', $usuario->escritorio_id)
            ->where('responsavel_id', $usuario->id)
            ->with('processo');
        $doProcesso = fn ($item) => $item->processo
            ? 'Processo '.($item->processo->numero_processo ?: '#'.$item->processo->id)
            : null;

        $eventos = [];

        foreach ($meus(Compromisso::class)->where('status', 'agendado')->where('inicio', '>=', today()->subDays(30))->get() as $c) {
            $eventos[] = [
                'uid' => "compromisso-{$c->id}@advoid", 'titulo' => $c->titulo,
                'inicio' => $c->inicio, 'fim' => $c->fim, 'local' => $c->local, 'descricao' => $doProcesso($c),
            ];
        }

        foreach ($meus(Prazo::class)->whereIn('status', ['pendente', 'atrasado'])->get() as $p) {
            $eventos[] = [
                'uid' => "prazo-{$p->id}@advoid", 'titulo' => 'Prazo: '.$p->titulo,
                'inicio' => $p->data_prazo, 'dia_inteiro' => true, 'descricao' => $doProcesso($p),
            ];
        }

        foreach ($meus(Tarefa::class)->whereNull('concluida_em')->whereNotNull('data_limite')->get() as $t) {
            $eventos[] = [
                'uid' => "tarefa-{$t->id}@advoid", 'titulo' => 'Tarefa: '.$t->titulo,
                'inicio' => $t->data_limite, 'dia_inteiro' => true, 'descricao' => $doProcesso($t),
            ];
        }

        return $eventos;
    }
}
