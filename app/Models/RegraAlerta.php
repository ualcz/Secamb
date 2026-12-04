<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RegraAlerta extends Model
{
    protected $table = 'regras_alertas';

    public const GATILHOS = [
        'complementacao_solicitada' => 'Ao solicitar documento / complementação',
        'prazo_editado'             => 'Ao editar ou prorrogar prazo de documento',
        'complementacao_vencendo'   => 'Antes do vencimento do prazo do documento (agendado)',
        'licenca_vencendo'          => 'Antes do vencimento da licença emitida (agendado)',
        'status_alterado'           => 'Mudanças de status',
    ];

    public const SEVERIDADES = [
        'info'    => 'Informativo',
        'aviso'   => 'Aviso',
        'urgente' => 'Urgente',
    ];

    protected $fillable = [
        'nome',
        'gatilho',
        'status_alvo',
        'dias_antecedencia',
        'severidade',
        'titulo_template',
        'mensagem_template',
        'enviar_email',
        'notificacao_interna',
        'ativo',
    ];

    protected $casts = [
        'status_alvo'         => 'array',
        'dias_antecedencia'   => 'integer',
        'enviar_email'        => 'boolean',
        'notificacao_interna' => 'boolean',
        'ativo'               => 'boolean',
    ];

    public function aplicaParaStatus(?string $status): bool
    {
        $alvos = $this->status_alvo ?? [];
        if (empty($alvos)) {
            return true;
        }

        return in_array($status, $alvos, true);
    }

    public function notificacoes(): HasMany
    {
        return $this->hasMany(NotificacaoCidadao::class, 'regra_alerta_id');
    }

    public function gatilhoAgendado(): bool
    {
        return in_array($this->gatilho, ['complementacao_vencendo', 'licenca_vencendo'], true);
    }
}
