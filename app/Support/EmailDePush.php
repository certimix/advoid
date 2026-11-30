<?php

namespace App\Support;

/**
 * Lê um e-mail de push de tribunal e separa as movimentações por processo.
 *
 * Cada tribunal escreve do seu jeito, então a leitura é genérica: acha os números
 * no padrão CNJ e guarda o texto que vem com cada um. Serve para não digitar na mão,
 * mas não substitui a conferência nos autos.
 */
final class EmailDePush
{
    private const NUMERO = '/\d{7}-?\d{2}\.?\d{4}\.?\d\.?\d{2}\.?\d{4}/';

    /** Linha que sobrou só com o rótulo do número, depois de tirar o número. */
    private const ROTULO = '/^(processo|proc\.?|autos|n[úu]mero|n[ºo°]|protocolo)[\s:nº°.\-]*$/iu';

    /** Linhas de rodapé e aviso que não são andamento. */
    private const RUIDO = '/mensagem (autom|enviada)|n[ãa]o resp|favor n[ãa]o|servi[çc]o de push|descadastr|cadastrad[ao] no push|unsubscribe|aten?ciosamente|este e-?mail|n[ãa]o dispensa|poder judici[áa]rio$|^https?:\/\//iu';

    /**
     * @return list<array{digitos: string, data: ?string, descricao: string}>
     */
    public static function ler(string $assunto, string $corpo, ?string $dataDoEmail = null): array
    {
        $texto = TextoSimples::deHtml($assunto."\n".$corpo);

        if (! preg_match_all(self::NUMERO, $texto, $achados, PREG_OFFSET_CAPTURE)) {
            return [];
        }

        $itens = [];
        $vistos = [];

        foreach ($achados[0] as $i => [$numero, $onde]) {
            // o bloco de um processo vai do começo da linha dele até a linha do próximo,
            // senão o rótulo "Processo:" do próximo entra na descrição deste
            $inicio = self::inicioDaLinha($texto, $onde);
            $proximo = $achados[0][$i + 1] ?? null;
            $fim = match (true) {
                $proximo === null => strlen($texto),
                self::inicioDaLinha($texto, $proximo[1]) > $inicio => self::inicioDaLinha($texto, $proximo[1]),
                default => $proximo[1],
            };
            $bloco = substr($texto, $inicio, $fim - $inicio);
            $digitos = preg_replace('/\D/', '', $numero);

            $descricao = self::descricao($bloco);
            if ($descricao === '') {
                continue;
            }

            // o mesmo processo pode aparecer duas vezes no e-mail com o mesmo texto
            $chave = $digitos.'|'.$descricao;
            if (isset($vistos[$chave])) {
                continue;
            }
            $vistos[$chave] = true;

            $itens[] = [
                'digitos' => $digitos,
                'data' => self::data($bloco) ?? $dataDoEmail,
                'descricao' => $descricao,
            ];
        }

        return $itens;
    }

    private static function descricao(string $bloco): string
    {
        $linhas = [];

        foreach (explode("\n", preg_replace(self::NUMERO, ' ', $bloco)) as $linha) {
            $linha = trim(preg_replace('/^[\s\|:;.\-–—]+|[\s\|]+$/u', '', $linha));

            if ($linha !== '' && ! preg_match(self::ROTULO, $linha) && ! preg_match(self::RUIDO, $linha)) {
                $linhas[] = $linha;
            }
        }

        $descricao = trim(implode("\n", $linhas));

        return mb_strlen($descricao) < 10 ? '' : mb_substr($descricao, 0, 2000);
    }

    private static function inicioDaLinha(string $texto, int $onde): int
    {
        $quebra = strrpos(substr($texto, 0, $onde), "\n");

        return $quebra === false ? 0 : $quebra + 1;
    }

    private static function data(string $bloco): ?string
    {
        if (preg_match('/\b(\d{2})\/(\d{2})\/(\d{4})\b/', $bloco, $m)
            && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return null;
    }
}
