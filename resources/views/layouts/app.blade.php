<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Advoid' }}</title>
    <script>
        // escolhe o tema antes de desenhar, senão a tela pisca branca
        (function () {
            var tema = localStorage.getItem('tema');
            if (tema === 'escuro' || (!tema && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-fundo text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
@php
    $nav = [
        ['dashboard', 'Painel', 'M2.25 12 12 3l9.75 9M4.5 10.5V20a1 1 0 0 0 1 1h4v-6h5v6h4a1 1 0 0 0 1-1v-9.5'],
        ['processos.index', 'Processos', 'M3.75 6.75A2.25 2.25 0 0 1 6 4.5h3.3a1.5 1.5 0 0 1 1.06.44l1.2 1.2a1.5 1.5 0 0 0 1.06.44H18a2.25 2.25 0 0 1 2.25 2.25v8.25A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25Z'],
        ['processos.kanban', 'Kanban', 'M4 5h4v14H4zM10 5h4v9h-4zM16 5h4v6h-4z'],
        ['clientes.index', 'Clientes', 'M15 19.5a6 6 0 0 0-12 0M9 11.25a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM17.25 19.5a5 5 0 0 0-3-4.58M15.75 11a2.5 2.5 0 1 0 0-5'],
        ['atendimentos.index', 'Atendimentos', 'M4.5 5.25h15a1.5 1.5 0 0 1 1.5 1.5v8.25a1.5 1.5 0 0 1-1.5 1.5H9l-4.5 3.75V6.75a1.5 1.5 0 0 1 1.5-1.5Z'],
        ['prazos.calculadora', 'Prazos', 'M12 6.75V12l3.75 2.25M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        ['tarefas.index', 'Tarefas', 'M9 12.75 11.25 15 15 9.75M5.25 4.5h13.5a1.5 1.5 0 0 1 1.5 1.5v12a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5V6a1.5 1.5 0 0 1 1.5-1.5Z'],
        ['agenda.index', 'Agenda', 'M6.75 3v2.25M17.25 3v2.25M3.75 8.25h16.5M4.5 6h15a1.5 1.5 0 0 1 1.5 1.5V19.5A1.5 1.5 0 0 1 19.5 21h-15A1.5 1.5 0 0 1 3 19.5V7.5A1.5 1.5 0 0 1 4.5 6Z'],
        ['financeiro.index', 'Financeiro', 'M3 6.75h18v10.5H3zM12 14.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z'],
        ['relatorios.index', 'Relatórios', 'M4.5 19.5h15M7.5 16.5v-4.5M12 16.5v-9M16.5 16.5v-6.75'],
        ['dna.index', 'DNA Jurídico', 'M6 3.75h8.25L18 7.5v12.75a.75.75 0 0 1-.75.75H6a.75.75 0 0 1-.75-.75V4.5A.75.75 0 0 1 6 3.75ZM13.5 3.75V7.5H18M8.25 12h7.5M8.25 15.75h7.5'],
        ['documentos.index', 'Documentos', 'M3.75 9.75V6a1.5 1.5 0 0 1 1.5-1.5h4.5l1.5 2.25h7.5a1.5 1.5 0 0 1 1.5 1.5v1.5M3.75 9.75h16.5v8.25a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5Z'],
        ['publicacoes.index', 'Publicações', 'M15 17.25a3 3 0 0 1-6 0M18 9A6 6 0 0 0 6 9c0 4.5-2.25 5.25-2.25 5.25h16.5S18 13.5 18 9Z'],
        ['usuarios.index', 'Usuários', 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0'],
        ['auditoria.index', 'Histórico', 'M12 6.75V12l3 1.5M3.75 12a8.25 8.25 0 1 0 2.4-5.82M3.75 3.75v3h3'],
        ['equipes.index', 'Equipes', 'M9 12a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3 19.5a6 6 0 0 1 12 0M16.5 11.25a2.5 2.5 0 1 0 0-5M16.5 13.5a5 5 0 0 1 4.5 2.78'],
    ];
    // itens que só aparecem para quem tem a permissão
    $exige = ['auditoria.index' => 'auditoria.ver', 'relatorios.index' => 'relatorios.ver', 'financeiro.index' => 'financeiro.gerir', 'usuarios.index' => 'usuarios.gerir', 'equipes.index' => 'equipes.gerir'];
    $nav = array_filter($nav, fn ($item) => ! isset($exige[$item[0]]) || auth()->user()?->can($exige[$item[0]]));
    $ativo = fn ($rota) => request()->routeIs(explode('.', $rota)[0] . '*');
@endphp

    <div x-data="{ open: false }" class="min-h-full">
        {{-- Overlay mobile --}}
        <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-black/40 md:hidden"></div>

        {{-- Sidebar clara --}}
        <aside x-cloak
               :class="open ? 'translate-x-0' : '-translate-x-full'"
               class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col border-r border-gray-200 bg-white transition-transform md:translate-x-0 dark:border-gray-700 dark:bg-gray-800">
            <div class="flex h-16 items-center gap-2.5 border-b border-gray-100 px-5 dark:border-gray-700">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-700 text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3.75v15.5M8.5 19.25h7M5 7h14M12 7 5 7m0 0-2.4 5.2a2.4 2.4 0 0 0 4.8 0L5 7Zm14 0-2.4 5.2a2.4 2.4 0 0 0 4.8 0L19 7Z" />
                    </svg>
                </span>
                <span class="text-2xl font-black tracking-tight text-[#2c3e50] dark:text-white">Advoid</span>
            </div>

            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4">
                @foreach ($nav as [$rota, $rotulo, $icone])
                    <a href="{{ route($rota) }}" wire:navigate @click="open = false"
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition
                              {{ $ativo($rota) ? 'bg-primary-50 text-primary-700 dark:bg-primary-900/30 dark:text-primary-200' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white' }}">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icone }}" />
                        </svg>
                        {{ $rotulo }}
                    </a>
                @endforeach
            </nav>

            <div class="border-t border-gray-100 p-3 dark:border-gray-700">
                @can('escritorio.gerir')
                <a href="{{ route('escritorio.settings') }}" wire:navigate @click="open = false"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white {{ $ativo('escritorio.settings') ? 'bg-primary-50 text-primary-700 dark:bg-primary-900/30 dark:text-primary-200' : '' }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.28c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.24-.438.613-.43.991.004.085.004.17 0 .255-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124-.072.044-.146.086-.22.128-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87-.074-.04-.147-.083-.22-.127-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.998 6.998 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                    Meu escritório
                </a>
                @endcan
                <div class="mt-2 flex items-center justify-between gap-2 px-3">
                    <a href="{{ route('conta') }}" wire:navigate class="truncate text-sm text-gray-500 hover:text-primary-600 dark:text-gray-400" title="Minha conta">{{ auth()->user()?->name }}</a>

                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" x-cloak
                                x-data="{ escuro: document.documentElement.classList.contains('dark') }"
                                @click="escuro = !escuro; document.documentElement.classList.toggle('dark', escuro); localStorage.setItem('tema', escuro ? 'escuro' : 'claro')"
                                :aria-label="escuro ? 'Usar o tema claro' : 'Usar o tema escuro'"
                                :title="escuro ? 'Usar o tema claro' : 'Usar o tema escuro'"
                                class="rounded-lg p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-primary-600 dark:text-gray-400 dark:hover:bg-gray-700">
                            <svg x-show="!escuro" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />
                            </svg>
                            <svg x-show="escuro" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5M12 19.5V21M4.22 4.22l1.06 1.06M18.72 18.72l1.06 1.06M3 12h1.5M19.5 12H21M4.22 19.78l1.06-1.06M18.72 5.28l1.06-1.06M16.5 12a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z" />
                            </svg>
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="text-sm font-medium text-gray-500 hover:text-primary-600 dark:text-gray-400">Sair</button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Conteúdo --}}
        <div class="md:pl-60">
            {{-- Top bar mobile (hamburger) --}}
            <header class="flex h-16 items-center gap-3 border-b border-gray-200 bg-white px-4 md:hidden dark:border-gray-700 dark:bg-gray-800">
                <button @click="open = true" class="rounded-lg p-2 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" /></svg>
                </button>
                <span class="text-lg font-semibold text-gray-900 dark:text-white">Advoid</span>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-8">
                @unless (request()->routeIs('busca'))
                    <form method="GET" action="{{ route('busca') }}" role="search" class="mb-6 flex justify-end">
                        <input type="search" name="q" aria-label="Buscar em todo o sistema" placeholder="Buscar processo, cliente, documento..."
                               class="w-full rounded-full border border-gray-300 bg-white px-4 py-2 text-sm md:max-w-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400">
                    </form>
                @endunless
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
