<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

use DateTimeImmutable;
use InvalidArgumentException;

/** Feriado local, suspensão ou indisponibilidade, sempre com a fonte. */
final class Ocorrencia
{
    public readonly DateTimeImmutable $inicio;

    public readonly DateTimeImmutable $fim;

    public function __construct(
        public readonly TipoOcorrencia $tipo,
        string $inicio,
        ?string $fim,
        public readonly string $nome,
        public readonly string $fonte,
    ) {
        $this->inicio = Data::deTexto($inicio);
        $this->fim = $fim === null || $fim === '' ? $this->inicio : Data::deTexto($fim);

        if ($this->fim < $this->inicio) {
            throw new InvalidArgumentException('A data final não pode ser anterior à inicial.');
        }

        if (trim($nome) === '' || trim($fonte) === '') {
            throw new InvalidArgumentException('Informe o nome e a fonte (portaria, lei ou ato).');
        }
    }

    public function cobre(DateTimeImmutable $dia): bool
    {
        return $dia >= $this->inicio && $dia <= $this->fim;
    }

    public function descricao(): string
    {
        return "{$this->nome} ({$this->fonte})";
    }
}
