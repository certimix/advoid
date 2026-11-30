<?php

use App\Models\User;
use App\Support\Permissoes;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\AlertasDiarios;
use App\Services\AndamentosDoPush;
use App\Services\CaixaImap;
use App\Services\Djen;
use App\Models\Escritorio;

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

/* Publicações do DJEN para todos os escritórios ativos */
Artisan::command('publicacoes:buscar {--dias=5 : Quantos dias para trás}', function (Djen $djen) {
    $falhou = false;
    $dias = max(1, min(30, (int) $this->option('dias')));

    foreach (Escritorio::where('ativo', true)->orderBy('id')->get() as $escritorio) {
        try {
            $r = $djen->importar($escritorio, today()->subDays($dias), today());
            $this->info("{$escritorio->nome}: {$r['novas']} novas, {$r['repetidas']} já existiam.");
            foreach ($r['avisos'] as $aviso) {
                $this->warn($aviso);
            }
        } catch (RuntimeException $e) {
            $this->error("{$escritorio->nome}: {$e->getMessage()}");
            report($e);
            $falhou = true;
        }
    }

    return $falhou ? 1 : 0;
})->purpose('Importa as publicações do DJEN pela OAB dos advogados');

// antes do resumo das 07:00
Schedule::command('publicacoes:buscar')->dailyAt('06:30')->withoutOverlapping();

/* Andamentos a partir do push dos tribunais */
Artisan::command('andamentos:importar {--limite=200 : Máximo de e-mails por rodada}', function (AndamentosDoPush $push) {
    if (! config('services.push.host')) {
        $this->warn('Caixa do push não configurada. Preencha PUSH_IMAP_* no .env.');

        return 0;
    }

    try {
        $r = $push->importar(app(CaixaImap::class), max(1, (int) $this->option('limite')));
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info("E-mails lidos: {$r['mensagens']}. Andamentos novos: {$r['novos']}. Repetidos: {$r['repetidos']}. Sem processo cadastrado: {$r['sem_processo']}.");
    foreach ($r['avisos'] as $aviso) {
        $this->warn($aviso);
    }

    return 0;
})->purpose('Lê a caixa do push e lança os andamentos nos processos');

Schedule::command('andamentos:importar')->hourlyAt(10)->withoutOverlapping();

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
