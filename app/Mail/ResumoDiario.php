<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class ResumoDiario extends Mailable
{
    public function __construct(
        public User $usuario,
        public Collection $prazos,
        public Collection $tarefas,
        public Collection $compromissos,
    ) {}

    public function envelope(): Envelope
    {
        $itens = [];
        foreach ([[$this->prazos, 'prazo', 'prazos'], [$this->tarefas, 'tarefa', 'tarefas'], [$this->compromissos, 'compromisso', 'compromissos']] as [$lista, $um, $varios]) {
            if ($lista->count() > 0) {
                $itens[] = $lista->count().' '.($lista->count() === 1 ? $um : $varios);
            }
        }

        return new Envelope(subject: 'Advoid, '.today()->format('d/m').': '.implode(', ', $itens));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.resumo-diario');
    }
}
