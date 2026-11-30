<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

trait ValidaDoEscritorio
{
    /** Aceita apenas ids de registros do escritório de quem está logado. */
    protected function doEscritorio(string $tabela): Exists
    {
        return Rule::exists($tabela, 'id')->where('escritorio_id', Auth::user()->escritorio_id);
    }
}
