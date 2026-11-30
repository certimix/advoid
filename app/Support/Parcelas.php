<?php

namespace App\Support;

use DateTimeImmutable;
use InvalidArgumentException;

/** Parcelas ou mensalidades: uma por mês, sem perder centavo e sem pular fevereiro. */
final class Parcelas
{
    /**
     * @param bool $dividir true divide o valor entre as parcelas; false repete o valor em cada uma
     * @return list<array{numero: int, valor: string, vencimento: string}>
     */
    public static function gerar(string|float $valor, int $quantidade, string $primeira, bool $dividir = true): array
    {
        $centavos = (int) round(((float) $valor) * 100);
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $primeira);

        if ($quantidade < 1 || $quantidade > 120 || $centavos < 0 || ! $data) {
            throw new InvalidArgumentException('Parcelamento inválido.');
        }
        if ($dividir && $centavos < $quantidade) {
            throw new InvalidArgumentException('O valor é pequeno demais para tantas parcelas.');
        }

        $base = $dividir ? intdiv($centavos, $quantidade) : $centavos;
        $sobra = $dividir ? $centavos % $quantidade : 0;
        $dia = (int) $data->format('j');
        $parcelas = [];

        for ($i = 0; $i < $quantidade; $i++) {
            $mes = $data->modify('first day of this month')->modify("+{$i} months");
            $vencimento = $mes->setDate((int) $mes->format('Y'), (int) $mes->format('n'), min($dia, (int) $mes->format('t')));

            $parcelas[] = [
                'numero' => $i + 1,
                // os centavos que sobram vão nas primeiras parcelas
                'valor' => number_format(($base + ($i < $sobra ? 1 : 0)) / 100, 2, '.', ''),
                'vencimento' => $vencimento->format('Y-m-d'),
            ];
        }

        return $parcelas;
    }
}
