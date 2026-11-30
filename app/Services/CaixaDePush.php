<?php

namespace App\Services;

/** Caixa de e-mail de onde saem os avisos de push dos tribunais. */
interface CaixaDePush
{
    /**
     * Mensagens ainda não lidas.
     *
     * @return iterable<array{id: string, assunto: string, corpo: string, data: ?string}>
     */
    public function naoLidas(int $limite): iterable;

    public function marcarLida(string $id): void;
}
