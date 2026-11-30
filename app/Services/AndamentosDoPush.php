<?php

namespace App\Services;

use App\Models\Movimentacao;
use App\Models\Processo;
use App\Support\EmailDePush;
use Illuminate\Support\Facades\DB;

/**
 * Transforma os e-mails de push dos tribunais em andamentos dos processos.
 *
 * O push é gratuito e vem do próprio tribunal, mas é preciso cadastrar os processos
 * (ou a OAB) no site de cada um e mandar esses avisos para a caixa configurada.
 */
class AndamentosDoPush
{
    /** @return array{novos: int, repetidos: int, sem_processo: int, mensagens: int, avisos: list<string>} */
    public function importar(CaixaDePush $caixa, int $limite = 200): array
    {
        $resultado = ['novos' => 0, 'repetidos' => 0, 'sem_processo' => 0, 'mensagens' => 0, 'avisos' => []];
        $processos = $this->processosPorNumero();
        $faltando = [];

        foreach ($caixa->naoLidas($limite) as $mensagem) {
            $resultado['mensagens']++;

            foreach (EmailDePush::ler($mensagem['assunto'], $mensagem['corpo'], $mensagem['data'] ?? null) as $item) {
                $encontrados = $processos[$item['digitos']] ?? [];

                if ($encontrados === []) {
                    $resultado['sem_processo']++;
                    $faltando[$item['digitos']] = true;

                    continue;
                }

                $data = $item['data'] ?: today()->format('Y-m-d');

                foreach ($encontrados as $processoId) {
                    // whereDate para a comparação valer tanto no MySQL quanto no SQLite
                    $repetido = Movimentacao::where('processo_id', $processoId)
                        ->where('origem', 'push')
                        ->where('descricao', $item['descricao'])
                        ->whereDate('data', $data)
                        ->exists();

                    if ($repetido) {
                        $resultado['repetidos']++;

                        continue;
                    }

                    Movimentacao::create([
                        'processo_id' => $processoId,
                        'data' => $data,
                        'origem' => 'push',
                        'tipo' => 'andamento',
                        'descricao' => $item['descricao'],
                    ]);
                    $resultado['novos']++;
                }
            }

            // marcada como lida de todo jeito: senão o mesmo e-mail volta em cada busca
            $caixa->marcarLida($mensagem['id']);
        }

        if ($faltando !== []) {
            $lista = array_slice(array_keys($faltando), 0, 10);
            $resultado['avisos'][] = 'Chegou push de processo que não está cadastrado aqui: '.implode(', ', $lista)
                .(count($faltando) > 10 ? ' e outros' : '').'.';
        }

        return $resultado;
    }

    /** @return array<string, list<int>> */
    private function processosPorNumero(): array
    {
        $mapa = [];

        DB::table('processos')->whereNull('deleted_at')->whereNotNull('numero_processo')
            ->select('id', 'numero_processo')->orderBy('id')
            ->each(function ($processo) use (&$mapa) {
                $digitos = preg_replace('/\D/', '', $processo->numero_processo);

                if (strlen($digitos) === 20) {
                    $mapa[$digitos][] = (int) $processo->id;
                }
            });

        return $mapa;
    }
}
