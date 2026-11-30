<?php

namespace Tests\Concerns;

use App\Models\Cliente;
use App\Models\Escritorio;
use App\Models\Processo;
use App\Models\User;

trait CriaEscritorio
{
    protected function escritorio(string $nome = 'Escritório de teste'): Escritorio
    {
        return Escritorio::create(['nome' => $nome, 'ativo' => true]);
    }

    protected function usuario(Escritorio $escritorio, string $cargo = 'admin', array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'escritorio_id' => $escritorio->id,
            'cargo' => $cargo,
            'ativo' => true,
        ], $extra));
    }

    protected function cliente(Escritorio $escritorio, string $nome = 'Cliente de teste'): Cliente
    {
        return Cliente::create(['escritorio_id' => $escritorio->id, 'nome' => $nome]);
    }

    protected function processo(Escritorio $escritorio, array $extra = []): Processo
    {
        return Processo::create(array_merge([
            'escritorio_id' => $escritorio->id,
            'cliente_id' => $this->cliente($escritorio)->id,
            'status' => 'ativo',
            'fase' => 'inicial',
        ], $extra));
    }
}
