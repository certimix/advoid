<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;

final class ResultadoPrazo
{
    /**
     * @param list<DiaCalculado> $memoria
     * @param list<string>       $avisos
     */
    public function __construct(
        public readonly MarcoInicial $marco,
        public readonly DateTimeImmutable $dataMarco,
        public readonly int $quantidadeDias,
        public readonly ?DateTimeImmutable $publicacao,
        public readonly DateTimeImmutable $inicioContagem,
        public readonly DateTimeImmutable $vencimento,
        public readonly array $memoria,
        public readonly array $avisos,
        public readonly string $versaoRegras,
    ) {
    }

    /** Formato gravado junto do prazo, para auditar a conta depois. */
    public function toArray(): array
    {
        return [
            'marco' => $this->marco->value,
            'data_marco' => $this->dataMarco->format('Y-m-d'),
            'dias_uteis' => $this->quantidadeDias,
            'publicacao' => $this->publicacao?->format('Y-m-d'),
            'inicio_contagem' => $this->inicioContagem->format('Y-m-d'),
            'vencimento' => $this->vencimento->format('Y-m-d'),
            'memoria' => array_map(static fn (DiaCalculado $d) => $d->toArray(), $this->memoria),
            'avisos' => $this->avisos,
            'versao_regras' => $this->versaoRegras,
        ];
    }
}
