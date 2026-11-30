<div class="space-y-5">
    <div>
        <h1 class="text-3xl">Gerar documento</h1>
        <p class="text-sm text-gray-600 dark:text-gray-300">Contrato, procuração ou peça, preenchido a partir de um modelo seu.</p>
    </div>

    @if (session('ok'))
        <div role="status" class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:bg-green-900/30">{{ session('ok') }}</div>
    @endif

    <form wire:submit="preencher" class="grid grid-cols-1 gap-4 rounded-xl border border-gray-200 bg-white p-5 md:grid-cols-3 dark:border-gray-700 dark:bg-gray-800">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Modelo
            <select wire:model="modelo_id" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                <option value="">Escolha</option>
                @foreach ($modelos as $m)
                    <option value="{{ $m->id }}">{{ $m->titulo }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Processo
            <select wire:model.live="processo_id" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                <option value="">Sem processo</option>
                @foreach ($processos as $p)
                    <option value="{{ $p->id }}">{{ $p->numero_processo ?: 'Proc. #'.$p->id }} ({{ $p->cliente?->nome }})</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Cliente
            <select wire:model="cliente_id" @disabled($processo_id) class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal disabled:bg-gray-100 dark:border-gray-600 dark:bg-gray-800">
                <option value="">Sem cliente</option>
                @foreach ($clientes as $c)
                    <option value="{{ $c->id }}">{{ $c->nome }}</option>
                @endforeach
            </select>
        </label>
        <div class="md:col-span-3">
            @error('modelo_id') <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
            <button type="submit" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-700">Preencher modelo</button>
            @if ($modelos->isEmpty())
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Você ainda não tem modelos. Crie o primeiro em DNA Jurídico.</p>
            @endif
        </div>
    </form>

    @if ($texto !== '')
        <section class="space-y-4 rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            @if ($pendentes)
                <div class="rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-900 dark:bg-yellow-900/30">
                    Falta preencher: {{ collect($pendentes)->map(fn ($p) => $disponiveis[$p] ?? 'marcador "'.$p.'" (não existe)')->implode(', ') }}.
                    Complete o cadastro e preencha de novo, ou escreva direto no texto.
                </div>
            @endif
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nome do arquivo
                <input type="text" wire:model="nome" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
            </label>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Revise o texto
                <textarea wire:model="texto" rows="20" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal leading-relaxed dark:border-gray-600 dark:bg-gray-800"></textarea>
            </label>
            @error('nome') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @error('texto') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <div class="flex flex-wrap gap-3">
                <button type="button" wire:click="baixar" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-700">Baixar em Word</button>
                <button type="button" wire:click="guardar" class="rounded-lg border border-primary-500 px-5 py-2.5 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Guardar nos documentos</button>
            </div>
        </section>
    @endif

    <details class="rounded-xl border border-gray-200 bg-white p-5 text-sm dark:border-gray-700 dark:bg-gray-800">
        <summary class="cursor-pointer font-medium text-gray-700 dark:text-gray-200">Marcadores que você pode usar nos modelos</summary>
        <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-1 sm:grid-cols-2">
            @foreach ($disponiveis as $chave => $descricao)
                <div class="flex flex-wrap gap-x-2">
                    <dt class="font-mono text-xs text-primary-700 dark:text-primary-300">{{ '{'.'{'.$chave.'}'.'}' }}</dt>
                    <dd class="text-gray-600 dark:text-gray-300">{{ $descricao }}</dd>
                </div>
            @endforeach
        </dl>
    </details>
</div>
