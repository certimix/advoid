<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

/** Tipo de data cadastrada pelo escritório no calendário forense. */
enum TipoOcorrencia: string
{
    /** Sem expediente forense: não serve para publicação nem entra na contagem. */
    case Feriado = 'feriado';

    /** Prazos suspensos por ato do tribunal: não entra na contagem. */
    case Suspensao = 'suspensao';

    /** Sistema fora do ar ou expediente reduzido: só prorroga o vencimento (art. 224, § 1º). */
    case Indisponibilidade = 'indisponibilidade';

    public function rotulo(): string
    {
        return match ($this) {
            self::Feriado => 'Feriado ou dia sem expediente',
            self::Suspensao => 'Suspensão de prazos',
            self::Indisponibilidade => 'Indisponibilidade ou expediente reduzido',
        };
    }
}
