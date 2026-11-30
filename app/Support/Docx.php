<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/** Monta um .docx simples (texto em parágrafos) sem dependências. */
final class Docx
{
    public static function gerar(string $texto): string
    {
        $paragrafos = '';
        foreach (preg_split('/\r\n|\r|\n/', self::limpar($texto)) as $linha) {
            $paragrafos .= $linha === ''
                ? '<w:p/>'
                : '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars($linha, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</w:t></w:r></w:p>';
        }

        $cabecalho = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $w = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';

        $arquivos = [
            '[Content_Types].xml' => $cabecalho
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => $cabecalho
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
                .'</Relationships>',
            'word/_rels/document.xml.rels' => $cabecalho
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            // Arial 12, entrelinha 1,5 e texto justificado
            'word/styles.xml' => $cabecalho
                ."<w:styles {$w}><w:docDefaults>"
                .'<w:rPrDefault><w:rPr><w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/><w:sz w:val="24"/><w:lang w:val="pt-BR"/></w:rPr></w:rPrDefault>'
                .'<w:pPrDefault><w:pPr><w:spacing w:line="360" w:lineRule="auto" w:after="0"/><w:jc w:val="both"/></w:pPr></w:pPrDefault>'
                .'</w:docDefaults></w:styles>',
            // A4 com margens de 3 cm (alto e esquerda) e 2 cm (baixo e direita)
            'word/document.xml' => $cabecalho
                ."<w:document {$w}><w:body>{$paragrafos}"
                .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
                .'<w:pgMar w:top="1701" w:right="1134" w:bottom="1134" w:left="1701" w:header="708" w:footer="708" w:gutter="0"/>'
                .'</w:sectPr></w:body></w:document>',
        ];

        $caminho = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;

        if ($caminho === false || $zip->open($caminho, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível montar o arquivo Word.');
        }

        foreach ($arquivos as $nome => $conteudo) {
            $zip->addFromString($nome, $conteudo);
        }
        $zip->close();

        $bytes = file_get_contents($caminho);
        unlink($caminho);

        return $bytes;
    }

    /** Remove caracteres que o XML não aceita (comuns em texto colado de PDF). */
    private static function limpar(string $texto): string
    {
        $texto = mb_convert_encoding($texto, 'UTF-8', 'UTF-8');

        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $texto);
    }
}
