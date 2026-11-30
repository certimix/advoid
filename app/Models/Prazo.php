<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prazo extends Model
{
    use Auditavel;

    protected $fillable = [
        'escritorio_id', 'processo_id', 'responsavel_id', 'titulo', 'descricao',
        'data_prazo', 'data_fatal', 'tipo', 'prioridade', 'status', 'concluido_em',
        'memoria_calculo', 'confirmado_por', 'confirmado_em',
    ];

    protected $casts = [
        'data_prazo' => 'date',
        'data_fatal' => 'date',
        'concluido_em' => 'datetime',
        'memoria_calculo' => 'array',
        'confirmado_em' => 'datetime',
    ];

    public function escritorio(): BelongsTo { return $this->belongsTo(Escritorio::class); }
    public function processo(): BelongsTo { return $this->belongsTo(Processo::class); }
    public function responsavel(): BelongsTo { return $this->belongsTo(User::class, 'responsavel_id'); }
    public function confirmadoPor(): BelongsTo { return $this->belongsTo(User::class, 'confirmado_por'); }
}
