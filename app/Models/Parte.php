<?php

namespace App\Models;

use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Parte extends Model
{
    use Auditavel;

    protected $table = 'partes';

    protected $fillable = [
        'processo_id', 'tipo', 'nome', 'cpf_cnpj', 'qualificacao', 'advogado_adverso',
    ];

    public function processo(): BelongsTo { return $this->belongsTo(Processo::class); }
}
