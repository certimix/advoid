<?php

namespace App\Support;

/** Tira o HTML e as sobras de formatação, deixando um texto legível. */
final class TextoSimples
{
    public static function deHtml(string $html): string
    {
        $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $html);
        $html = preg_replace('/<br\s*\/?>|<\/(p|div|tr|li|h\d|table)>/i', "\n", $html);
        $html = preg_replace('/<\/t[dh]>/i', ' ', $html);
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace(['/[ \t\x{A0}]+/u', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $texto);

        return trim((string) $texto);
    }
}
