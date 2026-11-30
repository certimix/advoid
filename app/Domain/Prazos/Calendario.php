<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;

/** Responde se um dia vale para publicação e para contagem, e por quê. */
final class Calendario
{
    /** @param list<Ocorrencia> $ocorrencias datas cadastradas para o tribunal escolhido */
    public function __construct(private readonly array $ocorrencias = [])
    {
    }

    /** Recesso: 20 de dezembro a 20 de janeiro, inclusive (CPC art. 220; CLT art. 775-A). */
    public function emRecesso(DateTimeImmutable $dia): bool
    {
        $mesDia = $dia->format('m-d');

        return $mesDia >= '12-20' || $mesDia <= '01-20';
    }

    /** Fim de semana ou feriado. Null quando há expediente. */
    public function motivoSemExpediente(DateTimeImmutable $dia): ?string
    {
        $semana = (int) $dia->format('N');
        if ($semana >= 6) {
            return $semana === 6 ? 'sábado' : 'domingo';
        }

        $nacional = Feriados::nacionais((int) $dia->format('Y'))[$dia->format('m-d')] ?? null;
        if ($nacional !== null) {
            return "feriado nacional: {$nacional}";
        }

        $local = $this->ocorrencia($dia, TipoOcorrencia::Feriado);

        return $local === null ? null : "feriado: {$local->descricao()}";
    }

    /** Motivo para o dia ficar fora da contagem. Null quando o dia conta. */
    public function motivoNaoConta(DateTimeImmutable $dia): ?string
    {
        if ($this->emRecesso($dia)) {
            return 'recesso de 20/12 a 20/01';
        }

        $semExpediente = $this->motivoSemExpediente($dia);
        if ($semExpediente !== null) {
            return $semExpediente;
        }

        $suspensao = $this->ocorrencia($dia, TipoOcorrencia::Suspensao);

        return $suspensao === null ? null : "prazos suspensos: {$suspensao->descricao()}";
    }

    public function ocorrencia(DateTimeImmutable $dia, TipoOcorrencia $tipo): ?Ocorrencia
    {
        foreach ($this->ocorrencias as $ocorrencia) {
            if ($ocorrencia->tipo === $tipo && $ocorrencia->cobre($dia)) {
                return $ocorrencia;
            }
        }

        return null;
    }

    public function temOcorrenciaEntre(DateTimeImmutable $de, DateTimeImmutable $ate): bool
    {
        foreach ($this->ocorrencias as $ocorrencia) {
            if ($ocorrencia->inicio <= $ate && $ocorrencia->fim >= $de) {
                return true;
            }
        }

        return false;
    }
}
