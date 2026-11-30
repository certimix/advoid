<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarefa extends Model
{
    use Auditavel;

    protected $table = 'tarefas';

    protected $fillable = [
        'escritorio_id', 'processo_id', 'responsavel_id', 'created_by',
        'titulo', 'descricao', 'data_limite', 'prioridade', 'concluida_em',
    ];

    protected $casts = [
        'data_limite' => 'date',
        'concluida_em' => 'datetime',
    ];

    public function processo(): BelongsTo { return $this->belongsTo(Processo::class); }
    public function responsavel(): BelongsTo { return $this->belongsTo(User::class, 'responsavel_id'); }
    public function autor(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }

    public function atrasada(): bool
    {
        return $this->concluida_em === null && $this->data_limite !== null && $this->data_limite->lt(today());
    }
}
