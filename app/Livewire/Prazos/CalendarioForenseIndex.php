<?php

namespace App\Livewire\Prazos;

use Illuminate\Support\Facades\Gate;
use App\Domain\Prazos\TipoOcorrencia;
use App\Models\CalendarioForense;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class CalendarioForenseIndex extends Component
{
    public string $tipo = 'feriado';
    public string $inicio = '';
    public ?string $fim = null;
    public string $nome = '';
    public string $fonte = '';
    public ?string $abrangencia = null;

    public function adicionar(): void
    {
        Gate::authorize('calendario.gerir');

        $dados = $this->validate([
            'tipo'        => ['required', Rule::enum(TipoOcorrencia::class)],
            'inicio'      => ['required', 'date_format:Y-m-d'],
            'fim'         => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'nome'        => ['required', 'string', 'max:120'],
            'fonte'       => ['required', 'string', 'max:255'],
            'abrangencia' => ['nullable', 'string', 'max:60'],
        ], [
            'fonte.required' => 'Informe a fonte: lei, portaria ou ato do tribunal.',
        ]);

        $dados['fim'] = $dados['fim'] ?: $dados['inicio'];

        // Um período enorme digitado por engano empurraria todos os prazos para frente.
        if (Carbon::parse($dados['inicio'])->diffInDays(Carbon::parse($dados['fim'])) > 60) {
            $this->addError('fim', 'Cadastre períodos de no máximo 60 dias. Confira o ano digitado.');

            return;
        }

        $abrangencia = mb_strtoupper(trim((string) $dados['abrangencia']));
        $dados['abrangencia'] = $abrangencia === '' ? null : $abrangencia;
        $dados['escritorio_id'] = Auth::user()->escritorio_id;

        CalendarioForense::create($dados);

        $this->reset(['inicio', 'fim', 'nome']);
        session()->flash('ok', 'Data cadastrada.');
    }

    public function remover(int $id): void
    {
        Gate::authorize('calendario.gerir');

        CalendarioForense::where('escritorio_id', Auth::user()->escritorio_id)->whereKey($id)->get()->each->delete();
    }

    public function render()
    {
        return view('livewire.prazos.calendario-forense-index', [
            'tipos' => TipoOcorrencia::cases(),
            'datas' => CalendarioForense::where('escritorio_id', Auth::user()->escritorio_id)
                ->orderByDesc('inicio')->get(),
        ]);
    }
}
