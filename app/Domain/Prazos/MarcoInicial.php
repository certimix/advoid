<?php

declare(strict_types=1);

namespace App\Domain\Prazos;

/** O que a data informada representa. */
enum MarcoInicial: string
{
    /** Disponibilização no Diário de Justiça eletrônico (art. 224, §§ 2º e 3º). */
    case Disponibilizacao = 'disponibilizacao';

    /** Dia da intimação ou da publicação: é excluído e a contagem começa depois. */
    case Intimacao = 'intimacao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Disponibilizacao => 'Disponibilização no Diário eletrônico',
            self::Intimacao => 'Intimação ou publicação',
        };
    }
}
