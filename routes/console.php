<?php

use App\Models\User;
use App\Support\Permissoes;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/* Troca o cargo de um usuário: php artisan usuarios:cargo email@escritorio.com admin */
Artisan::command('usuarios:cargo {email} {cargo}', function (string $email, string $cargo) {
    if (! array_key_exists($cargo, Permissoes::CARGOS)) {
        $this->error('Cargo inválido. Use: '.implode(', ', array_keys(Permissoes::CARGOS)));

        return 1;
    }

    $usuario = User::where('email', $email)->first();
    if (! $usuario) {
        $this->error('Usuário não encontrado.');

        return 1;
    }

    $usuario->update(['cargo' => $cargo, 'ativo' => true]);
    $this->info("{$usuario->name} agora é ".Permissoes::CARGOS[$cargo].'.');

    return 0;
})->purpose('Define o cargo de um usuário e reativa o acesso');
