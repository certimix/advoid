<?php

namespace App\Livewire;

use App\Models\Atendimento;
use App\Models\Compromisso;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Tarefa;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function render()
    {
        $eid = Auth::user()->escritorio_id;

        // o que vence nos próximos 7 dias ou já venceu, de quem está logado
        $limite = today()->addDays(7)->format('Y-m-d').' 23:59:59';

        return view('livewire.dashboard', [
            'meusPrazos'         => Prazo::where('escritorio_id', $eid)->where('responsavel_id', Auth::id())
                                        ->whereIn('status', ['pendente', 'atrasado'])->where('data_prazo', '<=', $limite)
                                        ->orderBy('data_prazo')->with('processo')->limit(10)->get(),
            'minhasTarefas'      => Tarefa::where('escritorio_id', $eid)->where('responsavel_id', Auth::id())
                                        ->whereNull('concluida_em')->where('data_limite', '<=', $limite)
                                        ->orderBy('data_limite')->with('processo')->limit(10)->get(),
            'processosAtivos'    => Processo::where('escritorio_id', $eid)->where('status', 'ativo')->count(),
            'prazosPendentes'    => Prazo::where('escritorio_id', $eid)->where('status', 'pendente')->count(),
            'atendimentosAbertos'=> Atendimento::where('escritorio_id', $eid)->where('status', 'em_andamento')->count(),
            'compromissosSemana' => Compromisso::where('escritorio_id', $eid)->where('status', 'agendado')
                                        ->whereBetween('inicio', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'proximos'           => Compromisso::where('escritorio_id', $eid)->where('status', 'agendado')
                                        ->where('inicio', '>=', now())->orderBy('inicio')->with('processo')->limit(6)->get(),
        ]);
    }
}
