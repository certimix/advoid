<?php

namespace App\Models;

use App\Domain\Prazos\Ocorrencia;
use App\Domain\Prazos\TipoOcorrencia;
use App\Models\Concerns\Auditavel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarioForense extends Model
{
    use Auditavel;

    protected $table = 'calendario_forense';

    protected $fillable = [
        'escritorio_id', 'tipo', 'inicio', 'fim', 'nome', 'fonte', 'abrangencia',
    ];

    protected $casts = [
        'tipo' => TipoOcorrencia::class,
        'inicio' => 'date',
        'fim' => 'date',
    ];

    public function escritorio(): BelongsTo { return $this->belongsTo(Escritorio::class); }

    public function paraDominio(): Ocorrencia
    {
        return new Ocorrencia(
            $this->tipo,
            $this->inicio->format('Y-m-d'),
            $this->fim->format('Y-m-d'),
            $this->nome,
            $this->fonte,
        );
    }
}
