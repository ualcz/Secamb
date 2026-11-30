<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const AJUDAS_STATUS = [
        [
            'chave' => 'status-em-analise',
            'titulo' => 'Iniciar análise',
            'descricao' => 'Altera o status de Protocolado para Em análise e inicia a conferência dos documentos e das informações do requerimento.',
            'titulo_anterior' => 'Em análise',
            'descricao_anterior' => 'O setor iniciou a conferência do requerimento, dos documentos e das informações apresentadas. Esta é a etapa inicial de avaliação.',
        ],
        [
            'chave' => 'status-em-analise-tecnica',
            'titulo' => 'Análise técnica',
            'descricao' => 'Move o processo para avaliação técnica especializada. Registre os pontos avaliados na descrição e anexe parecer ou documento técnico, se necessário.',
            'titulo_anterior' => 'Em análise técnica',
            'descricao_anterior' => 'O requerimento está sendo avaliado tecnicamente por profissionais do setor. Registre a descrição do parecer e/ou anexe documentos técnicos relacionados à avaliação.',
        ],
        [
            'chave' => 'status-analise-concluida',
            'titulo' => 'Concluir análise',
            'descricao' => 'Registra que a avaliação documental e técnica foi concluída. Conforme o caso, o processo poderá seguir para vistoria, deferimento, indeferimento ou complementação.',
            'titulo_anterior' => 'Análise concluída',
            'descricao_anterior' => 'A avaliação documental e técnica foi concluída. O processo pode seguir para vistoria, decisão de deferimento ou indeferimento, conforme o caso.',
        ],
        [
            'chave' => 'status-aguardando-complementacao',
            'titulo' => 'Pedir documento',
            'descricao' => 'Devolve o processo ao solicitante para enviar documento ou informação pendente. Informe o nome do documento e a orientação no modal; após a resposta, o processo poderá voltar à análise.',
            'titulo_anterior' => 'Aguardando complementação',
            'descricao_anterior' => 'O processo foi devolvido ao solicitante para enviar informações ou documentos faltantes. Informe a orientação e identifique o documento solicitado.',
        ],
        [
            'chave' => 'status-aguardando-vistoria',
            'titulo' => 'Pedir vistoria',
            'descricao' => 'Encaminha o processo para vistoria no local. O status aguarda a realização e o registro da vistoria antes da próxima decisão.',
            'titulo_anterior' => 'Aguardando vistoria',
            'descricao_anterior' => 'A análise requer uma vistoria no local. O processo aguarda a realização e o registro da vistoria antes da próxima decisão.',
        ],
        [
            'chave' => 'status-vistoria-concluida',
            'titulo' => 'Concluir vistoria',
            'descricao' => 'Registra que a vistoria foi realizada. Depois disso, o processo pode seguir para decisão ou para uma complementação, se necessária.',
            'titulo_anterior' => 'Vistoria concluída',
            'descricao_anterior' => 'A vistoria foi realizada e registrada. O processo pode retornar para avaliação final e decisão.',
        ],
        [
            'chave' => 'status-deferido',
            'titulo' => 'Deferir',
            'descricao' => 'Registra a aprovação do requerimento. Se houver licença a emitir, use depois a ação Emitir licença e anexe o arquivo correspondente.',
            'titulo_anterior' => 'Deferido',
            'descricao_anterior' => 'O requerimento foi aprovado. Se houver licença a emitir, essa etapa ainda deve ser registrada separadamente com o arquivo da licença.',
        ],
        [
            'chave' => 'status-licenca-emitida',
            'titulo' => 'Emitir licença',
            'descricao' => 'Registra a emissão da licença e exige o anexo do arquivo. Esta ação conclui o fluxo do requerimento.',
            'titulo_anterior' => 'Licença emitida',
            'descricao_anterior' => 'A licença ambiental foi emitida e anexada ao processo. Esta etapa finaliza o fluxo de licenciamento.',
        ],
        [
            'chave' => 'status-indeferido',
            'titulo' => 'Indeferir',
            'descricao' => 'Registra a recusa do requerimento. É obrigatório informar a justificativa, que ficará no histórico do processo.',
            'titulo_anterior' => 'Indeferido',
            'descricao_anterior' => 'O requerimento foi recusado. Registre a justificativa da decisão para que ela conste no histórico do processo.',
        ],
        [
            'chave' => 'status-encerrado',
            'titulo' => 'Encerrar',
            'descricao' => 'Finaliza o processo sem prosseguir para as próximas etapas. É obrigatório informar o motivo do encerramento.',
            'titulo_anterior' => 'Encerrado',
            'descricao_anterior' => 'O processo foi encerrado sem prosseguir para as próximas etapas. Informe o motivo do encerramento no registro.',
        ],
    ];

    public function up(): void
    {
        $this->atualizarTextos('titulo', 'descricao');

        DB::table('ajuda_acoes_requerimentos')
            ->where('chave', 'atender')
            ->delete();
    }

    public function down(): void
    {
        $this->atualizarTextos('titulo_anterior', 'descricao_anterior');

        $agora = now();
        DB::table('ajuda_acoes_requerimentos')->insert([
            'chave' => 'atender',
            'titulo' => 'Atender requerimento',
            'descricao' => 'Atualiza o status para a próxima etapa permitida. Conforme o status escolhido, permite registrar justificativa, solicitar documentos complementares e anexar documentos ou pareceres. A alteração fica no histórico e pode notificar o solicitante.',
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);
    }

    private function atualizarTextos(string $campoTitulo, string $campoDescricao): void
    {
        foreach (self::AJUDAS_STATUS as $ajuda) {
            DB::table('ajuda_acoes_requerimentos')
                ->where('chave', $ajuda['chave'])
                ->update([
                    'titulo' => $ajuda[$campoTitulo],
                    'descricao' => $ajuda[$campoDescricao],
                    'updated_at' => now(),
                ]);
        }
    }
};
