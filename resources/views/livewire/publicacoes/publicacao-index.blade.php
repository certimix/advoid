<div class="space-y-6">
    @if (session('ok'))
        <div class="rounded-lg bg-green-50 px-4 py-2 text-sm text-green-700 dark:bg-green-900/30 dark:text-green-300">{{ session('ok') }}</div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Publicações</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Intimações e publicações dos diários, por processo.</p>
        </div>
        <div class="flex gap-2">
            @if ($naoLidas > 0)
                @can('publicacoes.tratar')
                <button wire:click="marcarTodasLidas" class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">Marcar todas lidas ({{ $naoLidas }})</button>
                @endcan
            @endif
            @can('publicacoes.tratar')
            <button type="button" wire:click="buscarNoDjen" wire:loading.attr="disabled" wire:target="buscarNoDjen" class="rounded-lg border border-primary-500 px-4 py-2 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">
                <span wire:loading.remove wire:target="buscarNoDjen">Buscar no DJEN</span>
                <span wire:loading wire:target="buscarNoDjen">Buscando...</span>
            </button>
            <a href="{{ route('publicacoes.create') }}" wire:navigate class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">+ Nova publicação</a>
            @endcan
        </div>
    </div>

    @error('djen') <div role="alert" class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-300">{{ $message }}</div> @enderror
    @foreach ($avisos as $aviso)
        <div class="rounded-lg bg-yellow-50 px-4 py-2 text-sm text-yellow-900 dark:bg-yellow-900/30">{{ $aviso }}</div>
    @endforeach

    <div class="flex flex-wrap items-center gap-3">
        @foreach (['nao_lidas' => 'Não lidas', 'lidas' => 'Lidas', 'todas' => 'Todas'] as $v => $r)
            <button wire:click="$set('filtro', '{{ $v }}')"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition {{ $filtro === $v ? 'bg-primary-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300' }} dark:text-gray-300">
                {{ $r }}
            </button>
        @endforeach
        <input type="text" wire:model.live.debounce.400ms="busca" placeholder="Buscar no conteúdo, CNJ, diário..."
               class="w-64 rounded-lg border-gray-300 bg-gray-50 text-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
    </div>

    <div class="space-y-3">
        @forelse ($publicacoes as $pub)
            <div wire:key="pub-{{ $pub->id }}"
                 class="rounded-xl border bg-white p-4 dark:bg-gray-800 {{ $pub->lida ? 'border-gray-200 dark:border-gray-700' : 'border-primary-300 dark:border-primary-700' }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            @unless ($pub->lida) <span class="h-2 w-2 rounded-full bg-primary-500"></span> @endunless
                            <span>{{ $pub->data_disponibilizacao ? 'Disponibilizada em '.$pub->data_disponibilizacao->format('d/m/Y') : $pub->data_publicacao?->format('d/m/Y') }}</span>
                            @if ($pub->diario) · <span>{{ $pub->diario }}</span> @endif
                            @if ($pub->processo) · <a href="{{ route('processos.show', $pub->processo) }}" wire:navigate class="text-primary-600 hover:underline dark:text-primary-400">Proc. {{ $pub->processo->numero_processo ?: '#'.$pub->processo->id }}</a>
                            @elseif ($pub->numero_processo) · <span>{{ $pub->numero_processo }}</span> @endif
                        </div>
                        @if (mb_strlen($pub->conteudo) > 400)
                            <details class="mt-2 text-sm text-gray-800 dark:text-gray-100">
                                <summary class="cursor-pointer whitespace-pre-line">{{ \Illuminate\Support\Str::limit($pub->conteudo, 400) }} <span class="font-medium text-primary-700 dark:text-primary-300">ver tudo</span></summary>
                                <p class="mt-2 whitespace-pre-line break-words">{{ $pub->conteudo }}</p>
                            </details>
                        @else
                            <p class="mt-2 whitespace-pre-line break-words text-sm text-gray-800 dark:text-gray-100">{{ $pub->conteudo }}</p>
                        @endif
                        <div class="mt-2 flex flex-wrap gap-4 text-sm">
                            @can('prazos.confirmar')
                                <a href="{{ route('prazos.calculadora', array_filter(['processo' => $pub->processo_id, 'data' => ($pub->data_disponibilizacao ?? $pub->data_publicacao)?->format('Y-m-d')])) }}" wire:navigate class="font-medium text-primary-700 hover:underline dark:text-primary-300">Calcular prazo</a>
                            @endcan
                            @if ($pub->link)
                                <a href="{{ $pub->link }}" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-700 hover:underline dark:text-primary-300">Abrir no tribunal</a>
                            @endif
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-2">
                        @can('publicacoes.tratar')
                        <button wire:click="toggleLida({{ $pub->id }})" class="rounded-lg border px-2.5 py-1 text-xs font-medium {{ $pub->lida ? 'border-gray-300 text-gray-500 dark:border-gray-600' : 'border-primary-500 text-primary-600' }} dark:text-gray-400">
                            {{ $pub->lida ? 'Marcar não lida' : 'Marcar lida' }}
                        </button>
                        @endcan
                        @can('publicacoes.tratar')
                        <a href="{{ route('publicacoes.edit', $pub) }}" wire:navigate class="text-xs text-gray-400 hover:text-primary-600">Editar</a>
                        @endcan
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 p-12 text-center text-sm text-gray-500 dark:border-gray-600 dark:text-gray-400">
                Nenhuma publicação {{ $filtro === 'nao_lidas' ? 'não lida' : '' }}.
            </div>
        @endforelse
    </div>

    <div>{{ $publicacoes->links() }}</div>
</div>
