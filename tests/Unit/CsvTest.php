<?php

namespace Tests\Unit;

use App\Support\Csv;
use PHPUnit\Framework\TestCase;

class CsvTest extends TestCase
{
    public function test_separa_com_ponto_e_virgula_e_neutraliza_formulas(): void
    {
        $csv = Csv::gerar([['a;b', '=1+1', '@x', '-10,50', '-cmd', 'ação "x"']]);

        $this->assertSame("\xEF\xBB\xBF\"a;b\";'=1+1;'@x;-10,50;'-cmd;\"ação \"\"x\"\"\"\n", $csv);
    }
}
