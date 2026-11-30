<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** Datas sem hora, em UTC, para a conta não sofrer com fuso ou horário de verão. */
final class Data
{
    public static function deTexto(string $texto): DateTimeImmutable
    {
        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto, new DateTimeZone('UTC'));

        // createFromFormat aceita 30/02 e "rola" para março; a comparação barra isso.
        if ($data === false || $data->format('Y-m-d') !== $texto) {
            throw new InvalidArgumentException("Data inválida: {$texto}. Use AAAA-MM-DD.");
        }

        return $data;
    }
}
