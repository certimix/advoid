<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissoes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (Permissoes::habilidades() as $habilidade) {
            Gate::define($habilidade, fn (User $usuario) => $usuario->ativo
                && $usuario->escritorio_id !== null
                && Permissoes::permite($usuario->cargo, $habilidade));
        }
    }
}
