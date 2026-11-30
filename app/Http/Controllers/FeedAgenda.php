<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AgendaDoUsuario;
use App\Support\Ics;

/**
 * Agenda em um link secreto, para o Google Agenda e o Outlook lerem sozinhos.
 * Não pede senha: quem tem o link vê a agenda, igual aos links privados do próprio Google.
 * Cada um atualiza no ritmo dele, o que pode levar horas.
 */
class FeedAgenda
{
    public function __invoke(string $token, AgendaDoUsuario $agenda)
    {
        $usuario = User::where('token_agenda', $token)->where('ativo', true)->first();
        abort_if($usuario === null || $usuario->escritorio_id === null, 404);

        return response(Ics::gerar($agenda->eventos($usuario), now()), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Cache-Control' => 'private, max-age=600',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
