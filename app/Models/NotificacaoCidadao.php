<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacaoCidadao extends Model
{
    protected $table = 'notificacoes_cidadao';

    protected $fillable = [
        'usuario_id',
        'requerimento_id',
        'regra_alerta_id',
        'chave_deduplicacao',
        'severidade',
        'titulo',
        'mensagem',
        'url',
        'lida_em',
    ];

    protected $casts = [
        'lida_em' => 'datetime',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function requerimento(): BelongsTo
    {
        return $this->belongsTo(Requerimento::class, 'requerimento_id');
    }

    public function regraAlerta(): BelongsTo
    {
        return $this->belongsTo(RegraAlerta::class, 'regra_alerta_id');
    }

    public function scopeNaoLidas($query)
    {
        return $query->whereNull('lida_em');
    }
}
