<?php

namespace Tests\Unit;

use App\Support\CpfCnpj;
use App\Support\Ics;
use App\Support\NumeroCnj;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ValidacoesTest extends TestCase
{
    public function test_cpf_e_cnpj(): void
    {
        foreach (['529.982.247-25', '11144477735', '11.222.333/0001-81', '35.624.635/0001-44', '12.ABC.345/01DE-35', '12abc34501de35'] as $bom) {
            $this->assertTrue(CpfCnpj::valido($bom), $bom);
        }
        foreach (['529.982.247-26', '111.111.111-11', '11.222.333/0001-82', '00.000.000/0000-00', '12.ABC.345/01DE-36', '123', '', null] as $ruim) {
            $this->assertSame(false, CpfCnpj::valido($ruim), (string) $ruim);
        }
    }

    public function test_numero_cnj(): void
    {
        $this->assertTrue(NumeroCnj::valido('1234567-04.2024.8.05.0001'));
        $this->assertTrue(NumeroCnj::valido('07108028020188260100'));
        $this->assertSame(false, NumeroCnj::valido('1234567-05.2024.8.05.0001'));
        $this->assertSame(null, NumeroCnj::digitos('PROC 123/2024'));
        $this->assertSame('0710802-80.2018.8.26.0100', NumeroCnj::formatar('07108028020188260100'));
        $this->assertSame('TJBA', NumeroCnj::tribunal('1234567-04.2024.8.05.0001'));
        $this->assertSame('TJSP', NumeroCnj::tribunal('0710802-80.2018.8.26.0100'));
        $this->assertSame('TRT5', NumeroCnj::tribunal('0000012-52.2023.5.05.0031'));
        // justiça militar estadual existe só em MG, RS e SP
        $this->assertSame('TJMMG', NumeroCnj::tribunal('00000015320269130001'));
        $this->assertSame(null, NumeroCnj::tribunal('00000017520269050001'));
    }

    public function test_arquivo_de_agenda(): void
    {
        $ics = Ics::gerar([
            ['uid' => 'a@advoid', 'titulo' => 'Audiência; sala 2, térreo', 'inicio' => new DateTimeImmutable('2026-12-01 09:00', new \DateTimeZone('America/Bahia'))],
            ['uid' => 'b@advoid', 'titulo' => 'Prazo: '.str_repeat('contestação ', 20), 'inicio' => new DateTimeImmutable('2026-12-31'), 'dia_inteiro' => true],
        ], new DateTimeImmutable('2026-11-30 12:00 UTC'));

        $this->assertStringContainsString("DTSTART:20261201T120000Z\r\nDTEND:20261201T130000Z", $ics);
        $this->assertStringContainsString('SUMMARY:Audiência\; sala 2\, térreo', $ics);
        $this->assertStringContainsString("DTSTART;VALUE=DATE:20261231\r\nDTEND;VALUE=DATE:20270101", $ics);
        foreach (explode("\r\n", $ics) as $linha) {
            $this->assertTrue(strlen($linha) <= 75 && mb_check_encoding($linha, 'UTF-8'), $linha);
        }
        $this->assertStringContainsString(str_repeat('contestação ', 20), str_replace("\r\n ", '', $ics));
    }
}
