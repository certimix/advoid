<?php

/**
 * Testes da calculadora de prazos. Não precisam de Composer nem de banco:
 *   php tests/standalone/prazos.php
 */

declare(strict_types=1);

spl_autoload_register(static function (string $classe): void {
    if (str_starts_with($classe, 'App\\Domain\\')) {
        require dirname(__DIR__, 2).'/app/'.str_replace('\\', '/', substr($classe, 4)).'.php';
    }
});

use App\Domain\Prazos\CalculadoraPrazo;
use App\Domain\Prazos\Calendario;
use App\Domain\Prazos\Data;
use App\Domain\Prazos\DiaCalculado;
use App\Domain\Prazos\Feriados;
use App\Domain\Prazos\MarcoInicial;
use App\Domain\Prazos\Ocorrencia;
use App\Domain\Prazos\TipoOcorrencia;

$total = 0;
$falhas = [];

function confere(string $nome, mixed $esperado, mixed $obtido): void
{
    global $total, $falhas;
    $total++;
    if ($esperado !== $obtido) {
        $falhas[] = "{$nome}: esperado ".var_export($esperado, true).', veio '.var_export($obtido, true);
    }
}

function lanca(string $nome, callable $acao): void
{
    global $total, $falhas;
    $total++;
    try {
        $acao();
        $falhas[] = "{$nome}: deveria ter recusado";
    } catch (InvalidArgumentException|RuntimeException) {
    }
}

function vence(string $data, int $dias, array $ocorrencias = [], MarcoInicial $marco = MarcoInicial::Disponibilizacao): string
{
    return (new CalculadoraPrazo(new Calendario($ocorrencias)))
        ->calcular($marco, $data, $dias)->vencimento->format('Y-m-d');
}

function ocorre(TipoOcorrencia $tipo, string $inicio, ?string $fim = null): Ocorrencia
{
    return new Ocorrencia($tipo, $inicio, $fim, 'Exemplo', 'Ato de exemplo');
}

$imaculada = ocorre(TipoOcorrencia::Feriado, '2026-12-08');

// Exemplo usado nas telas: disponibilizado qui 26/11/2026, 08/12 cadastrado.
$r = (new CalculadoraPrazo(new Calendario([$imaculada])))
    ->calcular(MarcoInicial::Disponibilizacao, '2026-11-26', 10);
confere('publicação', '2026-11-27', $r->publicacao->format('Y-m-d'));
confere('início', '2026-11-30', $r->inicioContagem->format('Y-m-d'));
confere('10 dias', '2026-12-14', $r->vencimento->format('Y-m-d'));
confere('5 dias', '2026-12-04', vence('2026-11-26', 5, [$imaculada]));
confere('15 dias atravessa o recesso', '2027-01-21', vence('2026-11-26', 15, [$imaculada]));
confere('sem o feriado local vence antes', '2026-12-11', vence('2026-11-26', 10));

// Memória: um registro por dia corrido, sem buracos, numeração de 1 a N.
$datas = array_map(fn (DiaCalculado $d) => $d->data->format('Y-m-d'), $r->memoria);
confere('memória sem buracos', count($datas), (int) Data::deTexto($datas[0])->diff($r->vencimento)->days + 1);
confere('numeração', range(1, 10), array_values(array_filter(array_map(fn ($d) => $d->numero, $r->memoria))));
confere('sem datas repetidas', count($datas), count(array_unique($datas)));

// Intimação: o dia informado é excluído.
confere('intimação sex, 1 dia', '2026-03-09', vence('2026-03-06', 1, [], MarcoInicial::Intimacao));
confere('intimação não tem publicação', null, (new CalculadoraPrazo())->calcular(MarcoInicial::Intimacao, '2026-03-06', 1)->publicacao);

// Feriados nacionais.
confere('Tiradentes', '2026-04-22', vence('2026-04-20', 1, [], MarcoInicial::Intimacao));
confere('Independência', '2026-09-08', vence('2026-09-04', 1, [], MarcoInicial::Intimacao));
confere('Consciência Negra 2026', '2026-11-23', vence('2026-11-19', 1, [], MarcoInicial::Intimacao));
confere('20/11 era dia normal em 2023', '2023-11-20', vence('2023-11-17', 1, [], MarcoInicial::Intimacao));

// Recesso: limites inclusivos.
confere('19/12 ainda conta', '2025-12-19', vence('2025-12-18', 1, [], MarcoInicial::Intimacao));
confere('depois volta em 21/01', '2026-01-21', vence('2025-12-19', 1, [], MarcoInicial::Intimacao));
confere('publicação no recesso, conta 21/01', '2027-01-21', vence('2026-12-18', 1));
$noRecesso = (new CalculadoraPrazo())->calcular(MarcoInicial::Disponibilizacao, '2026-12-18', 1);
confere('avisa publicação no recesso', true, str_contains(implode(' ', $noRecesso->avisos), 'caiu no recesso'));

