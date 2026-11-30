<?php

namespace App\Http\Controllers;

use App\Models\LancamentoFinanceiro;
use App\Support\Extenso;
use App\Support\Marcadores;
use Illuminate\Http\Request;

class Recibo
{
    public function __invoke(Request $request, LancamentoFinanceiro $lancamento)
    {
        abort_unless($lancamento->escritorio_id === $request->user()->escritorio_id, 403);

        $recebido = (float) $lancamento->valor_pago > 0
            ? (string) $lancamento->valor_pago
            : ($lancamento->status === 'pago' ? (string) $lancamento->valor : '0');

        abort_unless(
            $lancamento->tipo === 'receita' && in_array($lancamento->status, ['pago', 'pago_parcial'], true) && (float) $recebido > 0,
            404,
            'Recibo só para receita já recebida.'
        );

        $lancamento->load(['cliente', 'processo', 'escritorio']);

        return view('financeiro.recibo', [
            'lancamento' => $lancamento,
            'valor'      => number_format((float) $recebido, 2, ',', '.'),
            'extenso'    => Extenso::reais($recebido),
            'data'       => Marcadores::dataPorExtenso($lancamento->pago_em ?? today()),
        ]);
    }
}
