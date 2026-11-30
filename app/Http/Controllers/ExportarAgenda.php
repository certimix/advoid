<?php

namespace App\Http\Controllers;

use App\Services\AgendaDoUsuario;
use App\Support\Ics;
use Illuminate\Http\Request;

/** Baixa a agenda de quem está logado como arquivo .ics (uma foto do momento). */
class ExportarAgenda
{
    public function __invoke(Request $request, AgendaDoUsuario $agenda)
    {
        return response(Ics::gerar($agenda->eventos($request->user()), now()), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="minha-agenda.ics"',
        ]);
    }
}