// Suspensão não impede a publicação, só a contagem. Feriado impede os dois.
$suspensao = ocorre(TipoOcorrencia::Suspensao, '2026-03-09', '2026-03-10');
$comSuspensao = (new CalculadoraPrazo(new Calendario([$suspensao])))
    ->calcular(MarcoInicial::Disponibilizacao, '2026-03-06', 1);
confere('publica em dia suspenso', '2026-03-09', $comSuspensao->publicacao->format('Y-m-d'));
confere('conta depois da suspensão', '2026-03-11', $comSuspensao->vencimento->format('Y-m-d'));
$feriado = ocorre(TipoOcorrencia::Feriado, '2026-03-09');
$comFeriado = (new CalculadoraPrazo(new Calendario([$feriado])))
    ->calcular(MarcoInicial::Disponibilizacao, '2026-03-06', 1);
confere('feriado adia a publicação', '2026-03-10', $comFeriado->publicacao->format('Y-m-d'));
confere('feriado: vencimento', '2026-03-11', $comFeriado->vencimento->format('Y-m-d'));

// Indisponibilidade: só no vencimento muda a data.
$noFim = ocorre(TipoOcorrencia::Indisponibilidade, '2026-03-13');
$noMeio = ocorre(TipoOcorrencia::Indisponibilidade, '2026-03-11');
confere('base', '2026-03-13', vence('2026-03-06', 5, [], MarcoInicial::Intimacao));
confere('queda no meio não muda', '2026-03-13', vence('2026-03-06', 5, [$noMeio], MarcoInicial::Intimacao));
confere('queda no fim prorroga', '2026-03-16', vence('2026-03-06', 5, [$noFim], MarcoInicial::Intimacao));
confere('quedas seguidas', '2026-03-18', vence('2026-03-06', 5, [ocorre(TipoOcorrencia::Indisponibilidade, '2026-03-13', '2026-03-17')], MarcoInicial::Intimacao));

// Páscoa e datas móveis: apenas avisam, não são aplicadas sozinhas.
foreach (['2024' => '03-31', '2025' => '04-20', '2026' => '04-05', '2027' => '03-28', '2038' => '04-25'] as $ano => $md) {
    confere("Páscoa {$ano}", "{$ano}-{$md}", Feriados::pascoa((int) $ano)->format('Y-m-d'));
}
$carnaval = (new CalculadoraPrazo())->calcular(MarcoInicial::Intimacao, '2026-02-13', 3);
confere('carnaval não aplicado sozinho', '2026-02-18', $carnaval->vencimento->format('Y-m-d'));
confere('carnaval avisado', true, str_contains(implode(' ', $carnaval->avisos), 'Carnaval (16/02/2026)'));

// Entradas inválidas.
lanca('zero dias', fn () => vence('2026-03-06', 0));
lanca('dias demais', fn () => vence('2026-03-06', 366));
lanca('30 de fevereiro', fn () => vence('2026-02-30', 5));
lanca('formato brasileiro', fn () => vence('06/03/2026', 5));
lanca('antes do CPC', fn () => vence('2015-03-06', 5));
lanca('ocorrência invertida', fn () => ocorre(TipoOcorrencia::Feriado, '2026-03-10', '2026-03-09'));
lanca('ocorrência sem fonte', fn () => new Ocorrencia(TipoOcorrencia::Feriado, '2026-03-10', null, 'X', ' '));
lanca('suspensão sem fim', fn () => vence('2026-03-06', 5, [ocorre(TipoOcorrencia::Suspensao, '2026-01-01', '2099-12-31')]));

// Propriedades em milhares de datas.
mt_srand(2026);
$violacoes = 0;
for ($i = 0; $i < 3000; $i++) {
    $base = Data::deTexto('2024-01-01')->modify('+'.mt_rand(0, 1400).' days')->format('Y-m-d');
    $n = mt_rand(1, 40);
    $marco = mt_rand(0, 1) ? MarcoInicial::Disponibilizacao : MarcoInicial::Intimacao;
    $extra = Data::deTexto($base)->modify('+'.mt_rand(1, 60).' days')->format('Y-m-d');
    $tipo = TipoOcorrencia::cases()[mt_rand(0, 2)];

    $calendario = new Calendario();
    $res = (new CalculadoraPrazo($calendario))->calcular($marco, $base, $n);
    $uteis = 0;
    for ($d = $res->inicioContagem; $d <= $res->vencimento; $d = $d->modify('+1 day')) {
        $uteis += $calendario->motivoNaoConta($d) === null ? 1 : 0;
    }

    $violacoes += $uteis !== $n;
    $violacoes += $calendario->motivoNaoConta($res->vencimento) !== null;
    // Cadastrar uma data nunca antecipa o vencimento; mais dias também não.
    $violacoes += vence($base, $n, [ocorre($tipo, $extra)], $marco) < $res->vencimento->format('Y-m-d');
    $violacoes += vence($base, $n + 1, [], $marco) <= $res->vencimento->format('Y-m-d');
}
confere('propriedades em 3000 casos', 0, $violacoes);

foreach ($falhas as $falha) {
    echo "FALHOU  {$falha}\n";
}
echo ($total - count($falhas))."/{$total} verificações passaram\n";
exit($falhas === [] ? 0 : 1);
