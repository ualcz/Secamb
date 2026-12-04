<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracaoSistema extends Model
{
    protected $table = 'configuracoes_sistema';

    public const MODO_ENXUTO = 'enxuto';
    public const MODO_HIERARQUICO = 'hierarquico';

    protected $fillable = [
        'modo_operacao',
        'bloquear_autohomologacao',
        'prazo_padrao_complementacao_dias',
        'nome_prefeitura',
        'sigla_orgao',
    ];

    protected $casts = [
        'bloquear_autohomologacao' => 'boolean',
        'prazo_padrao_complementacao_dias' => 'integer',
    ];

    public static function atual(): self
    {
        return static::query()->first() ?? static::create([
            'modo_operacao' => self::MODO_ENXUTO,
            'bloquear_autohomologacao' => false,
            'prazo_padrao_complementacao_dias' => Requerimento::DIAS_LIMITE_COMPLEMENTACAO,
            'nome_prefeitura' => 'Prefeitura Municipal de Seabra',
            'sigla_orgao' => 'SECAMB',
        ]);
    }

    public function isHierarquico(): bool
    {
        return $this->modo_operacao === self::MODO_HIERARQUICO;
    }
}
