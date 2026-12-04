<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cargo extends Model
{
    protected $table = 'cargos';

    public const PERMISSOES_DISPONIVEIS = [
        'sistema.admin' => [
            'rotulo' => 'Admin (acesso total ao sistema)',
            'descricao' => 'Permite acesso irrestrito a todas as áreas, configurações, cargos, usuários e processos.',
        ],
        'processo.triar' => [
            'rotulo' => 'Triagem e pedido de documentos',
            'descricao' => 'Iniciar análise do processo protocolado e solicitar complementação documental.',
        ],
        'processo.distribuir' => [
            'rotulo' => 'Distribuir e redistribuir processos',
            'descricao' => 'Atribuir ou transferir o técnico responsável pela análise de cada processo.',
        ],
        'processo.analisar' => [
            'rotulo' => 'Análise técnica e pareceres',
            'descricao' => 'Executar análise técnica, juntar pareceres/documentos e concluir a análise.',
        ],
        'processo.vistoriar' => [
            'rotulo' => 'Vistoria em campo',
            'descricao' => 'Solicitar vistoria e registrar laudo de vistoria concluída.',
        ],
        'processo.prorrogar' => [
            'rotulo' => 'Gerenciar prazos de documentos',
            'descricao' => 'Editar ou prorrogar o prazo específico de documentos solicitados ao cidadão.',
        ],
        'processo.encaminhar' => [
            'rotulo' => 'Encaminhar entre setores',
            'descricao' => 'Despachar, transferir ou responder encaminhamentos para outros setores.',
        ],
        'processo.decidir' => [
            'rotulo' => 'Deferir ou indeferir processos',
            'descricao' => 'Proferir decisão administrativa final de deferimento ou indeferimento.',
        ],
        'licenca.emitir' => [
            'rotulo' => 'Emitir licença ambiental',
            'descricao' => 'Registrar número oficial, validade e anexar a licença ambiental emitida.',
        ],
        'dom.publicar' => [
            'rotulo' => 'Publicação no Diário Oficial',
            'descricao' => 'Gerar extrato e registrar edição/data de publicação no Diário Oficial.',
        ],
        'alerta.enviar' => [
            'rotulo' => 'Enviar alertas ao cidadão',
            'descricao' => 'Disparar notificações e alertas diretos para o requerente do processo.',
        ],
        'setor.configurar' => [
            'rotulo' => 'Configurar assuntos e documentos do setor',
            'descricao' => 'Gerenciar modalidades e documentos obrigatórios do próprio setor.',
        ],
        'usuarios.gerenciar' => [
            'rotulo' => 'Gerenciar usuários internos',
            'descricao' => 'Cadastrar e editar usuários internos e redistribuir cargos/setores.',
        ],
        'cargos.gerenciar' => [
            'rotulo' => 'Gerenciar cargos e permissões',
            'descricao' => 'Criar e editar cargos e o modo operacional da prefeitura.',
        ],
        'auditoria.ver' => [
            'rotulo' => 'Visualizar auditoria',
            'descricao' => 'Consultar a trilha completa de auditoria do sistema.',
        ],
    ];

    protected $fillable = [
        'nome',
        'slug',
        'descricao',
        'permissoes',
        'ativo',
    ];

    protected $casts = [
        'permissoes' => 'array',
        'ativo' => 'boolean',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'cargo_id');
    }

    public function temPermissao(string $permissao): bool
    {
        if (! $this->ativo) {
            return false;
        }

        $permissoes = $this->permissoes ?? [];
        if (in_array('sistema.admin', $permissoes, true)) {
            return true;
        }

        return in_array($permissao, $permissoes, true);
    }

    /**
     * Retorna a chave (ou lista alternativa de chaves) de permissão necessária
     * para transicionar um requerimento até o status informado.
     */
    public static function permissaoParaStatus(string $statusDestino): string|array|null
    {
        return match ($statusDestino) {
            Requerimento::STATUS_EM_ANALISE => 'processo.triar',
            Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => ['processo.triar', 'processo.analisar'],
            Requerimento::STATUS_EM_ANALISE_TECNICA,
            Requerimento::STATUS_ANALISE_CONCLUIDA => 'processo.analisar',
            Requerimento::STATUS_AGUARDANDO_VISTORIA,
            Requerimento::STATUS_VISTORIA_CONCLUIDA => 'processo.vistoriar',
            Requerimento::STATUS_DEFERIDO,
            Requerimento::STATUS_INDEFERIDO,
            Requerimento::STATUS_ENCERRADO => 'processo.decidir',
            Requerimento::STATUS_LICENCA_EMITIDA => 'licenca.emitir',
            default => null,
        };
    }

    public static function usuarioPodeMoverParaStatus(?Usuario $usuario, string $statusDestino): bool
    {
        if (! $usuario) {
            return false;
        }

        $requisito = self::permissaoParaStatus($statusDestino);
        if ($requisito === null) {
            return true;
        }

        if (is_array($requisito)) {
            foreach ($requisito as $permissao) {
                if ($usuario->temPermissao($permissao)) {
                    return true;
                }
            }

            return false;
        }

        return $usuario->temPermissao($requisito);
    }
}
