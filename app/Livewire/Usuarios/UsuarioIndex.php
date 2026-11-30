<?php

namespace App\Livewire\Usuarios;

use App\Models\User;
use App\Support\Permissoes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class UsuarioIndex extends Component
{
    #[Locked]
    public ?int $editando = null;

    public string $name = '';
    public string $email = '';
    public ?string $oab = null;
    public string $cargo = 'advogado';
    public bool $ativo = true;
    public string $senha = '';

    public function boot(): void
    {
        Gate::authorize('usuarios.gerir');
    }

    public function editar(int $id): void
    {
        $usuario = $this->doEscritorio($id);

        $this->editando = $usuario->id;
        $this->name = $usuario->name;
        $this->email = $usuario->email;
        $this->oab = $usuario->oab;
        $this->cargo = $usuario->cargo;
        $this->ativo = $usuario->ativo;
        $this->senha = '';
        $this->resetValidation();
    }

    public function cancelar(): void
    {
        $this->reset();
        $this->resetValidation();
    }

    public function salvar(): void
    {
        $dados = $this->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editando)],
            'oab'   => ['nullable', 'string', 'max:30'],
            'cargo' => ['required', Rule::in(array_keys(Permissoes::CARGOS))],
            'ativo' => ['boolean'],
            'senha' => [$this->editando ? 'nullable' : 'required', 'string', Password::min(10)],
        ]);

        if ($this->editando === Auth::id() && ($dados['cargo'] !== 'admin' || ! $dados['ativo'])) {
            $this->addError('cargo', 'Você não pode tirar o próprio acesso de administrador. Peça a outro administrador.');

            return;
        }

        $senha = $dados['senha'];
        unset($dados['senha']);
        if ($senha !== '' && $senha !== null) {
            $dados['password'] = $senha;
        }

        if ($this->editando) {
            $this->doEscritorio($this->editando)->update($dados);
        } else {
            User::create($dados + ['escritorio_id' => Auth::user()->escritorio_id]);
        }

        $this->cancelar();
        session()->flash('ok', 'Usuário salvo.');
    }

    public function render()
    {
        return view('livewire.usuarios.usuario-index', [
            'usuarios' => User::where('escritorio_id', Auth::user()->escritorio_id)->orderBy('name')->get(),
            'cargos' => Permissoes::CARGOS,
        ]);
    }

    private function doEscritorio(int $id): User
    {
        return User::where('escritorio_id', Auth::user()->escritorio_id)->findOrFail($id);
    }
}
