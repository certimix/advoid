<div class="space-y-5">
    <h1 class="text-3xl">Busca</h1>

    <input type="search" wire:model.live.debounce.400ms="q" aria-label="Buscar em todo o sistema" placeholder="Nome, número do processo, CPF, documento..." autofocus
           class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm">

    @if (mb_strlen(trim($q)) < 2)
        <p class="text-sm text-gray-500">Digite pelo menos 2 caracteres.</p>
    @elseif (! $grupos)
        <p class="text-sm text-gray-500">Nada encontrado para "{{ $q }}".</p>
    @endif

    @foreach ($grupos as $titulo => $itens)
        <section class="rounded-xl border border-gray-200 bg-white">
            <h2 class="px-5 py-3 text-sm font-semibold text-gray-800">{{ $titulo }}</h2>
            <ul class="divide-y divide-gray-100">
                @foreach ($itens as [$url, $nome, $detalhe])
                    <li>
                        <a href="{{ $url }}" class="flex flex-wrap justify-between gap-2 px-5 py-3 text-sm hover:bg-primary-50">
                            <span class="break-words font-medium text-primary-700">{{ $nome }}</span>
                            <span class="text-gray-500">{{ $detalhe }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
