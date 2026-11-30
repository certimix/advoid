<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo {{ $lancamento->id }}</title>
    <style>
        body { margin: 0; padding: 24px; font-family: Arial, Helvetica, sans-serif; color: #111; background: #eef5fb; }
        main { max-width: 700px; margin: 0 auto; background: #fff; padding: 48px; border-radius: 12px; line-height: 1.7; }
        header { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 12px; align-items: baseline; }
        h1 { margin: 0; font-size: 28px; }
        .valor { font-size: 22px; font-weight: bold; }
        .assinatura { margin: 72px auto 0; max-width: 380px; border-top: 1px solid #111; text-align: center; padding-top: 8px; }
        .acoes { text-align: center; margin-top: 20px; }
        button { background: #0b66bd; color: #fff; border: 0; border-radius: 999px; padding: 12px 28px; font-weight: bold; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } main { padding: 0; } .acoes { display: none; } }
    </style>
</head>
<body>
    <main>
        <header>
            <h1>Recibo nº {{ $lancamento->id }}</h1>
            <span class="valor">R$ {{ $valor }}</span>
        </header>

        <p>
            Recebemos de <strong>{{ $lancamento->cliente?->nome ?? '______________________________' }}</strong>@if ($lancamento->cliente?->cpf_cnpj), CPF/CNPJ {{ $lancamento->cliente->cpf_cnpj }},@endif
            a importância de <strong>R$ {{ $valor }}</strong> ({{ $extenso }}), referente a {{ $lancamento->descricao }}@if ($lancamento->processo?->numero_processo), processo {{ $lancamento->processo->numero_processo }}@endif.
        </p>
        @if ($lancamento->status === 'pago_parcial')
            <p>Pagamento parcial de um total de R$ {{ number_format((float) $lancamento->valor, 2, ',', '.') }}.</p>
        @elseif ($lancamento->forma_pagamento)
            <p>Forma de pagamento: {{ $lancamento->forma_pagamento }}.</p>
        @endif
        <p>Para clareza, firmamos o presente.</p>

        <p>{{ $lancamento->escritorio->cidade ? $lancamento->escritorio->cidade.', ' : '' }}{{ $data }}.</p>

        <div class="assinatura">
            <strong>{{ $lancamento->escritorio->nome }}</strong>
            @if ($lancamento->escritorio->cnpj)<br>CNPJ {{ $lancamento->escritorio->cnpj }}@endif
        </div>
    </main>
    <div class="acoes"><button type="button" onclick="window.print()">Imprimir ou salvar em PDF</button></div>
</body>
</html>
