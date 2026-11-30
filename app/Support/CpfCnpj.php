<?php

namespace App\Support;

/** Confere os dígitos de CPF e CNPJ, inclusive o CNPJ com letras (Receita Federal, 2026). */
final class CpfCnpj
{
    public static function valido(?string $documento): bool
    {
        $d = strtoupper(preg_replace('/[.\-\/\s]/', '', (string) $documento));

        if (preg_match('/^\d{11}$/', $d)) {
            return self::cpf($d);
        }

        return (bool) preg_match('/^[0-9A-Z]{12}\d{2}$/', $d) && self::cnpj($d);
    }

    private static function cpf(string $d): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $d)) {
            return false;
        }

        foreach ([9, 10] as $tamanho) {
            $soma = 0;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += (int) $d[$i] * ($tamanho + 1 - $i);
            }
            if ((int) $d[$tamanho] !== ($soma * 10) % 11 % 10) {
                return false;
            }
        }

        return true;
    }

    private static function cnpj(string $d): bool
    {
        if (preg_match('/^(.)\1{13}$/', $d)) {
            return false;
        }

        foreach ([12, 13] as $tamanho) {
            $soma = 0;
            $peso = $tamanho - 7;
            for ($i = 0; $i < $tamanho; $i++) {
                // cada caractere vale o código ASCII menos 48: "0" é 0 e "A" é 17
                $soma += (ord($d[$i]) - 48) * $peso;
                $peso = $peso === 2 ? 9 : $peso - 1;
            }
            $resto = $soma % 11;
            if ((int) $d[$tamanho] !== ($resto < 2 ? 0 : 11 - $resto)) {
                return false;
            }
        }

        return true;
    }
}
