<?php

namespace App\Models\Concerns;

use App\Models\Auditoria;
use App\Models\Escritorio;
use App\Models\Processo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Registra quem criou, alterou ou excluiu. Só vale para gravações feitas pelo modelo:
 * update() ou delete() direto na consulta não passam por aqui.
 */
trait Auditavel
{
    public static function bootAuditavel(): void
    {
        static::created(fn ($modelo) => $modelo->auditar('criou'));
        static::updated(fn ($modelo) => $modelo->auditar('alterou'));
        static::deleted(fn ($modelo) => $modelo->auditar('excluiu'));
    }

    public function auditar(string $acao): void
    {
        $alteracoes = null;

        if ($acao === 'alterou') {
            $alteracoes = [];
            foreach (array_keys($this->getChanges()) as $campo) {
                if (in_array($campo, ['updated_at', 'created_at', 'remember_token'], true)) {
                    continue;
                }
                // segredos e textos longos: registra que mudou, sem guardar o conteúdo
                $alteracoes[$campo] = in_array($campo, ['password', 'token_agenda', 'conteudo', 'memoria_calculo'], true)
                    ? null
                    : [$this->resumir($this->getRawOriginal($campo)), $this->resumir($this->getAttributes()[$campo] ?? null)];
            }

            if ($alteracoes === []) {
                return;
            }
        }

        $escritorio = $this instanceof Escritorio
            ? $this->id
            : ($this->getAttribute('escritorio_id')
                ?? Processo::withTrashed()->whereKey($this->getAttribute('processo_id'))->value('escritorio_id'));

        // o histórico do escritório vai embora junto com ele
        if (! $escritorio || ($this instanceof Escritorio && $acao === 'excluiu')) {
            return;
        }

        $rotulo = $this->getAttribute('nome') ?? $this->getAttribute('titulo') ?? $this->getAttribute('name')
            ?? $this->getAttribute('numero_processo') ?? $this->getAttribute('assunto') ?? $this->getAttribute('descricao');

        Auditoria::create([
            'escritorio_id' => $escritorio,
            'user_id' => Auth::id(),
            'acao' => $acao,
            'modelo' => class_basename($this),
            'registro_id' => $this->getKey(),
            'rotulo' => $rotulo === null ? null : Str::limit((string) $rotulo, 120),
            'alteracoes' => $alteracoes,
        ]);
    }

    private function resumir(mixed $valor): ?string
    {
        if (is_bool($valor)) {
            $valor = (int) $valor;
        }

        return $valor === null ? null : Str::limit(is_scalar($valor) ? (string) $valor : json_encode($valor), 200);
    }
}
