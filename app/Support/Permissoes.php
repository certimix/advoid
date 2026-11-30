<?php

namespace App\Support;

/**
 * O que cada cargo pode fazer. Ver telas é liberado a todos do escritório,
 * menos as que aparecem aqui. Para mudar a regra, edite só este arquivo.
 */
final class Permissoes
{
    public const CARGOS = [
        'admin' => 'Administrador',
        'advogado' => 'Advogado',
        'estagiario' => 'Estagiário',
        'financeiro' => 'Financeiro',
        'secretaria' => 'Secretaria',
    ];

    private const REGRAS = [
        'escritorio.gerir' => ['admin'],
        'usuarios.gerir' => ['admin'],
        'auditoria.ver' => ['admin'],
        'equipes.gerir' => ['admin'],
        'financeiro.gerir' => ['admin', 'financeiro'],
        'processos.editar' => ['admin', 'advogado', 'secretaria'],
        'andamentos.lancar' => ['admin', 'advogado', 'secretaria', 'estagiario'],
        'clientes.editar' => ['admin', 'advogado', 'secretaria', 'estagiario'],
        'atendimentos.editar' => ['admin', 'advogado', 'secretaria', 'estagiario'],
        'agenda.editar' => ['admin', 'advogado', 'secretaria', 'estagiario'],
        'publicacoes.tratar' => ['admin', 'advogado', 'secretaria', 'estagiario'],
        'modelos.editar' => ['admin', 'advogado'],
        'prazos.confirmar' => ['admin', 'advogado'],
        'calendario.gerir' => ['admin', 'advogado'],
        'documentos.enviar' => ['admin', 'advogado', 'secretaria', 'estagiario'],
        'documentos.excluir' => ['admin', 'advogado'],
        'tarefas.editar' => ['admin', 'advogado', 'secretaria', 'estagiario', 'financeiro'],
        'tarefas.excluir' => ['admin', 'advogado'],
        'relatorios.ver' => ['admin', 'advogado', 'financeiro'],
    ];

    /** @return list<string> */
    public static function habilidades(): array
    {
        return array_keys(self::REGRAS);
    }

    public static function permite(?string $cargo, string $habilidade): bool
    {
        return in_array($cargo, self::REGRAS[$habilidade] ?? [], true);
    }
}
