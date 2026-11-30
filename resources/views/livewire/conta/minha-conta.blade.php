<div class="mx-auto max-w-md space-y-6">
    <div>
        <h1 class="text-3xl">Minha conta</h1>
        <p class="text-sm text-gray-600 dark:text-gray-300">{{ auth()->user()->name }}, {{ auth()->user()->email }}</p>
    </div>

    @if (session('ok'))
        <div role="status" class="rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 dark:bg-green-900/30">{{ session('ok') }}</div>
    @endif

    <form wire:submit="trocarSenha" class="space-y-4 rounded-xl bg-white p-5 shadow-sm dark:bg-gray-800">
        @foreach (['senha_atual' => 'Senha atual', 'senha' => 'Nova senha (10 caracteres ou mais)', 'senha_confirmation' => 'Repita a nova senha'] as $campo => $rotulo)
            <div>
                <label for="{{ $campo }}" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">{{ $rotulo }}</label>
                <input id="{{ $campo }}" type="password" wire:model="{{ $campo }}" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800">
                @error($campo) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <button type="submit" class="rounded-lg bg-primary-600 px-6 py-3 text-sm font-bold text-white hover:bg-primary-700">Trocar senha</button>
    </form>
</div>
