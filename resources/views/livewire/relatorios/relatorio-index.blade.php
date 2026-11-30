@php
    $dinheiro = fn ($v) => 'R$ '.number_format($v, 2, ',', '.');
    $abas = ['prazos' => 'Prazos', 'processos' => 'Processos'];
    if (auth()->user()->can('financeiro.gerir')) { $abas['financeiro'] = 'Financeiro'; }
@endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl">Relatórios</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">Números do escritório, com exportação para planilha.</p>
        </div>
        <button type="button" wire:click="exportar" class="rounded-lg border border-primary-500 px-4 py-2.5 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Baixar planilha (CSV)</button>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach ($abas as $valor => $rotulo)
            <button type="button" wire:click="$set('aba', '{{ $valor }}')" @if ($aba === $valor) aria-current="page" @endif
                    class="rounded-lg px-4 py-2 text-sm font-medium {{ $aba === $valor ? 'bg-primary-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-100' }} dark:text-gray-300">{{ $rotulo }}</button>
        @endforeach
    </div>

    <div class="flex flex-wrap gap-4">
        @if ($aba === 'processos')
            <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Sem andamento há pelo menos (dias)
                <input type="number" min="1" wire:model.live.debounce.500ms="parado" class="mt-1 block w-40 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
            </label>
        @else
            <label class="text-sm font-medium text-gray-700 dark:text-gray-200">Vencimento de
                <input type="date" wire:model.live="de" class="mt-1 block rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
            </label>
            <label class="text-sm font-medium text-gray-700 dark:text-gray-200">até
                <input type="date" wire:model.live="ate" class="mt-1 block rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
            </label>
        @endif
    </div>

    @if ($aba === 'prazos')
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($totais as $rotulo => $n)
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $rotulo }}</dt>
                    <dd class="text-2xl font-bold {{ in_array($rotulo, ['Atrasado', 'Cumprido com atraso']) && $n ? 'text-red-700' : 'text-gray-800' }}">{{ $n }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="relative overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <table class="min-w-full text-left text-sm">
                <caption class="px-4 py-3 text-left font-semibold text-gray-800 dark:text-gray-100">Por responsável</caption>
                <thead class="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    <tr><th class="px-4 py-2 font-medium">Responsável</th>@foreach ($situacoes as $s)<th class="px-4 py-2 font-medium">{{ $s }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($porResponsavel as $nome => $linha)
                        <tr><td class="px-4 py-2">{{ $nome }}</td>@foreach ($situacoes as $s)<td class="px-4 py-2">{{ $linha[$s] }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-4 text-gray-500 dark:text-gray-400">Nenhum prazo no período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($prazos->isNotEmpty())
            <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800">
                @foreach ($prazos->take(100) as $p)
                    <li class="flex flex-wrap justify-between gap-2 px-4 py-2 text-sm">
                        <span>{{ $p->data_prazo->format('d/m/Y') }}, {{ $p->titulo }} <span class="text-gray-500 dark:text-gray-400">{{ $p->processo?->numero_processo }}</span></span>
                        <span class="text-gray-600 dark:text-gray-300">{{ $situacaoDe[$p->id] }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($prazos->count() > 100) <p class="text-sm text-gray-500 dark:text-gray-400">Mostrando 100 de {{ $prazos->count() }}. A planilha traz todos.</p> @endif
        @endif
    @elseif ($aba === 'processos')
        <p class="text-sm text-gray-700 dark:text-gray-200">{{ $total }} processos cadastrados.</p>
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            @foreach (['Por situação' => $porStatus, 'Por área' => $porArea, 'Por advogado' => $porAdvogado] as $titulo => $grupo)
                <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $titulo }}</h2>
                    @forelse ($grupo as $nome => $n)
                        <div class="mb-2 text-sm">
                            <div class="flex justify-between"><span>{{ $nome }}</span><span class="font-semibold">{{ $n }}</span></div>
                            <div class="mt-1 h-1.5 rounded bg-gray-100 dark:bg-gray-700"><div class="h-1.5 rounded bg-primary-500" style="width: {{ round($n / max(1, $total) * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">Sem dados.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
        <section class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <h2 class="px-4 py-3 text-sm font-semibold text-gray-800 dark:text-gray-100">Processos ativos parados ({{ $parados->count() }})</h2>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($parados->take(100) as $p)
                    <li class="flex flex-wrap justify-between gap-2 px-4 py-2 text-sm">
                        <a href="{{ route('processos.show', $p['id']) }}" wire:navigate class="text-primary-700 hover:underline dark:text-primary-300">{{ $p['numero'] }}, {{ $p['cliente'] }}</a>
                        <span class="text-gray-600 dark:text-gray-300">{{ $p['dias'] }} dias {{ $p['ultimo'] ? 'desde '.$p['ultimo'] : 'sem nenhum andamento' }}</span>
                    </li>
                @empty
                    <li class="px-4 py-4 text-sm text-gray-500 dark:text-gray-400">Nenhum processo parado há tanto tempo.</li>
                @endforelse
            </ul>
        </section>
    @else
        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach (['receita_prevista' => 'Receita prevista', 'receita_recebida' => 'Receita recebida', 'despesa_prevista' => 'Despesa prevista', 'despesa_paga' => 'Despesa paga'] as $chave => $rotulo)
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $rotulo }}</dt>
                    <dd class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ $dinheiro($totais[$chave]) }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="relative overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <table class="min-w-full text-left text-sm">
                <caption class="px-4 py-3 text-left font-semibold text-gray-800 dark:text-gray-100">Por mês de vencimento</caption>
                <thead class="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    <tr><th class="px-4 py-2 font-medium">Mês</th><th class="px-4 py-2 font-medium">Receita prevista</th><th class="px-4 py-2 font-medium">Recebida</th><th class="px-4 py-2 font-medium">Despesa prevista</th><th class="px-4 py-2 font-medium">Paga</th><th class="px-4 py-2 font-medium">Saldo realizado</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($porMes as $mes => $m)
                        <tr>
                            <td class="px-4 py-2">{{ $mes }}</td>
                            <td class="px-4 py-2">{{ $dinheiro($m['receita_prevista']) }}</td>
                            <td class="px-4 py-2">{{ $dinheiro($m['receita_recebida']) }}</td>
                            <td class="px-4 py-2">{{ $dinheiro($m['despesa_prevista']) }}</td>
                            <td class="px-4 py-2">{{ $dinheiro($m['despesa_paga']) }}</td>
                            <td class="px-4 py-2 font-semibold">{{ $dinheiro($m['receita_recebida'] - $m['despesa_paga']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-4 text-gray-500 dark:text-gray-400">Nenhum lançamento no período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <section class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <h2 class="px-4 py-3 text-sm font-semibold text-gray-800 dark:text-gray-100">Quem está devendo (tudo o que já venceu)</h2>
            <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($atrasados as $nome => $a)
                    <li class="flex flex-wrap justify-between gap-2 px-4 py-2 text-sm">
                        <span>{{ $nome }} <span class="text-gray-500 dark:text-gray-400">{{ $a['parcelas'] }} em aberto, desde {{ $a['desde']?->format('d/m/Y') }}</span></span>
                        <span class="font-semibold text-red-700 dark:text-red-300">{{ $dinheiro($a['valor']) }}</span>
                    </li>
                @empty
                    <li class="px-4 py-4 text-sm text-gray-500 dark:text-gray-400">Ninguém em atraso.</li>
                @endforelse
            </ul>
        </section>
    @endif
</div>
