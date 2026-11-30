<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-3xl">Calendário forense</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">Fins de semana, feriados nacionais e o recesso já são considerados. Cadastre aqui o resto, com a fonte.</p>
        </div>
        <a href="{{ route('prazos.calculadora') }}" wire:navigate
           class="rounded-full border border-primary-500 px-5 py-2.5 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Calcular prazo</a>
    </div>

    @if (session('ok'))
        <div role="status" class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:bg-green-900/30">{{ session('ok') }}</div>
    @endif

    @can('calendario.gerir')
    <form wire:submit="adicionar" class="grid grid-cols-1 gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-4 dark:bg-gray-800">
        <div class="md:col-span-2">
            <label for="tipo" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tipo</label>
            <select id="tipo" wire:model="tipo" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                @foreach ($tipos as $t)
                    <option value="{{ $t->value }}">{{ $t->rotulo() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="inicio" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">De</label>
            <input id="inicio" type="date" wire:model="inicio" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div>
            <label for="fim" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Até (opcional)</label>
            <input id="fim" type="date" wire:model="fim" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div class="md:col-span-2">
            <label for="nome" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Nome</label>
            <input id="nome" type="text" wire:model="nome" placeholder="Ex.: Padroeira da comarca" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div>
            <label for="fonte" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Fonte</label>
            <input id="fonte" type="text" wire:model="fonte" placeholder="Lei, portaria ou ato" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div>
            <label for="abrangencia" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tribunal (vazio = todos)</label>
            <input id="abrangencia" type="text" wire:model="abrangencia" placeholder="Ex.: TJBA" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div class="md:col-span-4">
            @foreach (['tipo', 'inicio', 'fim', 'nome', 'fonte', 'abrangencia'] as $campo)
                @error($campo) <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
            @endforeach
            <button type="submit" class="rounded-lg bg-primary-600 px-6 py-3 text-sm font-bold text-white hover:bg-primary-700">Cadastrar data</button>
        </div>
    </form>
    @endcan

    <div class="relative overflow-x-auto rounded-xl bg-white shadow-sm dark:bg-gray-800">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                <tr>
                    <th class="px-5 py-3 font-medium">Período</th>
                    <th class="px-5 py-3 font-medium">Tipo</th>
                    <th class="px-5 py-3 font-medium">Nome e fonte</th>
                    <th class="px-5 py-3 font-medium">Tribunal</th>
                    <th class="px-5 py-3"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse ($datas as $item)
                    <tr wire:key="data-{{ $item->id }}">
                        <td class="whitespace-nowrap px-5 py-3 font-semibold text-gray-800 dark:text-gray-100">
                            {{ $item->inicio->format('d/m/Y') }}@if (! $item->fim->equalTo($item->inicio)) a {{ $item->fim->format('d/m/Y') }}@endif
                        </td>
                        <td class="px-5 py-3">{{ $item->tipo->rotulo() }}</td>
                        <td class="px-5 py-3"><div class="text-gray-800 dark:text-gray-100">{{ $item->nome }}</div><div class="text-xs text-gray-500 dark:text-gray-400">{{ $item->fonte }}</div></td>
                        <td class="px-5 py-3">{{ $item->abrangencia ?: 'Todos' }}</td>
                        <td class="px-5 py-3 text-right">
                            @can('calendario.gerir')
                            <button wire:click="remover({{ $item->id }})" wire:confirm="Remover esta data? Os próximos cálculos deixam de considerá-la."
                                    class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:text-red-300">Remover</button>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-gray-500 dark:text-gray-400">Nenhuma data cadastrada. Comece pelos feriados e portarias do tribunal onde você mais atua.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
