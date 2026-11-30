<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;

final class Feriados
{
    /**
     * Feriados nacionais fixos, aplicados automaticamente.
     * Lei 662/1949 (redação da Lei 10.607/2002), Lei 6.802/1980 e Lei 14.759/2023.
     *
     * @return array<string, string> 'm-d' => nome
     */
    public static function nacionais(int $ano): array
    {
        $feriados = [
            '01-01' => 'Confraternização Universal',
            '04-21' => 'Tiradentes',
            '05-01' => 'Dia do Trabalho',
            '09-07' => 'Independência',
            '10-12' => 'Nossa Senhora Aparecida',
            '11-02' => 'Finados',
            '11-15' => 'Proclamação da República',
            '12-25' => 'Natal',
        ];

        if ($ano >= 2024) {
            $feriados['11-20'] = 'Consciência Negra';
        }

        return $feriados;
    }

    /**
     * Datas móveis em que muitos tribunais não têm expediente.
     * NÃO são aplicadas sozinhas: a calculadora apenas avisa quando não estão cadastradas.
     *
     * @return array<string, string> 'Y-m-d' => nome
     */
    public static function moveis(int $ano): array
    {
        $pascoa = self::pascoa($ano);
        $datas = [
            '-48 days' => 'Segunda-feira de Carnaval',
            '-47 days' => 'Terça-feira de Carnaval',
            '-46 days' => 'Quarta-feira de Cinzas',
            '-2 days' => 'Sexta-feira Santa',
            '+60 days' => 'Corpus Christi',
        ];

        $resultado = [];
        foreach ($datas as $deslocamento => $nome) {
            $resultado[$pascoa->modify($deslocamento)->format('Y-m-d')] = $nome;
        }

        return $resultado;
    }

    /** Domingo de Páscoa no calendário gregoriano (algoritmo de Meeus/Jones/Butcher). */
    public static function pascoa(int $ano): DateTimeImmutable
    {
        $a = $ano % 19;
        $b = intdiv($ano, 100);
        $c = $ano % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Data::deTexto(sprintf('%04d-%02d-%02d', $ano, $mes, $dia));
    }
}
