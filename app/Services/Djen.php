<?php

namespace App\Services;

use App\Models\Escritorio;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use App\Support\Oab;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Throwable;

/**
 * Busca no Diário de Justiça Eletrônico Nacional (API pública do CNJ) as
 * comunicações em nome dos advogados do escritório.
 *
 * Limites conhecidos: a consulta é pela OAB exata, e há tribunal que grava o
 * número com letra no fim. O serviço também recusa acessos de fora do Brasil.
 * Isto ajuda, mas não dispensa a conferência no site oficial.
 */
class Djen
{
    private const POR_PAGINA = 50;

    private const MAXIMO_DE_PAGINAS = 40;

    /** @return array{novas: int, repetidas: int, oabs: int, avisos: list<string>} */
    public function importar(Escritorio $escritorio, Carbon $inicio, Carbon $fim): array
    {
        $resultado = ['novas' => 0, 'repetidas' => 0, 'oabs' => 0, 'avisos' => []];
        $processos = $this->processosPorNumero($escritorio);
        $consultadas = [];

        $advogados = User::where('escritorio_id', $escritorio->id)->where('ativo', true)->whereNotNull('oab')->orderBy('id')->get();

        foreach ($advogados as $advogado) {
            $oab = Oab::ler($advogado->oab);
            if (! $oab) {
                $resultado['avisos'][] = "OAB de {$advogado->name} não reconhecida. Use o formato BA12345.";

                continue;
            }

            $chave = $oab['uf'].$oab['numero'];
            if (isset($consultadas[$chave])) {
                continue;
            }
            $consultadas[$chave] = true;
            $resultado['oabs']++;

            for ($pagina = 1; $pagina <= self::MAXIMO_DE_PAGINAS; $pagina++) {
                $itens = $this->consultar($oab, $inicio, $fim, $pagina);

                foreach ($itens as $item) {
                    $gravou = $this->gravar($escritorio, $advogado, $item, $processos);
                    if ($gravou !== null) {
                        $resultado[$gravou ? 'novas' : 'repetidas']++;
                    }
                }

                if (count($itens) < self::POR_PAGINA) {
                    break;
                }

                if ($pagina === self::MAXIMO_DE_PAGINAS) {
                    $resultado['avisos'][] = "Há mais publicações da OAB {$chave} do que a busca traz de uma vez. Busque um período menor.";
                }
            }
        }

        return $resultado;
    }

    /** @return list<array<string, mixed>> */
    private function consultar(array $oab, Carbon $inicio, Carbon $fim, int $pagina): array
    {
        // pausa curta entre chamadas para não sobrecarregar o serviço
        Sleep::for(500)->milliseconds();

        try {
            $resposta = Http::acceptJson()
                ->timeout(30)
                ->retry(2, 1000, throw: false)
                ->get(rtrim(config('services.djen.url'), '/').'/comunicacao', [
                    'numeroOab' => $oab['numero'],
                    'ufOab' => $oab['uf'],
                    'dataDisponibilizacaoInicio' => $inicio->format('Y-m-d'),
                    'dataDisponibilizacaoFim' => $fim->format('Y-m-d'),
                    'pagina' => $pagina,
                    'itensPorPagina' => self::POR_PAGINA,
                ]);
        } catch (Throwable $e) {
            report($e);
            throw new RuntimeException('Não foi possível falar com o DJEN. Tente de novo mais tarde.');
        }

        if ($resposta->status() === 403) {
            throw new RuntimeException('O DJEN recusou o acesso (403). Isso costuma acontecer quando o servidor está fora do Brasil.');
        }

        if (! $resposta->successful() || ! is_array($resposta->json('items'))) {
            throw new RuntimeException("O DJEN respondeu de forma inesperada (código {$resposta->status()}). Tente de novo mais tarde.");
        }

        return $resposta->json('items');
    }

    /** true = nova, false = já existia, null = ignorada. */
    private function gravar(Escritorio $escritorio, User $advogado, array $item, array $processos): ?bool
    {
        $id = (string) ($item['id'] ?? $item['hash'] ?? '');
        $data = substr((string) ($item['data_disponibilizacao'] ?? ''), 0, 10);

        if ($id === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)
            || ! empty($item['data_cancelamento']) || ($item['ativo'] ?? true) === false) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', (string) ($item['numero_processo'] ?? ''));
        $processo = $processos[$digitos] ?? null;
        $link = (string) ($item['link'] ?? '');
        $diario = implode(', ', array_filter(['DJEN', $item['siglaTribunal'] ?? null, $item['nomeOrgao'] ?? null, $item['tipoComunicacao'] ?? null]));

        $publicacao = Publicacao::firstOrCreate(
            ['escritorio_id' => $escritorio->id, 'externo_id' => mb_substr($id, 0, 64)],
            [
                'origem' => 'djen',
                'processo_id' => $processo?->id,
                'responsavel_id' => $processo?->advogado_id ?? $advogado->id,
                // a publicação oficial é o dia útil seguinte; a calculadora de prazos faz essa conta
                'data_publicacao' => $data,
                'data_disponibilizacao' => $data,
                'diario' => mb_substr($diario, 0, 255),
                'numero_processo' => mb_substr((string) ($item['numeroprocessocommascara'] ?? $item['numero_processo'] ?? ''), 0, 255) ?: null,
                'conteudo' => $this->texto((string) ($item['texto'] ?? '')) ?: '(sem texto)',
                'link' => str_starts_with($link, 'https://') && strlen($link) <= 1000 ? $link : null,
                'lida' => false,
            ]
        );

        return $publicacao->wasRecentlyCreated;
    }

    /** O texto vem às vezes em HTML: fica só o texto, com as quebras de linha. */
    private function texto(string $html): string
    {
        $html = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', $html);
        $html = preg_replace('/<br\s*\/?>|<\/(p|div|tr|li|h\d)>/i', "\n", $html);
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = preg_replace(['/[ \t\x{A0}]+/u', '/ ?\n ?/', '/\n{3,}/'], [' ', "\n", "\n\n"], $texto);

        return trim((string) $texto);
    }

    /** @return array<string, Processo> */
    private function processosPorNumero(Escritorio $escritorio): array
    {
        $mapa = [];

        foreach (Processo::where('escritorio_id', $escritorio->id)->whereNotNull('numero_processo')->get() as $processo) {
            $digitos = preg_replace('/\D/', '', $processo->numero_processo);
            if (strlen($digitos) === 20) {
                $mapa[$digitos] = $processo;
            }
        }

        return $mapa;
    }
}
