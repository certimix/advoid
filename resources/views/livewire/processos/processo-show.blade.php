<div class="space-y-6">
    @if (session('ok'))
        <div class="rounded-lg bg-green-50 px-4 py-2 text-sm text-green-700 dark:bg-green-900/30 dark:text-green-300">{{ session('ok') }}</div>
    @endif

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <a href="{{ route('processos.index') }}" wire:navigate class="text-sm text-gray-500 hover:text-primary-600 dark:text-gray-400">← Processos</a>
            <h1 class="mt-1 break-normal text-xl font-semibold text-gray-900 sm:text-2xl dark:text-white">
                {{ $processo->numero_processo ?: 'Processo #'.$processo->id }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $processo->cliente?->nome }} · {{ ucfirst($processo->area) }} · {{ $processo->tribunal }}
            </p>
        </div>
        @can('processos.editar')
        <a href="{{ route('processos.edit', $processo) }}" wire:navigate class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
            Editar
        </a>
        @endcan
    </div>

    <div class="overflow-x-auto border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex w-max min-w-full gap-6">
            @php
                $abas = ['dados' => 'Dados', 'partes' => 'Partes', 'andamentos' => 'Andamentos', 'prazos' => 'Prazos', 'tarefas' => 'Tarefas', 'documentos' => 'Documentos'];
                if (auth()->user()->can('financeiro.gerir')) { $abas['financeiro'] = 'Financeiro'; }
            @endphp
            @foreach ($abas as $valor => $rotulo)
                <button wire:click="$set('aba', '{{ $valor }}')"
                        class="whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium transition
                               {{ $aba === $valor ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }} dark:text-gray-400 dark:hover:text-gray-200">
                    {{ $rotulo }}
                    @if ($valor === 'partes') <span class="ml-1 text-xs text-gray-400">{{ $processo->partes->count() }}</span> @endif
                    @if ($valor === 'prazos') <span class="ml-1 text-xs text-gray-400">{{ $processo->prazos->where('status','pendente')->count() }}</span> @endif
                </button>
            @endforeach
        </nav>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">

        @if ($aba === 'dados')
            <dl class="grid grid-cols-1 gap-x-8 gap-y-4 md:grid-cols-2">
                @foreach ([
                    'Número (CNJ)'   => $processo->numero_processo,
                    'Pasta'          => $processo->numero_pasta,
                    'Tipo de ação'   => $processo->tipo_acao,
                    'Área'           => ucfirst($processo->area),
                    'Tribunal'       => $processo->tribunal,
                    'Comarca'        => $processo->comarca,
                    'Vara'           => $processo->vara,
                    'Instância'      => $processo->instancia,
                    'Valor da causa' => $processo->valor_causa ? 'R$ '.number_format($processo->valor_causa, 2, ',', '.') : null,
                    'Distribuição'   => $processo->data_distribuicao?->format('d/m/Y'),
                    'Responsável'    => $processo->advogado?->name,
                    'Status'         => ucfirst($processo->status),
                ] as $rotulo => $valor)
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-gray-400">{{ $rotulo }}</dt>
                        <dd class="text-sm text-gray-900 dark:text-white">{{ $valor ?: '—' }}</dd>
                    </div>
                @endforeach
            </dl>
            @if ($processo->observacoes)
                <div class="mt-6">
                    <dt class="text-xs uppercase tracking-wide text-gray-400">Observações</dt>
                    <dd class="mt-1 whitespace-pre-line text-sm text-gray-700 dark:text-gray-300 dark:text-gray-200">{{ $processo->observacoes }}</dd>
                </div>
            @endif
        @endif

        @if ($aba === 'partes')
            <div class="space-y-4">
                @forelse ($processo->partes as $parte)
                    <div wire:key="parte-{{ $parte->id }}" class="flex items-center justify-between rounded-lg border border-gray-100 p-3 dark:border-gray-700">
                        <div>
                            <span class="inline-flex rounded bg-primary-50 px-2 py-0.5 text-xs font-medium capitalize text-primary-700 dark:bg-primary-900/40 dark:text-primary-300 dark:bg-primary-900/20">{{ $parte->tipo }}</span>
                            <span class="ml-2 text-sm font-medium text-gray-900 dark:text-white">{{ $parte->nome }}</span>
                            @if ($parte->cpf_cnpj) <span class="ml-2 text-xs text-gray-500 dark:text-gray-400">{{ $parte->cpf_cnpj }}</span> @endif
                            @if ($parte->advogado_adverso) <div class="text-xs text-gray-500 dark:text-gray-400">Adv. adverso: {{ $parte->advogado_adverso }}</div> @endif
                        </div>
                        @can('processos.editar')
                        <button wire:click="removerParte({{ $parte->id }})" class="text-xs text-red-500 hover:underline">Remover</button>
                        @endcan
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">Nenhuma parte cadastrada.</p>
                @endforelse

                @can('processos.editar')
                <form wire:submit="addParte" class="grid grid-cols-1 gap-3 border-t border-gray-100 pt-4 md:grid-cols-5 dark:border-gray-700">
                    <select wire:model="parte_tipo" class="rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="autor">Autor</option>
                        <option value="reu">Réu</option>
                        <option value="terceiro">Terceiro</option>
                        <option value="testemunha">Testemunha</option>
                    </select>
                    <input wire:model="parte_nome" placeholder="Nome" class="rounded-lg border-gray-300 bg-gray-50 text-sm md:col-span-2 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    <input wire:model="parte_cpf_cnpj" placeholder="CPF/CNPJ" class="rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    <button class="rounded-lg bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">Adicionar</button>
                </form>
                @endcan
                @error('parte_nome') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                @error('parte_cpf_cnpj') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        @endif

        @if ($aba === 'andamentos')
            <div class="space-y-4">
                @can('andamentos.lancar')
                <form wire:submit="addMovimentacao" class="grid grid-cols-1 gap-3 md:grid-cols-6">
                    <input type="date" wire:model="mov_data" class="rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    <select wire:model="mov_tipo" class="rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="andamento">Andamento</option>
                        <option value="publicacao">Publicação</option>
                        <option value="despacho">Despacho</option>
                        <option value="sentenca">Sentença</option>
                        <option value="audiencia">Audiência</option>
                    </select>
                    <input wire:model="mov_descricao" placeholder="Descrição do andamento" class="rounded-lg border-gray-300 bg-gray-50 text-sm md:col-span-3 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    <button class="rounded-lg bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">Lançar</button>
                </form>
                @endcan
                @error('mov_descricao') <span class="text-xs text-red-500">{{ $message }}</span> @enderror

                <ol class="relative space-y-4 border-l border-gray-200 pl-5 dark:border-gray-700">
                    @forelse ($processo->movimentacoes as $mov)
                        <li wire:key="mov-{{ $mov->id }}" class="relative">
                            <span class="absolute -left-[22px] top-1 h-2.5 w-2.5 rounded-full bg-primary-500"></span>
                            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <span>{{ $mov->data->format('d/m/Y') }}</span>
                                <span class="rounded bg-gray-100 px-1.5 capitalize dark:bg-gray-700">{{ $mov->tipo }}</span>
                                @if ($mov->origem === 'push')
                                    <span class="rounded bg-teal-100 px-1.5 text-teal-700 dark:bg-teal-900/40 dark:text-teal-300" title="Veio do push do tribunal por e-mail">push do tribunal</span>
                                @elseif ($mov->origem !== 'manual')
                                    <span class="rounded bg-teal-100 px-1.5 uppercase text-teal-700 dark:bg-teal-900/40 dark:text-teal-300">{{ $mov->origem }}</span>
                                @endif
                                <p class="sr-only">Andamento lançado automaticamente: confira nos autos.</p>
                            </div>
                            <p class="text-sm text-gray-800 dark:text-gray-200 dark:text-gray-100">{{ $mov->descricao }}</p>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500 dark:text-gray-400">Nenhum andamento lançado.</li>
                    @endforelse
                </ol>
            </div>
        @endif

        @if ($aba === 'prazos')
            <div class="space-y-4">
                <a href="{{ route('prazos.calculadora', ['processo' => $processo->id]) }}" wire:navigate
                   class="inline-block rounded-full border border-primary-500 px-4 py-2 text-sm font-bold text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Calcular prazo processual</a>

                @can('prazos.confirmar')
                <form wire:submit="addPrazo" class="grid grid-cols-1 gap-3 md:grid-cols-6">
                    <input wire:model="prazo_titulo" placeholder="Título do prazo" class="rounded-lg border-gray-300 bg-gray-50 text-sm md:col-span-2 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    <div>
                        <label class="block text-[10px] uppercase text-gray-400">Prazo</label>
                        <input type="date" wire:model="prazo_data" class="w-full rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[10px] uppercase text-gray-400">Fatal</label>
                        <input type="date" wire:model="prazo_fatal" class="w-full rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    </div>
                    <select wire:model="prazo_prioridade" class="rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                        <option value="baixa">Baixa</option>
                        <option value="media">Média</option>
                        <option value="alta">Alta</option>
                    </select>
                    <button class="rounded-lg bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">Adicionar</button>
                </form>
                @endcan
                @error('prazo_titulo') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                @error('prazo_data') <span class="text-xs text-red-500">{{ $message }}</span> @enderror

                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($processo->prazos as $prazo)
                        <div wire:key="prazo-{{ $prazo->id }}" class="flex items-center justify-between py-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    @php $pc = ['alta'=>'bg-red-500','media'=>'bg-yellow-500','baixa'=>'bg-gray-400']; @endphp
                                    <span class="h-2 w-2 rounded-full {{ $pc[$prazo->prioridade] ?? 'bg-gray-400' }}"></span>
                                    <span class="text-sm font-medium text-gray-900 dark:text-white {{ $prazo->status === 'cumprido' ? 'text-gray-400 line-through' : '' }}">{{ $prazo->titulo }}</span>
                                </div>
                                <div class="ml-4 text-xs text-gray-500 dark:text-gray-400">
                                    Prazo: {{ $prazo->data_prazo->format('d/m/Y') }}
                                    @if ($prazo->data_fatal) · <span class="text-red-500">Fatal: {{ $prazo->data_fatal->format('d/m/Y') }}</span> @endif
                                </div>
                            </div>
                            @if ($prazo->status !== 'cumprido')
                                @can('prazos.confirmar')
                                <button wire:click="concluirPrazo({{ $prazo->id }})" class="rounded-lg border border-green-500 px-3 py-1 text-xs font-medium text-green-600 hover:bg-green-50 dark:hover:bg-green-900/30">Cumprir</button>
                                @endcan
                            @else
                                <span class="text-xs text-green-600">✓ Cumprido</span>
                            @endif
                        </div>
                    @empty
                        <p class="py-3 text-sm text-gray-500 dark:text-gray-400">Nenhum prazo cadastrado.</p>
                    @endforelse
                </div>
            </div>
        @endif

        @if ($aba === 'tarefas')
            <livewire:tarefas.tarefa-painel :processo-id="$processo->id" :key="'tarefas-processo-'.$processo->id" />
        @endif

        @if ($aba === 'documentos')
            <livewire:documentos.documento-painel :processo-id="$processo->id" :key="'documentos-processo-'.$processo->id" />
        @endif

        @if ($aba === 'financeiro')
            @php
                $receitas = $processo->lancamentos->where('tipo','receita')->sum('valor');
                $despesas = $processo->lancamentos->where('tipo','despesa')->sum('valor');
            @endphp
            <div class="space-y-4">
                <div class="grid grid-cols-3 gap-4">
                    <div class="rounded-lg bg-green-50 p-4 dark:bg-green-900/20 dark:bg-green-900/30">
                        <div class="text-xs text-green-700 dark:text-green-300">Receitas</div>
                        <div class="text-lg font-semibold text-green-700 dark:text-green-300">R$ {{ number_format($receitas, 2, ',', '.') }}</div>
                    </div>
                    <div class="rounded-lg bg-red-50 p-4 dark:bg-red-900/20 dark:bg-red-900/30">
                        <div class="text-xs text-red-700 dark:text-red-300">Despesas</div>
                        <div class="text-lg font-semibold text-red-700 dark:text-red-300">R$ {{ number_format($despesas, 2, ',', '.') }}</div>
                    </div>
                    <div class="rounded-lg bg-primary-50 p-4 dark:bg-primary-900/20">
                        <div class="text-xs text-primary-700 dark:text-primary-300">Saldo</div>
                        <div class="text-lg font-semibold text-primary-700 dark:text-primary-300">R$ {{ number_format($receitas - $despesas, 2, ',', '.') }}</div>
                    </div>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($processo->lancamentos as $lanc)
                        <div wire:key="lanc-{{ $lanc->id }}" class="flex items-center justify-between py-3 text-sm">
                            <div>
                                <span class="font-medium text-gray-900 dark:text-white">{{ $lanc->descricao }}</span>
                                <div class="text-xs text-gray-500 dark:text-gray-400">Venc.: {{ $lanc->vencimento?->format('d/m/Y') ?? '—' }} · {{ ucfirst($lanc->status) }}</div>
                            </div>
                            <span class="font-semibold {{ $lanc->tipo === 'receita' ? 'text-green-600' : 'text-red-600' }}">
                                {{ $lanc->tipo === 'receita' ? '+' : '-' }} R$ {{ number_format($lanc->valor, 2, ',', '.') }}
                            </span>
                        </div>
                    @empty
                        <p class="py-3 text-sm text-gray-500 dark:text-gray-400">Nenhum lançamento vinculado a este processo.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
