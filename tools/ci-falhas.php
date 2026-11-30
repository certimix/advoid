<?php

/** Publica no GitHub, como anotações, o motivo de uma falha do teste automático. */

declare(strict_types=1);

function anotar(string $titulo, string $texto): void
{
    $texto = str_replace(['%', "\r", "\n"], ['%25', '%0D', '%0A'], mb_substr(trim($texto), 0, 1800));
    echo "::error title={$titulo}::{$texto}\n";
}

if (is_file('junit.xml') && ($xml = simplexml_load_file('junit.xml')) !== false) {
    $falhas = $xml->xpath('//testcase[failure or error]') ?: [];
    foreach (array_slice($falhas, 0, 9) as $caso) {
        $motivo = (string) ($caso->error[0] ?? $caso->failure[0]);
        anotar(preg_replace('/[^\w ]/u', ' ', (string) $caso['class'].' '.(string) $caso['name']), $motivo);
    }
    if ($falhas !== []) {
        anotar('Total de falhas', (string) count($falhas));

        return;
    }
}

foreach (['migrate.log', 'composer.log'] as $log) {
    if (is_file($log)) {
        anotar($log, implode("\n", array_slice(file($log, FILE_IGNORE_NEW_LINES) ?: [], -25)));

        return;
    }
}
