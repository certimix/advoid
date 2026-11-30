<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * Prazo processual em dias úteis: CPC (arts. 219, 220 e 224), Juizados Especiais
 * (Lei 9.099/1995, art. 12-A) e Justiça do Trabalho (CLT, arts. 775 e 775-A).
 *
 * Fora do escopo: prazos penais, prescrição e decadência, intimação eletrônica
 * tácita (Lei 11.419/2006, art. 5º), Domicílio Judicial Eletrônico e prazo em
 * dobro (informe a quantidade de dias já dobrada).
 *
 * Princípio: na dúvida, a data mais cedo, com aviso.
 */
final class CalculadoraPrazo
{
    public const VERSAO_REGRAS = '2026.1';

    private const MAXIMO_DIAS = 365;

    private const LIMITE_PASSOS = 3000;

    public function __construct(private readonly Calendario $calendario = new Calendario())
    {
    }

    public function calcular(MarcoInicial $marco, string $data, int $dias): ResultadoPrazo
    {
        if ($dias < 1 || $dias > self::MAXIMO_DIAS) {
            throw new InvalidArgumentException('Informe de 1 a '.self::MAXIMO_DIAS.' dias úteis.');
        }

        $dataMarco = Data::deTexto($data);
        if ($dataMarco < Data::deTexto('2016-03-18') || $dataMarco > Data::deTexto('2100-12-31')) {
            throw new InvalidArgumentException('A data precisa estar entre 18/03/2016 (vigência do CPC) e 2100.');
        }

        $avisos = [];
        $memoria = [new DiaCalculado($dataMarco, DiaCalculado::MARCO, motivo: $marco->rotulo())];

        if ($this->calendario->motivoSemExpediente($dataMarco) !== null) {
            $avisos[] = 'A data informada cai em dia sem expediente. Confira se ela está certa.';
        }

        // 1. Publicação: primeiro dia com expediente depois da disponibilização.
        $publicacao = null;
        $cursor = $dataMarco;
        if ($marco === MarcoInicial::Disponibilizacao) {
            $passos = 0;
            while (true) {
                $cursor = $this->proximoDia($cursor, $passos);
                $motivo = $this->calendario->motivoSemExpediente($cursor);
                if ($motivo === null) {
                    break;
                }
                $memoria[] = new DiaCalculado($cursor, DiaCalculado::NAO_CONTA, motivo: $motivo);
            }
            $publicacao = $cursor;
            $memoria[] = new DiaCalculado($publicacao, DiaCalculado::PUBLICACAO, motivo: 'publicação');
        }

        $diaDoComeco = $publicacao ?? $dataMarco;

        if ($this->calendario->emRecesso($diaDoComeco)) {
            $avisos[] = 'A publicação ou intimação caiu no recesso. Há entendimentos diferentes sobre '
                .'o primeiro dia da contagem; foi usada a opção que vence mais cedo.';
        }

        if ($this->calendario->ocorrencia($diaDoComeco, TipoOcorrencia::Indisponibilidade) !== null) {
            $avisos[] = 'Há indisponibilidade no dia do começo (art. 224, § 1º). O começo não foi '
                .'prorrogado automaticamente: confira se cabe.';
        }

        // 2. Contagem: exclui o dia do começo e inclui o do vencimento.
        $contados = 0;
        $inicio = null;
        $passos = 0;
        while (true) {
            $cursor = $this->proximoDia($cursor, $passos);
            $motivo = $this->calendario->motivoNaoConta($cursor);
            if ($motivo !== null) {
                $memoria[] = new DiaCalculado($cursor, DiaCalculado::NAO_CONTA, motivo: $motivo);

                continue;
            }

            if ($contados < $dias) {
                $contados++;
                $inicio ??= $cursor;
            }

            if ($contados < $dias) {
                $memoria[] = new DiaCalculado($cursor, DiaCalculado::CONTADO, $contados);

                continue;
            }

            // 3. Vencimento em dia com indisponibilidade passa para o próximo dia útil.
            $queda = $this->calendario->ocorrencia($cursor, TipoOcorrencia::Indisponibilidade);
            if ($queda !== null) {
                $memoria[] = new DiaCalculado(
                    $cursor,
                    DiaCalculado::PRORROGADO,
                    motivo: "vencimento prorrogado: {$queda->descricao()}",
                );

                continue;
            }

            $memoria[] = new DiaCalculado($cursor, DiaCalculado::VENCIMENTO, $contados);
            break;
        }

        $vencimento = $cursor;

        return new ResultadoPrazo(
            $marco,
            $dataMarco,
            $dias,
            $publicacao,
            $inicio,
            $vencimento,
            $memoria,
            [...$avisos, ...$this->avisosDoPeriodo($dataMarco, $vencimento)],
            self::VERSAO_REGRAS,
        );
    }

    private function proximoDia(DateTimeImmutable $dia, int &$passos): DateTimeImmutable
    {
        if (++$passos > self::LIMITE_PASSOS) {
            throw new RuntimeException('O calendário cadastrado não deixa o prazo terminar. Revise as suspensões.');
        }

        return $dia->modify('+1 day');
    }

    /** @return list<string> */
    private function avisosDoPeriodo(DateTimeImmutable $de, DateTimeImmutable $ate): array
    {
        $avisos = [];

        for ($ano = (int) $de->format('Y'); $ano <= (int) $ate->format('Y'); $ano++) {
            foreach (Feriados::moveis($ano) as $texto => $nome) {
                $dia = Data::deTexto($texto);
                $cadastrado = $this->calendario->motivoNaoConta($dia) !== null
                    || $this->calendario->ocorrencia($dia, TipoOcorrencia::Indisponibilidade) !== null;

                if ($dia > $de && $dia <= $ate && ! $cadastrado) {
                    $avisos[] = "{$nome} ({$dia->format('d/m/Y')}) está no período e foi tratada como dia "
                        .'normal. Se o tribunal não teve expediente, cadastre a data.';
                }
            }
        }

        if (! $this->calendario->temOcorrenciaEntre($de, $ate)) {
            $avisos[] = 'Nenhum feriado local, suspensão ou indisponibilidade cadastrado neste período. '
                .'Confira o calendário do tribunal.';
        }

        $avisos[] = 'Cálculo sugerido. Um advogado precisa conferir e confirmar o prazo.';

        return $avisos;
    }
}
