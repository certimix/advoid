<div class="space-y-6">
    <div>
        <h1 class="text-3xl">Usuários</h1>
        <p class="text-sm text-gray-600 dark:text-gray-300">Quem entra no sistema e o que cada um pode fazer.</p>
    </div>

    @if (session('ok'))
        <div role="status" class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:bg-green-900/30">{{ session('ok') }}</div>
    @endif

    <form wire:submit="salvar" class="grid grid-cols-1 gap-4 rounded-xl bg-white p-5 shadow-sm md:grid-cols-6 dark:bg-gray-800">
        <h2 class="text-xl font-medium text-gray-800 md:col-span-6 dark:text-gray-100">{{ $editando ? 'Editar usuário' : 'Novo usuário' }}</h2>
        <div class="md:col-span-2">
            <label for="name" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Nome</label>
            <input id="name" type="text" wire:model="name" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div class="md:col-span-2">
            <label for="email" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">E-mail</label>
            <input id="email" type="email" wire:model="email" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div>
            <label for="oab" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">OAB</label>
            <input id="oab" type="text" wire:model="oab" placeholder="BA12345" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <div>
            <label for="cargo" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Cargo</label>
            <select id="cargo" wire:model="cargo" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                @foreach ($cargos as $valor => $rotulo)
                    <option value="{{ $valor }}">{{ $rotulo }}</option>
                @endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label for="senha" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">{{ $editando ? 'Nova senha (vazio mantém a atual)' : 'Senha inicial' }}</label>
            <input id="senha" type="password" wire:model="senha" autocomplete="new-password" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
        </div>
        <label class="flex items-center gap-2 self-end pb-2 text-sm text-gray-700 dark:text-gray-200">
            <input type="checkbox" wire:model="ativo" class="rounded border-gray-300 dark:border-gray-600"> Acesso ativo
        </label>
        <div class="md:col-span-6">
            @foreach (['name', 'email', 'oab', 'cargo', 'senha'] as $campo)
                @error($campo) <p class="mb-2 text-sm text-red-600">{{ $message }}</p> @enderror
            @endforeach
            <button type="submit" class="rounded-lg bg-primary-600 px-6 py-3 text-sm font-bold text-white hover:bg-primary-700">Salvar usuário</button>
            @if ($editando)
                <button type="button" wire:click="cancelar" class="ml-2 rounded-lg px-4 py-3 text-sm text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Cancelar</button>
            @endif
        </div>
    </form>

    <div class="relative overflow-x-auto rounded-xl bg-white shadow-sm dark:bg-gray-800">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-gray-500 dark:border-gray-700 dark:text-gray-400">
                <tr>
                    <th class="px-5 py-3 font-medium">Nome</th>
                    <th class="px-5 py-3 font-medium">Cargo</th>
                    <th class="px-5 py-3 font-medium">Acesso</th>
                    <th class="px-5 py-3"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach ($usuarios as $u)
                    <tr wire:key="usuario-{{ $u->id }}">
                        <td class="px-5 py-3"><div class="font-semibold text-gray-800 dark:text-gray-100">{{ $u->name }}</div><div class="text-xs text-gray-500 dark:text-gray-400">{{ $u->email }}</div></td>
                        <td class="px-5 py-3">{{ $cargos[$u->cargo] ?? $u->cargo }}</td>
                        <td class="px-5 py-3">{{ $u->ativo ? 'Ativo' : 'Desativado' }}</td>
                        <td class="px-5 py-3 text-right">
                            <button wire:click="editar({{ $u->id }})" class="rounded-lg px-3 py-2 text-sm font-medium text-primary-700 hover:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-900/20">Editar</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
