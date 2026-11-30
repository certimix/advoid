<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** Arquivo de agenda (iCalendar) aceito por Google, Outlook e celular. */
final class Ics
{
    /** @param list<array{uid: string, titulo: string, inicio: DateTimeInterface, fim?: ?DateTimeInterface, dia_inteiro?: bool, local?: ?string, descricao?: ?string}> $eventos */
    public static function gerar(array $eventos, DateTimeInterface $agora): string
    {
        $linhas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Advoid//Agenda//PT-BR', 'CALSCALE:GREGORIAN'];

        foreach ($eventos as $e) {
            $linhas[] = 'BEGIN:VEVENT';
            $linhas[] = 'UID:'.$e['uid'];
            $linhas[] = 'DTSTAMP:'.self::utc($agora);

            if ($e['dia_inteiro'] ?? false) {
                $dia = DateTimeImmutable::createFromInterface($e['inicio']);
                $linhas[] = 'DTSTART;VALUE=DATE:'.$dia->format('Ymd');
                $linhas[] = 'DTEND;VALUE=DATE:'.$dia->modify('+1 day')->format('Ymd');
            } else {
                $fim = $e['fim'] ?? null;
                if (! $fim || $fim <= $e['inicio']) {
                    $fim = DateTimeImmutable::createFromInterface($e['inicio'])->modify('+1 hour');
                }
                $linhas[] = 'DTSTART:'.self::utc($e['inicio']);
                $linhas[] = 'DTEND:'.self::utc($fim);
            }

            $linhas[] = 'SUMMARY:'.self::texto($e['titulo']);
            foreach (['local' => 'LOCATION', 'descricao' => 'DESCRIPTION'] as $chave => $campo) {
                if (! empty($e[$chave])) {
                    $linhas[] = $campo.':'.self::texto($e[$chave]);
                }
            }
            $linhas[] = 'END:VEVENT';
        }

        $linhas[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([self::class, 'dobrar'], $linhas))."\r\n";
    }

    private static function utc(DateTimeInterface $data): string
    {
        return DateTimeImmutable::createFromInterface($data)->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private static function texto(string $texto): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\\,', '\\n', '\\n', '\\n'], $texto);
    }

    /** Linhas com mais de 75 bytes continuam na seguinte, sem cortar letra acentuada ao meio. */
    private static function dobrar(string $linha): string
    {
        $partes = [];
        $limite = 75;
        while (strlen($linha) > $limite) {
            $parte = mb_strcut($linha, 0, $limite, 'UTF-8');
            $partes[] = $parte;
            $linha = substr($linha, strlen($parte));
            $limite = 74;
        }
        $partes[] = $linha;

        return implode("\r\n ", $partes);
    }
}
