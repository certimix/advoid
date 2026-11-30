<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;

/** Uma linha da memória de cálculo. */
final class DiaCalculado
{
    public const MARCO = 'marco';

    public const PUBLICACAO = 'publicacao';

    public const NAO_CONTA = 'nao_conta';

    public const CONTADO = 'contado';

    public const PRORROGADO = 'prorrogado';

    public const VENCIMENTO = 'vencimento';

    public function __construct(
        public readonly DateTimeImmutable $data,
        public readonly string $situacao,
        public readonly ?int $numero = null,
        public readonly ?string $motivo = null,
    ) {
    }

    /** @return array{data: string, situacao: string, numero: int|null, motivo: string|null} */
    public function toArray(): array
    {
        return [
            'data' => $this->data->format('Y-m-d'),
            'situacao' => $this->situacao,
            'numero' => $this->numero,
            'motivo' => $this->motivo,
        ];
    }
}
