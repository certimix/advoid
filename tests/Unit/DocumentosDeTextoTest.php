<?php

namespace Tests\Unit;

use App\Support\Docx;
use App\Support\Extenso;
use App\Support\Marcadores;
use PHPUnit\Framework\TestCase;

class DocumentosDeTextoTest extends TestCase
{
    public function test_valor_por_extenso(): void
    {
        $casos = [
            '0' => 'zero reais',
            '0.01' => 'um centavo',
            '1' => 'um real',
            '2.50' => 'dois reais e cinquenta centavos',
            '100' => 'cem reais',
            '101' => 'cento e um reais',
            '1000' => 'mil reais',
            '1005' => 'mil e cinco reais',
            '1200' => 'mil e duzentos reais',
            '1250.75' => 'mil duzentos e cinquenta reais e setenta e cinco centavos',
            '21000' => 'vinte e um mil reais',
            '1000000' => 'um milhão de reais',
            '1000005' => 'um milhão e cinco reais',
            '2350000' => 'dois milhões, trezentos e cinquenta mil reais',
            '1234567.89' => 'um milhão, duzentos e trinta e quatro mil quinhentos e sessenta e sete reais e oitenta e nove centavos',
            '1000000000' => 'um bilhão de reais',
        ];

        foreach ($casos as $valor => $esperado) {
            $this->assertSame($esperado, Extenso::reais((string) $valor), (string) $valor);
        }
    }

    public function test_preenche_marcadores_e_avisa_o_que_faltou(): void
    {
        $saida = Marcadores::preencher('{{cliente}}, CPF {{ CLIENTE_CPF_CNPJ }}, vara {{vara}}. {{cliente}}', [
            'cliente' => 'Maria $1 \\0',
            'cliente_cpf_cnpj' => '123',
        ]);

        $this->assertSame('Maria $1 \\0, CPF 123, vara {{vara}}. Maria $1 \\0', $saida['texto']);
        $this->assertSame(['vara'], $saida['faltando']);
    }

    public function test_data_por_extenso(): void
    {
        $this->assertSame('1º de março de 2027', Marcadores::dataPorExtenso(new \DateTimeImmutable('2027-03-01')));
        $this->assertSame('30 de novembro de 2026', Marcadores::dataPorExtenso(new \DateTimeImmutable('2026-11-30')));
    }

    public function test_gera_docx_valido(): void
    {
        $bytes = Docx::gerar("Título <b> & \"aspas\"\x01\n\nSegundo parágrafo");

        $arquivo = tempnam(sys_get_temp_dir(), 't');
        file_put_contents($arquivo, $bytes);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($arquivo));

        foreach (['[Content_Types].xml', '_rels/.rels', 'word/document.xml', 'word/styles.xml', 'word/_rels/document.xml.rels'] as $parte) {
            $xml = new \DOMDocument;
            $this->assertTrue($xml->loadXML($zip->getFromName($parte)), $parte);
        }

        $corpo = new \DOMDocument;
        $corpo->loadXML($zip->getFromName('word/document.xml'));
        $this->assertStringContainsString('Título <b> & "aspas"', $corpo->textContent);
        $this->assertStringContainsString('Segundo parágrafo', $corpo->textContent);

        $zip->close();
        unlink($arquivo);
    }
}
