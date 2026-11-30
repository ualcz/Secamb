<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const AJUDAS_STATUS = [
        [
            'chave' => 'status-em-analise',
            'titulo' => 'Em análise',
            'descricao' => 'O setor iniciou a conferência do requerimento, dos documentos e das informações apresentadas. Esta é a etapa inicial de avaliação.',
        ],
        [
            'chave' => 'status-em-analise-tecnica',
            'titulo' => 'Em análise técnica',
            'descricao' => 'O requerimento está sendo avaliado tecnicamente por profissionais do setor. Registre a descrição do parecer e/ou anexe documentos técnicos relacionados à avaliação.',
        ],
        [
            'chave' => 'status-analise-concluida',
            'titulo' => 'Análise concluída',
            'descricao' => 'A avaliação documental e técnica foi concluída. O processo pode seguir para vistoria, decisão de deferimento ou indeferimento, conforme o caso.',
        ],
        [
            'chave' => 'status-aguardando-complementacao',
            'titulo' => 'Aguardando complementação',
            'descricao' => 'O processo foi devolvido ao solicitante para enviar informações ou documentos faltantes. Informe a orientação e identifique o documento solicitado.',
        ],
        [
            'chave' => 'status-aguardando-vistoria',
            'titulo' => 'Aguardando vistoria',
            'descricao' => 'A análise requer uma vistoria no local. O processo aguarda a realização e o registro da vistoria antes da próxima decisão.',
        ],
        [
            'chave' => 'status-vistoria-concluida',
            'titulo' => 'Vistoria concluída',
            'descricao' => 'A vistoria foi realizada e registrada. O processo pode retornar para avaliação final e decisão.',
        ],
        [
            'chave' => 'status-deferido',
            'titulo' => 'Deferido',
            'descricao' => 'O requerimento foi aprovado. Se houver licença a emitir, essa etapa ainda deve ser registrada separadamente com o arquivo da licença.',
        ],
        [
            'chave' => 'status-licenca-emitida',
            'titulo' => 'Licença emitida',
            'descricao' => 'A licença ambiental foi emitida e anexada ao processo. Esta etapa finaliza o fluxo de licenciamento.',
        ],
        [
            'chave' => 'status-indeferido',
            'titulo' => 'Indeferido',
            'descricao' => 'O requerimento foi recusado. Registre a justificativa da decisão para que ela conste no histórico do processo.',
        ],
        [
            'chave' => 'status-encerrado',
            'titulo' => 'Encerrado',
            'descricao' => 'O processo foi encerrado sem prosseguir para as próximas etapas. Informe o motivo do encerramento no registro.',
        ],
    ];

    public function up(): void
    {
        $agora = now();

        DB::table('ajuda_acoes_requerimentos')->insert(array_map(
            fn (array $ajuda) => $ajuda + [
                'created_at' => $agora,
                'updated_at' => $agora,
            ],
            self::AJUDAS_STATUS
        ));
    }

    public function down(): void
    {
        DB::table('ajuda_acoes_requerimentos')
            ->whereIn('chave', array_column(self::AJUDAS_STATUS, 'chave'))
            ->delete();
    }
};
