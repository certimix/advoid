<?php

namespace Tests\Feature;

use App\Services\AndamentosDoPush;
use App\Services\CaixaDePush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaEscritorio;
use Tests\TestCase;

/** Caixa de e-mail de mentira, para testar sem servidor IMAP. */
class CaixaFalsa implements CaixaDePush
{
    /** @var list<string> */
    public array $lidas = [];

    public function __construct(private array $mensagens) {}

    public function naoLidas(int $limite): iterable
    {
        return array_slice($this->mensagens, 0, $limite);
    }

    public function marcarLida(string $id): void
    {
        $this->lidas[] = $id;
    }
}

class AndamentosDoPushTest extends TestCase
{
    use CriaEscritorio, RefreshDatabase;

    private function mensagem(string $id, string $corpo, ?string $data = '2026-11-29'): array
    {
        return ['id' => $id, 'assunto' => 'Push do tribunal', 'corpo' => $corpo, 'data' => $data];
    }

    public function test_lanca_o_andamento_no_processo_certo(): void
    {
        $escritorio = $this->escritorio();
        $processo = $this->processo($escritorio, ['numero_processo' => '1234567-04.2024.8.05.0001']);
        $outro = $this->processo($this->escritorio('Outro'), ['numero_processo' => '0710802-80.2018.8.26.0100']);

        $caixa = new CaixaFalsa([$this->mensagem('10', "Processo: 1234567-04.2024.8.05.0001\nJuntada de contestação.")]);
        $resultado = app(AndamentosDoPush::class)->importar($caixa);

        $this->assertSame(1, $resultado['novos']);
        $this->assertSame(['10'], $caixa->lidas);
        $lancado = $processo->movimentacoes()->sole();
        $this->assertSame('2026-11-29', $lancado->data->format('Y-m-d'));
        $this->assertSame('push', $lancado->origem);
        $this->assertSame('Juntada de contestação.', $lancado->descricao);
        $this->assertSame(0, $outro->movimentacoes()->count());
        // entra no histórico sem dono, porque veio do agendamento
        $this->assertDatabaseHas('auditoria', ['modelo' => 'Movimentacao', 'acao' => 'criou', 'user_id' => null]);
    }

    public function test_nao_duplica_quando_o_mesmo_aviso_chega_de_novo(): void
    {
        $escritorio = $this->escritorio();
        $this->processo($escritorio, ['numero_processo' => '1234567-04.2024.8.05.0001']);
        $corpo = "Processo: 1234567-04.2024.8.05.0001\nData: 27/11/2026\nSentença publicada.";

        app(AndamentosDoPush::class)->importar(new CaixaFalsa([$this->mensagem('1', $corpo)]));
        $segunda = app(AndamentosDoPush::class)->importar(new CaixaFalsa([$this->mensagem('2', $corpo)]));

        $this->assertSame(0, $segunda['novos']);
        $this->assertSame(1, $segunda['repetidos']);
        $this->assertSame(1, \App\Models\Movimentacao::count());
    }

    public function test_avisa_quando_o_processo_do_push_nao_esta_cadastrado(): void
    {
        $this->escritorio();
        $caixa = new CaixaFalsa([$this->mensagem('7', "Processo 1234567-04.2024.8.05.0001\nDespacho proferido.")]);

        $resultado = app(AndamentosDoPush::class)->importar($caixa);

        $this->assertSame(0, $resultado['novos']);
        $this->assertSame(1, $resultado['sem_processo']);
        $this->assertStringContainsString('12345670420248050001', $resultado['avisos'][0]);
        $this->assertSame(['7'], $caixa->lidas);
    }

    public function test_e_mail_sem_processo_nenhum_nao_atrapalha(): void
    {
        $resultado = app(AndamentosDoPush::class)->importar(new CaixaFalsa([
            $this->mensagem('3', 'Nenhuma movimentação hoje.'),
        ]));

        $this->assertSame(1, $resultado['mensagens']);
        $this->assertSame(0, $resultado['novos']);
    }
}
