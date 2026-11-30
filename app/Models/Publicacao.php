<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publicacao extends Model
{
    use Auditavel {
        auditar as private registrarNaAuditoria;
    }

    public function auditar(string $acao): void
    {
        // importação automática e marcação de leitura encheriam o histórico sem dizer nada
        if (($acao === 'criou' && $this->origem === 'djen')
            || ($acao === 'alterou' && array_diff(array_keys($this->getChanges()), ['lida', 'updated_at']) === [])) {
            return;
        }

        $this->registrarNaAuditoria($acao);
    }

    protected $table = 'publicacoes';

    protected $fillable = [
        'escritorio_id', 'processo_id', 'responsavel_id',
        'data_publicacao', 'diario', 'numero_processo', 'conteudo', 'lida',
        'origem', 'externo_id', 'data_disponibilizacao', 'link',
    ];

    protected $casts = [
        'data_publicacao' => 'date',
        'data_disponibilizacao' => 'date',
        'lida' => 'boolean',
    ];

    public function escritorio(): BelongsTo { return $this->belongsTo(Escritorio::class); }
    public function processo(): BelongsTo { return $this->belongsTo(Processo::class); }
    public function responsavel(): BelongsTo { return $this->belongsTo(User::class, 'responsavel_id'); }
}
