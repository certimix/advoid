<div class="space-y-5">
    <div>
        <h1 class="text-3xl">Histórico</h1>
        <p class="text-sm text-gray-600 dark:text-gray-300">Quem criou, alterou ou excluiu cada registro.</p>
    </div>

    <div class="flex flex-wrap gap-3">
        <select wire:model.live="quem" aria-label="Usuário" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
            <option value="">Todos os usuários</option>
            @foreach ($usuarios as $u) <option value="{{ $u->id }}">{{ $u->name }}</option> @endforeach
        </select>
        <select wire:model.live="tipo" aria-label="Tipo de registro" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
            <option value="">Todos os registros</option>
            @foreach ($tipos as $valor => $rotulo) <option value="{{ $valor }}">{{ $rotulo }}</option> @endforeach
        </select>
        <input type="search" wire:model.live.debounce.400ms="busca" aria-label="Buscar por nome" placeholder="Buscar por nome ou título" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
    </div>

    <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800">
        @forelse ($registros as $r)
            <li wire:key="aud-{{ $r->id }}" class="px-5 py-3 text-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <span class="min-w-0 break-words">
                        <strong>{{ $r->usuario?->name ?? 'Sistema' }}</strong> {{ $r->acao }}
                        {{ mb_strtolower($tipos[$r->modelo] ?? $r->modelo) }} {{ $r->rotulo ? '"'.$r->rotulo.'"' : '#'.$r->registro_id }}
                    </span>
                    <time class="text-xs text-gray-500 dark:text-gray-400">{{ $r->created_at->format('d/m/Y H:i') }}</time>
                </div>
                @if ($r->alteracoes)
                    <details class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                        <summary class="cursor-pointer">{{ count($r->alteracoes) }} {{ count($r->alteracoes) === 1 ? 'campo alterado' : 'campos alterados' }}</summary>
                        <ul class="mt-1 space-y-1">
                            @foreach ($r->alteracoes as $campo => $par)
                                <li class="break-words"><span class="font-mono">{{ $campo }}</span>: {{ $par === null ? 'alterado' : (($par[0] ?? 'vazio').' para '.($par[1] ?? 'vazio')) }}</li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </li>
        @empty
            <li class="px-5 py-6 text-sm text-gray-500 dark:text-gray-400">Nenhum registro.</li>
        @endforelse
    </ul>

    {{ $registros->links() }}
</div>
