<?php

namespace App\Support;

/** CSV que o Excel em português abre direito: ponto e vírgula, acentos e sem fórmulas escondidas. */
final class Csv
{
    /** @param list<list<mixed>> $linhas */
    public static function gerar(array $linhas): string
    {
        $saida = fopen('php://temp', 'r+');
        fwrite($saida, "\xEF\xBB\xBF");

        foreach ($linhas as $linha) {
            fputcsv($saida, array_map([self::class, 'seguro'], $linha), ';', '"', '');
        }

        rewind($saida);
        $texto = stream_get_contents($saida);
        fclose($saida);

        return $texto;
    }

    /** Texto começando com = + - @ viraria fórmula na planilha; números continuam números. */
    private static function seguro(mixed $celula): string
    {
        $texto = (string) $celula;

        if (preg_match('/^[=+\-@\t\r]/', $texto) && ! preg_match('/^-?\d+(,\d+)?$/', $texto)) {
            return "'".$texto;
        }

        return $texto;
    }
}
