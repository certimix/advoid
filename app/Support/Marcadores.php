<?php

namespace App\Support;

/** Troca {{marcadores}} de um modelo pelos dados reais. O que faltar continua no texto. */
final class Marcadores
{
    public const DISPONIVEIS = [
        'cliente' => 'Nome do cliente',
        'cliente_cpf_cnpj' => 'CPF ou CNPJ do cliente',
        'cliente_rg' => 'RG do cliente',
        'cliente_endereco' => 'Endereço completo do cliente',
        'cliente_email' => 'E-mail do cliente',
        'cliente_telefone' => 'Telefone do cliente',
        'processo_numero' => 'Número do processo',
        'tipo_acao' => 'Tipo de ação',
        'vara' => 'Vara',
        'comarca' => 'Comarca',
        'tribunal' => 'Tribunal',
        'valor_causa' => 'Valor da causa',
        'valor_causa_extenso' => 'Valor da causa por extenso',
        'parte_contraria' => 'Parte contrária (cadastrada no processo)',
        'advogado' => 'Advogado responsável',
        'advogado_oab' => 'OAB do advogado',
        'escritorio' => 'Nome do escritório',
        'escritorio_cnpj' => 'CNPJ do escritório',
        'escritorio_endereco' => 'Endereço do escritório',
        'cidade' => 'Cidade do escritório',
        'data' => 'Data de hoje (31/12/2026)',
        'data_extenso' => 'Data de hoje por extenso',
    ];

    private const MESES = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
        'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

    private const PADRAO = '/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/';

    /**
     * @param array<string, ?string> $valores
     * @return array{texto: string, faltando: list<string>}
     */
    public static function preencher(string $modelo, array $valores): array
    {
        $faltando = [];

        $texto = preg_replace_callback(self::PADRAO, function (array $achado) use ($valores, &$faltando) {
            $chave = strtolower($achado[1]);
            $valor = trim((string) ($valores[$chave] ?? ''));

            if ($valor === '') {
                $faltando[$chave] = true;

                return '{{'.$chave.'}}';
            }

            return $valor;
        }, $modelo);

        return ['texto' => $texto, 'faltando' => array_keys($faltando)];
    }

    /** @return list<string> */
    public static function pendentes(string $texto): array
    {
        preg_match_all(self::PADRAO, $texto, $achados);

        return array_values(array_unique(array_map('strtolower', $achados[1])));
    }

    public static function dataPorExtenso(\DateTimeInterface $data): string
    {
        $dia = (int) $data->format('j');

        return ($dia === 1 ? '1º' : $dia).' de '.self::MESES[(int) $data->format('n')].' de '.$data->format('Y');
    }

    /** Junta as partes de um endereço, pulando o que estiver vazio. */
    public static function endereco(object $de): string
    {
        $rua = trim(implode(', ', array_filter([$de->logradouro, $de->numero, $de->complemento])));
        $cidade = trim(implode('/', array_filter([$de->cidade, $de->uf])));

        return implode(', ', array_filter([$rua, $de->bairro, $cidade, $de->cep ? 'CEP '.$de->cep : null]));
    }
}
