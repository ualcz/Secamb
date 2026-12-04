<?php

namespace App\Mail;

use App\Models\Requerimento;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AlertaCidadaoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Requerimento $requerimento,
        public string $tituloAlerta,
        public string $mensagemAlerta,
        public string $severidade = 'aviso',
        public ?string $urlDestino = null,
    ) {}

    public function build()
    {
        return $this->subject("[SECAMB] {$this->tituloAlerta}")
            ->markdown('emails.alerta_cidadao');
    }
}
