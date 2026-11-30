<?php

namespace App\Services;

use App\Mail\ResumoDiario;
use App\Models\Compromisso;
use App\Models\Prazo;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Um e-mail por pessoa por dia com o que está vencendo.
 * Prazo sem responsável ativo vai para os administradores, para não ficar sem dono.
 */
class AlertasDiarios
{
    /** @return array{enviados: int, falhas: int} */
    public function enviar(int $dias = 3): array
    {
        $resultado = ['enviados' => 0, 'falhas' => 0];
        $dia = today()->format('Y-m-d');

        $usuarios = User::query()
            ->where('ativo', true)
            ->whereHas('escritorio', fn ($q) => $q->where('ativo', true))
            ->orderBy('id')
            ->get();

        foreach ($usuarios as $usuario) {
            $prazos = $this->prazos($usuario, $dias);
            $tarefas = $this->tarefas($usuario, $dias);
            $compromissos = $this->compromissos($usuario);

            if ($prazos->isEmpty() && $tarefas->isEmpty() && $compromissos->isEmpty()) {
                continue;
            }

            // marca antes de enviar: duas execuções ao mesmo tempo não mandam em dobro
            $novo = DB::table('alertas_enviados')->insertOrIgnore([
                'user_id' => $usuario->id, 'dia' => $dia, 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $novo) {
                continue;
            }

            try {
                Mail::to($usuario->email)->send(new ResumoDiario($usuario, $prazos, $tarefas, $compromissos));
                $resultado['enviados']++;
            } catch (Throwable $e) {
                // libera para a próxima execução tentar de novo
                DB::table('alertas_enviados')->where('user_id', $usuario->id)->where('dia', $dia)->delete();
                report($e);
                $resultado['falhas']++;
            }
        }

        return $resultado;
    }

    private function prazos(User $usuario, int $dias): Collection
    {
        $limite = today()->addDays($dias)->format('Y-m-d').' 23:59:59';

        return Prazo::query()
            ->where('escritorio_id', $usuario->escritorio_id)
            ->whereIn('status', ['pendente', 'atrasado'])
            ->where(fn ($q) => $q->where('data_prazo', '<=', $limite)->orWhere('data_fatal', '<=', $limite))
            ->where(function ($q) use ($usuario) {
                $q->where('responsavel_id', $usuario->id);

                if ($usuario->cargo === 'admin') {
                    $q->orWhereNull('responsavel_id')
                        ->orWhereHas('responsavel', fn ($r) => $r->where('ativo', false));
                }
            })
            ->with('processo.cliente')
            ->orderBy('data_prazo')
            ->get();
    }

    private function tarefas(User $usuario, int $dias): Collection
    {
        return Tarefa::query()
            ->where('escritorio_id', $usuario->escritorio_id)
            ->where('responsavel_id', $usuario->id)
            ->whereNull('concluida_em')
            ->where('data_limite', '<=', today()->addDays($dias)->format('Y-m-d').' 23:59:59')
            ->with('processo.cliente')
            ->orderBy('data_limite')
            ->get();
    }

    /** Hoje e amanhã. */
    private function compromissos(User $usuario): Collection
    {
        return Compromisso::query()
            ->where('escritorio_id', $usuario->escritorio_id)
            ->where('responsavel_id', $usuario->id)
            ->where('status', 'agendado')
            ->whereBetween('inicio', [today(), today()->addDay()->endOfDay()])
            ->with('processo.cliente')
            ->orderBy('inicio')
            ->get();
    }
}
