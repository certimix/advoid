<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class RegrasDePrazoTest extends TestCase
{
    public function test_verificacoes_das_regras_de_prazo(): void
    {
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/standalone/prazos.php'), $saida, $codigo);

        $this->assertSame(0, $codigo, implode("\n", $saida));
    }
}
