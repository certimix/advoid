<?php

namespace App\Support;

/** Lê a inscrição na OAB escrita de várias formas: "BA12345", "OAB/BA 12.345", "12345-A/SP". */
final class Oab
{
    private const UFS = ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA',
        'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'];

    /** @return array{numero: string, uf: string}|null */
    public static function ler(?string $texto): ?array
    {
        $texto = strtoupper(trim((string) $texto));
        $texto = preg_replace('/\bOAB\b/', ' ', $texto);
        $texto = preg_replace('/(?<=\d)\.(?=\d)/', '', $texto);

        $uf = '('.implode('|', self::UFS).')';
        $numero = '(\d{1,7})(?:\s*-?\s*[ABNOPES](?![A-Z]))?';

        if (preg_match('/^[\s\/:-]*'.$uf.'[\s\/:-]*(?:N[º°O.]*\s*)?'.$numero.'\s*$/u', $texto, $m)) {
            return ['numero' => $m[2], 'uf' => $m[1]];
        }

        if (preg_match('/^[\s\/:-]*(?:N[º°O.]*\s*)?'.$numero.'[\s\/:-]*'.$uf.'\s*$/u', $texto, $m)) {
            return ['numero' => $m[1], 'uf' => $m[2]];
        }

        return null;
    }
}
