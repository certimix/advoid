<?php

namespace Tests\Unit;

use App\Support\EmailDePush;
use PHPUnit\Framework\TestCase;

class EmailDePushTest extends TestCase
{
    public function test_separa_um_andamento_por_processo(): void
    {
        $corpo = <<<'TEXTO'
        Prezado(a) Advogado(a),

        Processo: 1234567-04.2024.8.05.0001
        Data: 27/11/2026
        Movimentação: Juntada de petição de contestação.

        Processo: 0710802-80.2018.8.26.0100
        Data: 28/11/2026
        Movimentação: Designada audiência de conciliação para 15/01/2027.

        Esta mensagem é automática, favor não responder.
        As informações não dispensam a consulta aos autos.
        TEXTO;

        $itens = EmailDePush::ler('Portal e-Saj - Andamento Processual', $corpo, '2026-11-29');

        $this->assertSame(2, count($itens));
        $this->assertSame('12345670420248050001', $itens[0]['digitos']);
        $this->assertSame('2026-11-27', $itens[0]['data']);
        $this->assertStringContainsString('contestação', $itens[0]['descricao']);
        $this->assertTrue(! str_contains($itens[0]['descricao'], 'Prezado'), 'texto do outro bloco vazou');
        $this->assertTrue(! str_contains($itens[1]['descricao'], 'automática'), 'rodapé entrou na descrição');
        $this->assertSame('07108028020188260100', $itens[1]['digitos']);
        $this->assertSame('2026-11-28', $itens[1]['data']);
    }

    public function test_le_html_e_usa_a_data_do_email_quando_nao_tem_data(): void
    {
        $corpo = '<html><body><p>Processo n&ordm; 00000125220235050031</p>'
            .'<p>Sentença publicada no Diário.</p><style>.x{color:red}</style></body></html>';

        $itens = EmailDePush::ler('Push TJ', $corpo, '2026-11-30');

        $this->assertSame(1, count($itens));
        $this->assertSame('00000125220235050031', $itens[0]['digitos']);
        $this->assertSame('2026-11-30', $itens[0]['data']);
        $this->assertStringContainsString('Sentença publicada', $itens[0]['descricao']);
        $this->assertTrue(! str_contains($itens[0]['descricao'], 'color'), 'sobrou CSS');
    }

    public function test_ignora_email_sem_numero_ou_sem_texto(): void
    {
        $this->assertSame([], EmailDePush::ler('Boletim', 'Nenhum processo movimentado hoje.'));
        $this->assertSame([], EmailDePush::ler('Push', '1234567-04.2024.8.05.0001'));
    }

    public function test_nao_repete_o_mesmo_andamento_do_mesmo_email(): void
    {
        $linha = "Processo 1234567-04.2024.8.05.0001\nJuntada de documento.\n";

        $this->assertSame(1, count(EmailDePush::ler('Push', $linha.$linha)));
    }
}
