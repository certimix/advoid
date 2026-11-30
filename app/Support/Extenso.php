<?php

namespace App\Support;

use InvalidArgumentException;

/** Valores em reais por extenso, para contratos e recibos. */
final class Extenso
{
    private const UNIDADES = ['', 'um', 'dois', 'três', 'quatro', 'cinco', 'seis', 'sete', 'oito', 'nove',
        'dez', 'onze', 'doze', 'treze', 'quatorze', 'quinze', 'dezesseis', 'dezessete', 'dezoito', 'dezenove'];

    private const DEZENAS = [2 => 'vinte', 'trinta', 'quarenta', 'cinquenta', 'sessenta', 'setenta', 'oitenta', 'noventa'];

    private const CENTENAS = [1 => 'cento', 'duzentos', 'trezentos', 'quatrocentos', 'quinhentos',
        'seiscentos', 'setecentos', 'oitocentos', 'novecentos'];

    /** @param string|int|float $valor em reais, com ponto decimal: "1234.56" */
    public static function reais(string|int|float $valor): string
    {
        $totalCentavos = (int) round(((float) $valor) * 100);

        if ($totalCentavos < 0 || $totalCentavos >= 100_000_000_000_000) {
            throw new InvalidArgumentException('Valor fora do intervalo suportado.');
        }

        $reais = intdiv($totalCentavos, 100);
        $centavos = $totalCentavos % 100;
        $partes = [];

        if ($reais > 0) {
            $moeda = $reais === 1 ? 'real' : 'reais';
            $de = $reais >= 1_000_000 && $reais % 1_000_000 === 0 ? 'de ' : '';
            $partes[] = self::inteiro($reais).' '.$de.$moeda;
        }

        if ($centavos > 0) {
            $partes[] = self::inteiro($centavos).' '.($centavos === 1 ? 'centavo' : 'centavos');
        }

        return $partes === [] ? 'zero reais' : implode(' e ', $partes);
    }

    public static function inteiro(int $numero): string
    {
        if ($numero === 0) {
            return 'zero';
        }

        $grupos = [];
        foreach ([[1_000_000_000, 'bilhão', 'bilhões'], [1_000_000, 'milhão', 'milhões'], [1000, 'mil', 'mil'], [1, '', '']] as [$base, $um, $varios]) {
            $quantidade = intdiv($numero, $base) % 1000;
            if ($quantidade === 0) {
                continue;
            }

            $texto = $base === 1000 && $quantidade === 1
                ? 'mil'
                : trim(self::ate999($quantidade).' '.($quantidade === 1 ? $um : $varios));

            $grupos[] = [$texto, $quantidade, $base];
        }

        $resultado = '';
        foreach ($grupos as $i => [$texto, $quantidade]) {
            if ($i === 0) {
                $resultado = $texto;

                continue;
            }

            $ultimo = $i === count($grupos) - 1;
            $comE = $ultimo && ($quantidade < 100 || $quantidade % 100 === 0);
            $separador = $comE ? ' e ' : ($grupos[$i - 1][2] === 1000 ? ' ' : ', ');
            $resultado .= $separador.$texto;
        }

        return $resultado;
    }

    private static function ate999(int $n): string
    {
        if ($n === 100) {
            return 'cem';
        }

        $partes = [];
        if ($n >= 100) {
            $partes[] = self::CENTENAS[intdiv($n, 100)];
            $n %= 100;
        }
        if ($n >= 20) {
            $partes[] = self::DEZENAS[intdiv($n, 10)];
            $n %= 10;
        }
        if ($n > 0) {
            $partes[] = self::UNIDADES[$n];
        }

        return implode(' e ', $partes);
    }
}
