<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl">Calcular prazo</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">Prazos processuais em dias úteis: CPC, Juizados e Justiça do Trabalho. Não use para prazos penais.</p>
        </div>
        <a href="{{ route('prazos.calendario') }}" wire:navigate
           class="rounded-full border border-primary-500 px-5 py-2.5 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Calendário forense</a>
    </div>

    @if ($salvo)
        <div role="status" class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:bg-green-900/30">{{ $salvo }}</div>
    @endif

    <form wire:submit="calcular" class="grid grid-cols-1 gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-6 dark:bg-gray-800">
        <div class="md:col-span-3">
            <label for="processo" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Processo (opcional)</label>
            <select id="processo" wire:model.live="processo_id" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                <option value="">Sem processo</option>
                @foreach ($processos as $p)
                    <option value="{{ $p->id }}">{{ $p->numero_processo ?: 'Proc. #'.$p->id }}{{ $p->cliente ? ' - '.$p->cliente->nome : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label for="abrangencia" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Calendário do tribunal</label>
            <select id="abrangencia" wire:model.live="abrangencia" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                <option value="">Só as datas que valem para todos</option>
                @foreach ($abrangencias as $a)
                    <option value="{{ $a }}">{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-3">
            <label for="marco" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">A data é de</label>
            <select id="marco" wire:model.live="marco" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                @foreach ($marcos as $m)
                    <option value="{{ $m->value }}">{{ $m->rotulo() }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label for="data" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Data</label>
            <input id="data" type="date" wire:model.blur="data" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div>
            <label for="dias" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Dias úteis</label>
            <input id="dias" type="number" min="1" max="365" wire:model.blur="dias" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div class="md:col-span-6">
            @foreach (['marco', 'data', 'dias', 'abrangencia'] as $campo)
                @error($campo) <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
            @endforeach
            <button type="submit" class="rounded-lg bg-primary-600 px-6 py-3 text-sm font-bold text-white hover:bg-primary-700">
                <span wire:loading.remove wire:target="calcular">Calcular prazo</span>
                <span wire:loading wire:target="calcular">Calculando...</span>
            </button>
        </div>
    </form>

    @if ($resultado)
        @php
            $br = fn (?string $d) => $d ? date('d/m/Y', strtotime($d)) : null;
            $semana = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
            $curto = function (array $d) use ($resultado) {
                $motivo = (string) $d['motivo'];

                return match (true) {
                    $d['situacao'] === 'marco' => $resultado['marco'] === 'disponibilizacao' ? 'disponibilizado' : 'intimação',
                    $d['situacao'] === 'publicacao' => 'publicação',
                    $d['situacao'] === 'prorrogado' => 'prorroga',
                    $d['situacao'] === 'vencimento' => $d['numero'].', vence',
                    $d['situacao'] === 'contado' => (string) $d['numero'],
                    str_starts_with($motivo, 'recesso') => 'recesso',
                    in_array($motivo, ['sábado', 'domingo'], true) => 'fim de semana',
                    str_starts_with($motivo, 'prazos suspensos') => 'suspenso',
                    default => 'feriado',
                };
            };
        @endphp

        <section class="flex flex-wrap items-center justify-between gap-5 rounded-xl bg-white p-5 shadow-sm dark:bg-gray-800" aria-live="polite">
            <dl class="flex flex-wrap gap-8 text-sm">
                @if ($resultado['publicacao'])
                    <div><dt class="text-gray-500 dark:text-gray-400">Publicação</dt><dd class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ $br($resultado['publicacao']) }}</dd></div>
                @endif
                <div><dt class="text-gray-500 dark:text-gray-400">Primeiro dia contado</dt><dd class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ $br($resultado['inicio_contagem']) }}</dd></div>
                <div><dt class="text-gray-500 dark:text-gray-400">Quantidade</dt><dd class="text-lg font-bold text-gray-800 dark:text-gray-100">{{ $resultado['dias_uteis'] }} dias úteis</dd></div>
            </dl>
            <div class="text-right">
                <div class="text-sm font-semibold text-gray-700 dark:text-gray-200">Vence em</div>
                <div class="rounded-md bg-vence px-3 text-3xl font-extrabold text-gray-900 dark:text-white">{{ $br($resultado['vencimento']) }}</div>
            </div>
        </section>

        <section class="rounded-xl bg-white p-5 shadow-sm dark:bg-gray-800">
            <h2 class="text-xl font-medium text-gray-800 dark:text-gray-100">Régua de dias</h2>
            <p class="mb-3 text-sm text-gray-600 dark:text-gray-300">Número azul é dia contado. Casa hachurada não conta, e o motivo aparece nela.</p>
            <ol class="grid grid-cols-[repeat(auto-fill,minmax(6rem,1fr))] gap-1.5">
                @foreach ($resultado['memoria'] as $d)
                    <li wire:key="dia-{{ $d['data'] }}" title="{{ $d['motivo'] }}"
                        @class([
                            'min-h-20 rounded-md border border-primary-200 px-2 py-1.5',
                            'dia-fora' => in_array($d['situacao'], ['nao_conta', 'prorrogado'], true),
                            'bg-vence' => $d['situacao'] === 'vencimento',
                            'bg-primary-50' => in_array($d['situacao'], ['marco', 'publicacao'], true),
                        ])>
                        <div class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ date('d/m', strtotime($d['data'])) }}</div>
                        <div class="text-xs text-gray-600 dark:text-gray-300">{{ $semana[date('w', strtotime($d['data']))] }}</div>
                        <div @class([
                            'text-lg font-extrabold text-primary-600' => $d['situacao'] === 'contado',
                            'text-base font-extrabold text-gray-900' => $d['situacao'] === 'vencimento',
                            'text-xs text-gray-700' => ! in_array($d['situacao'], ['contado', 'vencimento'], true),
                        ])>{{ $curto($d) }}</div>
                    </li>
                @endforeach
            </ol>

            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-semibold text-primary-700 dark:text-primary-300">Motivo de cada dia que não contou</summary>
                <ul class="mt-2 space-y-1 text-gray-700 dark:text-gray-200">
                    @foreach ($resultado['memoria'] as $d)
                        @if (in_array($d['situacao'], ['nao_conta', 'prorrogado'], true))
                            <li>{{ $br($d['data']) }}: {{ $d['motivo'] }}</li>
                        @endif
                    @endforeach
                </ul>
            </details>
        </section>

        <section class="rounded-xl bg-amber-50 p-5 text-sm text-amber-900 dark:bg-amber-900/30">
            <h2 class="mb-2 font-bold">Confira antes de confirmar</h2>
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($resultado['avisos'] as $aviso)
                    <li>{{ $aviso }}</li>
                @endforeach
            </ul>
            <p class="mt-2">Versão das regras: {{ $resultado['versao_regras'] }}.</p>
        </section>

        @can('prazos.confirmar')
        <form wire:submit="confirmar" class="grid grid-cols-1 gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-4 dark:bg-gray-800">
            <div class="md:col-span-4">
                <label for="titulo" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Título do prazo</label>
                <input id="titulo" type="text" wire:model="titulo" placeholder="Ex.: Contestação" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
            </div>
            <div class="md:col-span-2">
                <label for="responsavel" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Responsável</label>
                <select id="responsavel" wire:model="responsavel_id" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                    <option value="">Sem responsável</option>
                    @foreach ($responsaveis as $r)
                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="interna" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Meta interna (opcional)</label>
                <input id="interna" type="date" wire:model="data_interna" max="{{ $resultado['vencimento'] }}" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
            </div>
            <div>
                <label for="prioridade" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Prioridade</label>
                <select id="prioridade" wire:model="prioridade" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                    <option value="alta">Alta</option>
                    <option value="media">Média</option>
                    <option value="baixa">Baixa</option>
                </select>
            </div>
            <div class="md:col-span-4">
                @foreach (['titulo', 'responsavel_id', 'processo_id', 'data_interna', 'prioridade'] as $campo)
                    @error($campo) <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @endforeach
                <button type="submit" class="rounded-md bg-lima px-6 py-3 text-sm font-bold text-[#1f2d3a] hover:brightness-95">
                    <span wire:loading.remove wire:target="confirmar">Confirmar prazo</span>
                    <span wire:loading wire:target="confirmar">Salvando...</span>
                </button>
            </div>
        </form>
        @endcan
    @endif
</div>
