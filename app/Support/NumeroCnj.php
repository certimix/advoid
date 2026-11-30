<?php

namespace App\Support;

/** Numeração única de processos (Resolução CNJ 65/2008): NNNNNNN-DD.AAAA.J.TR.OOOO */
final class NumeroCnj
{
    private const ESTADOS = [1 => 'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG',
        'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SE', 'SP', 'TO'];

    /** Só os números, quando o texto tem a cara de um número CNJ. Outros formatos devolvem null. */
    public static function digitos(?string $numero): ?string
    {
        $numero = trim((string) $numero);

        if (! preg_match('/^\d{7}-?\d{2}\.?\d{4}\.?\d\.?\d{2}\.?\d{4}$/', $numero)) {
            return null;
        }

        return preg_replace('/\D/', '', $numero);
    }

    public static function valido(string $numero): bool
    {
        $d = self::digitos($numero);
        if ($d === null) {
            return false;
        }

        // módulo 97 do número com os dois dígitos verificadores no fim, em partes para não estourar o inteiro
        $resto = 0;
        foreach (str_split(substr($d, 0, 7).substr($d, 9).substr($d, 7, 2)) as $algarismo) {
            $resto = ($resto * 10 + (int) $algarismo) % 97;
        }

        return $resto === 1;
    }

    public static function formatar(string $numero): ?string
    {
        $d = self::digitos($numero);

        return $d === null ? null : sprintf('%s-%s.%s.%s.%s.%s',
            substr($d, 0, 7), substr($d, 7, 2), substr($d, 9, 4), $d[13], substr($d, 14, 2), substr($d, 16, 4));
    }

    /** Sigla do tribunal a partir dos campos J e TR, quando dá para saber. */
    public static function tribunal(string $numero): ?string
    {
        $d = self::digitos($numero);
        if ($d === null) {
            return null;
        }

        $j = (int) $d[13];
        $tr = (int) substr($d, 14, 2);
        $uf = self::ESTADOS[$tr] ?? null;

        return match (true) {
            $j === 1 => 'STF',
            $j === 2 => 'CNJ',
            $j === 3 => 'STJ',
            $j === 4 && $tr >= 1 && $tr <= 6 => 'TRF'.$tr,
            $j === 5 && $tr === 0 => 'TST',
            $j === 5 && $tr <= 24 => 'TRT'.$tr,
            $j === 6 && $uf !== null => 'TRE-'.$uf,
            $j === 7 => 'STM',
            $j === 8 && $uf !== null => $uf === 'DF' ? 'TJDFT' : 'TJ'.$uf,
            $j === 9 && in_array($uf, ['MG', 'RS', 'SP'], true) => 'TJM'.$uf,
            default => null,
        };
    }
}
