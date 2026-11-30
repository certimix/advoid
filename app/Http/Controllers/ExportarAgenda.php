<?php

namespace App\Http\Controllers;

use App\Models\Compromisso;
use App\Models\Prazo;
use App\Models\Tarefa;
use App\Support\Ics;
use Illuminate\Http\Request;

/** Compromissos, prazos e tarefas de quem está logado, em um arquivo .ics. */
class ExportarAgenda
{
    public function __invoke(Request $request)
    {
        $usuario = $request->user();
        $meus = fn (string $modelo) => $modelo::query()
            ->where('escritorio_id', $usuario->escritorio_id)
            ->where('responsavel_id', $usuario->id)
            ->with('processo');
        $descricao = fn ($item) => $item->processo ? 'Processo '.($item->processo->numero_processo ?: '#'.$item->processo->id) : null;

        $eventos = [];

        foreach ($meus(Compromisso::class)->where('status', 'agendado')->where('inicio', '>=', today()->subDays(30))->get() as $c) {
            $eventos[] = ['uid' => "compromisso-{$c->id}@advoid", 'titulo' => $c->titulo, 'inicio' => $c->inicio, 'fim' => $c->fim, 'local' => $c->local, 'descricao' => $descricao($c)];
        }
        foreach ($meus(Prazo::class)->whereIn('status', ['pendente', 'atrasado'])->get() as $p) {
            $eventos[] = ['uid' => "prazo-{$p->id}@advoid", 'titulo' => 'Prazo: '.$p->titulo, 'inicio' => $p->data_prazo, 'dia_inteiro' => true, 'descricao' => $descricao($p)];
        }
        foreach ($meus(Tarefa::class)->whereNull('concluida_em')->whereNotNull('data_limite')->get() as $t) {
            $eventos[] = ['uid' => "tarefa-{$t->id}@advoid", 'titulo' => 'Tarefa: '.$t->titulo, 'inicio' => $t->data_limite, 'dia_inteiro' => true, 'descricao' => $descricao($t)];
        }

        return response(Ics::gerar($eventos, now()), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="minha-agenda.ics"',
        ]);
    }
}
