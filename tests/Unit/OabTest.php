<?php

namespace Tests\Unit;

use App\Support\Oab;
use PHPUnit\Framework\TestCase;

class OabTest extends TestCase
{
    public function test_le_os_formatos_comuns(): void
    {
        foreach (['BA12345', 'ba 12345', 'OAB/BA 12.345', '12345/BA', '12345-BA', 'OAB BA nº 12345', '12345A/BA', '12345-O BA', 'BA 12345-A'] as $texto) {
            $this->assertSame(['numero' => '12345', 'uf' => 'BA'], Oab::ler($texto), $texto);
        }
        $this->assertSame(['numero' => '7', 'uf' => 'SE'], Oab::ler('SE7'));
    }

    public function test_recusa_o_que_nao_e_oab(): void
    {
        foreach ([null, '', '12345', 'BA', 'XX12345', 'BA12345 e SE999', 'advogado 12345 BA'] as $texto) {
            $this->assertSame(null, Oab::ler($texto), (string) $texto);
        }
    }
}
