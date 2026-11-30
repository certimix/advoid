<?php

namespace App\Livewire\Conta;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MinhaConta extends Component
{
    public string $senha_atual = '';
    public string $senha = '';
    public string $senha_confirmation = '';

    public function trocarSenha(): void
    {
        $this->validate([
            'senha_atual' => ['required', 'current_password'],
            'senha'       => ['required', 'confirmed', 'different:senha_atual', Password::min(10)],
        ], [
            'senha_atual.current_password' => 'A senha atual não confere.',
        ]);

        Auth::user()->update(['password' => $this->senha]);

        $this->reset();
        session()->flash('ok', 'Senha alterada.');
    }

    public function render()
    {
        return view('livewire.conta.minha-conta');
    }
}
