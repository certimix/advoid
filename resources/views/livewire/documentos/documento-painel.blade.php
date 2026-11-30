<div class="space-y-5">
    @if ($solto)
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl">Documentos</h1>
                <p class="text-sm text-gray-600 dark:text-gray-300">Arquivos do escritório, por processo e cliente.</p>
            </div>
            @can('documentos.enviar')
                <a href="{{ route('documentos.gerar') }}" wire:navigate class="rounded-lg border border-primary-500 px-4 py-2.5 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Gerar a partir de modelo</a>
            @endcan
        </div>
    @else
        @can('documentos.enviar')
            <a href="{{ route('documentos.gerar', array_filter(['processo' => $processoId, 'cliente' => $clienteId])) }}" wire:navigate class="inline-block text-sm font-bold text-primary-700 hover:underline dark:text-primary-300">Gerar a partir de modelo</a>
        @endcan
    @endif

    @if (session('documento_ok'))
        <div role="status" class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:bg-green-900/30">{{ session('documento_ok') }}</div>
    @endif

    @can('documentos.enviar')
        <form wire:submit="enviar" class="grid grid-cols-1 gap-4 rounded-xl border border-gray-200 bg-white p-5 md:grid-cols-2 dark:border-gray-700 dark:bg-gray-800">
            <div class="md:col-span-2">
                <label for="arquivo-{{ $this->getId() }}" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Arquivo (até 12 MB)</label>
                <input id="arquivo-{{ $this->getId() }}" type="file" wire:model="arquivo" class="w-full text-sm">
                <p wire:loading wire:target="arquivo" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Carregando o arquivo...</p>
                @error('arquivo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Nome (vazio usa o do arquivo)
                    <input type="text" wire:model="nome" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                </label>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Tipo
                    <input type="text" wire:model="tipo" placeholder="Procuração, contrato, prova..." class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                </label>
            </div>
            @if ($solto)
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Processo
                    <select wire:model="processo_id" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                        <option value="">Sem processo</option>
                        @foreach ($processos as $p)
                            <option value="{{ $p->id }}">{{ $p->numero_processo ?: 'Proc. #'.$p->id }} ({{ $p->cliente?->nome }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Cliente
                    <select wire:model="cliente_id" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                        <option value="">Sem cliente</option>
                        @foreach ($clientes as $c)
                            <option value="{{ $c->id }}">{{ $c->nome }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <div class="md:col-span-2">
                <button type="submit" wire:loading.attr="disabled" wire:target="arquivo,enviar"
                        class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-700">Guardar documento</button>
            </div>
        </form>
    @endcan

    <input type="search" wire:model.live.debounce.400ms="busca" aria-label="Buscar documento" placeholder="Buscar por nome ou tipo"
           class="w-full max-w-sm rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">

    <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800">
        @forelse ($documentos as $doc)
            <li wire:key="doc-{{ $doc->id }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <div class="break-words text-sm font-semibold text-gray-800 dark:text-gray-100">{{ $doc->nome }}</div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        {{ implode(', ', array_filter([
                            $doc->tipo,
                            $doc->tamanho ? number_format($doc->tamanho / 1024, 0, ',', '.').' KB' : null,
                            $solto ? $doc->cliente?->nome : null,
                            $solto && $doc->processo ? ($doc->processo->numero_processo ?: 'Proc. #'.$doc->processo_id) : null,
                            'enviado em '.$doc->created_at->format('d/m/Y'),
                            $doc->autor?->name,
                        ])) }}
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('documentos.baixar', $doc) }}" class="rounded-lg px-3 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Baixar</a>
                    @can('documentos.excluir')
                        <button type="button" wire:click="excluir({{ $doc->id }})" wire:confirm="Excluir este documento? O arquivo é apagado."
                                class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:text-red-300">Excluir</button>
                    @endcan
                </div>
            </li>
        @empty
            <li class="px-5 py-6 text-sm text-gray-500 dark:text-gray-400">{{ $busca !== '' ? 'Nada encontrado com essa busca.' : 'Nenhum documento guardado.' }}</li>
        @endforelse
    </ul>

    {{ $documentos->links() }}
</div>
