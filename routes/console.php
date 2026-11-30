<?php

use App\Models\User;
use App\Support\Permissoes;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\AlertasDiarios;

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

/* Resumo por e-mail de prazos, tarefas e agenda */
Artisan::command('alertas:prazos {--dias=3 : Antecedência em dias corridos}', function (AlertasDiarios $alertas) {
    if (config('mail.default') === 'log') {
        $this->warn('MAIL_MAILER=log: os e-mails só vão para o arquivo de log. Configure o SMTP no .env.');
    }

    $r = $alertas->enviar(max(0, (int) $this->option('dias')));
    $this->info("E-mails enviados: {$r['enviados']}. Falhas: {$r['falhas']}.");

    return $r['falhas'] > 0 ? 1 : 0;
})->purpose('Envia a cada pessoa o resumo do dia');

// Depende do cron: * * * * * cd /caminho/do/advoid && php artisan schedule:run
Schedule::command('alertas:prazos')->dailyAt('07:00')->withoutOverlapping();
