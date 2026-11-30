<div class="space-y-5">
    @unless ($processoId)
        <div>
            <h1 class="text-3xl">Tarefas</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">O que precisa ser feito, por quem e até quando.</p>
        </div>
    @endunless

    @can('tarefas.editar')
        <form wire:submit="salvar" class="grid grid-cols-1 gap-3 rounded-xl border border-gray-200 bg-white p-5 md:grid-cols-6 dark:border-gray-700 dark:bg-gray-800">
            <label class="block text-sm font-medium text-gray-700 md:col-span-6 dark:text-gray-200">{{ $editando ? 'Editar tarefa' : 'Nova tarefa' }}
                <input type="text" wire:model="titulo" placeholder="Ex.: pedir documentos ao cliente" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
            </label>
            <label class="block text-sm font-medium text-gray-700 md:col-span-2 dark:text-gray-200">Responsável
                <select wire:model="responsavel_id" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                    @foreach ($usuarios as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-gray-700 md:col-span-2 dark:text-gray-200">Fazer até
                <input type="date" wire:model="data_limite" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
            </label>
            <label class="block text-sm font-medium text-gray-700 md:col-span-2 dark:text-gray-200">Prioridade
                <select wire:model="prioridade" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                    <option value="baixa">Baixa</option>
                    <option value="media">Média</option>
                    <option value="alta">Alta</option>
                </select>
            </label>
            @unless ($processoId)
                <label class="block text-sm font-medium text-gray-700 md:col-span-6 dark:text-gray-200">Processo
                    <select wire:model="processo_id" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800">
                        <option value="">Sem processo</option>
                        @foreach ($processos as $p)
                            <option value="{{ $p->id }}">{{ $p->numero_processo ?: 'Proc. #'.$p->id }} ({{ $p->cliente?->nome }})</option>
                        @endforeach
                    </select>
                </label>
            @endunless
            <label class="block text-sm font-medium text-gray-700 md:col-span-6 dark:text-gray-200">Detalhes
                <textarea wire:model="descricao" rows="2" class="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-normal dark:border-gray-600 dark:bg-gray-800"></textarea>
            </label>
            <div class="md:col-span-6">
                @foreach (['titulo', 'responsavel_id', 'data_limite', 'prioridade', 'processo_id', 'descricao'] as $campo)
                    @error($campo) <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @endforeach
                <button type="submit" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-700">{{ $editando ? 'Salvar tarefa' : 'Criar tarefa' }}</button>
                @if ($editando)
                    <button type="button" wire:click="limpar" class="ml-2 rounded-lg px-4 py-2.5 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Cancelar</button>
                @endif
            </div>
        </form>
    @endcan

    <div class="flex flex-wrap gap-3">
        <select wire:model.live="de" aria-label="De quem" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
            <option value="minhas">Minhas tarefas</option>
            <option value="todas">De todo o escritório</option>
        </select>
        <select wire:model.live="situacao" aria-label="Situação" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
            <option value="abertas">Abertas</option>
            <option value="concluidas">Concluídas</option>
        </select>
    </div>

    <ul class="divide-y divide-gray-100 rounded-xl border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800">
        @forelse ($tarefas as $t)
            <li wire:key="tarefa-{{ $t->id }}" class="flex flex-wrap items-start justify-between gap-3 px-5 py-3">
                <div class="min-w-0">
                    <div class="break-words text-sm font-semibold {{ $t->concluida_em ? 'text-gray-500 line-through' : 'text-gray-800' }}">{{ $t->titulo }}</div>
                    <div class="text-xs {{ $t->atrasada() ? 'font-semibold text-red-700' : 'text-gray-500' }}">
                        {{ implode(', ', array_filter([
                            $t->data_limite ? ($t->atrasada() ? 'atrasada, era para ' : 'até ').$t->data_limite->format('d/m/Y') : 'sem data',
                            'prioridade '.(['baixa' => 'baixa', 'media' => 'média', 'alta' => 'alta'][$t->prioridade] ?? $t->prioridade),
                            $t->responsavel?->name,
                            ! $processoId && $t->processo ? ($t->processo->numero_processo ?: 'Proc. #'.$t->processo_id).' ('.$t->processo->cliente?->nome.')' : null,
                        ])) }}
                    </div>
                    @if ($t->descricao)
                        <p class="mt-1 whitespace-pre-line break-words text-sm text-gray-600 dark:text-gray-300">{{ $t->descricao }}</p>
                    @endif
                </div>
                @can('tarefas.editar')
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="alternar({{ $t->id }})" class="rounded-lg px-3 py-2 text-sm font-medium text-green-700 hover:bg-green-50 dark:text-green-300">{{ $t->concluida_em ? 'Reabrir' : 'Concluir' }}</button>
                        <button type="button" wire:click="editar({{ $t->id }})" class="rounded-lg px-3 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Editar</button>
                        @if ($t->created_by === auth()->id() || auth()->user()->can('tarefas.excluir'))
                            <button type="button" wire:click="excluir({{ $t->id }})" wire:confirm="Excluir esta tarefa?" class="rounded-lg px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:text-red-300">Excluir</button>
                        @endif
                    </div>
                @endcan
            </li>
        @empty
            <li class="px-5 py-6 text-sm text-gray-500 dark:text-gray-400">{{ $situacao === 'abertas' ? 'Nenhuma tarefa aberta.' : 'Nenhuma tarefa concluída.' }}</li>
        @endforelse
    </ul>

    {{ $tarefas->links() }}
</div>
