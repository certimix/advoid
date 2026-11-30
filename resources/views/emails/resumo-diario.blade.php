<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#eef5fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;padding:24px;">
        <p style="margin:0 0 16px;">Olá, {{ $usuario->name }}. Isto é o que pede sua atenção em {{ today()->format('d/m/Y') }}.</p>

        @if ($prazos->isNotEmpty())
            <h2 style="font-size:18px;color:#0b66bd;margin:20px 0 8px;">Prazos</h2>
            @foreach ($prazos as $p)
                <p style="margin:0 0 10px;">
                    <strong>{{ $p->titulo }}</strong>@if ($p->data_prazo->lt(today())) <span style="color:#b91c1c;">(atrasado)</span>@endif<br>
                    Vence em {{ $p->data_prazo->format('d/m/Y') }}@if ($p->data_fatal && ! $p->data_fatal->isSameDay($p->data_prazo)), fatal em {{ $p->data_fatal->format('d/m/Y') }}@endif
                    @if ($p->processo)<br>{{ $p->processo->numero_processo ?: 'Proc. #'.$p->processo->id }}, {{ $p->processo->cliente?->nome }}@endif
                    @if (! $p->responsavel_id || $p->responsavel_id !== $usuario->id)<br><span style="color:#b91c1c;">Sem responsável ativo.</span>@endif
                </p>
            @endforeach
        @endif

        @if ($tarefas->isNotEmpty())
            <h2 style="font-size:18px;color:#0b66bd;margin:20px 0 8px;">Tarefas</h2>
            @foreach ($tarefas as $t)
                <p style="margin:0 0 10px;">
                    <strong>{{ $t->titulo }}</strong><br>
                    {{ $t->data_limite->lt(today()) ? 'Atrasada, era para' : 'Até' }} {{ $t->data_limite->format('d/m/Y') }}
                    @if ($t->processo)<br>{{ $t->processo->numero_processo ?: 'Proc. #'.$t->processo->id }}, {{ $t->processo->cliente?->nome }}@endif
                </p>
            @endforeach
        @endif

        @if ($compromissos->isNotEmpty())
            <h2 style="font-size:18px;color:#0b66bd;margin:20px 0 8px;">Agenda de hoje e amanhã</h2>
            @foreach ($compromissos as $c)
                <p style="margin:0 0 10px;">
                    <strong>{{ $c->titulo }}</strong><br>
                    {{ $c->inicio->format('d/m/Y H:i') }}@if ($c->local), {{ $c->local }}@endif
                    @if ($c->processo)<br>{{ $c->processo->numero_processo ?: 'Proc. #'.$c->processo->id }}, {{ $c->processo->cliente?->nome }}@endif
                </p>
            @endforeach
        @endif

        <p style="margin:24px 0 0;"><a href="{{ route('dashboard') }}" style="color:#0b66bd;">Abrir o Advoid</a></p>
        <p style="margin:16px 0 0;font-size:12px;color:#6b7280;">Este e-mail é um apoio. Confira os prazos no processo.</p>
    </div>
</body>
</html>
