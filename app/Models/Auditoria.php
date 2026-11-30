<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'auditoria';

    protected $fillable = ['escritorio_id', 'user_id', 'acao', 'modelo', 'registro_id', 'rotulo', 'alteracoes'];

    protected $casts = ['alteracoes' => 'array'];

    public function usuario(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
