<?php

namespace Database\Seeders;

use App\Models\RegraAlerta;
use App\Models\Requerimento;
use Illuminate\Database\Seeder;

class RegrasAlertasStatusSeeder extends Seeder
{
    public function run(): void
    {
        $definicoes = [
            Requerimento::STATUS_PROTOCOLADO => [
                'severidade' => 'info',
                'titulo' => 'Protocolo {protocolo} registrado',
                'mensagem' => 'Seu requerimento ({objeto}) foi protocolado com sucesso. Acompanhe o andamento pelo portal.',
            ],
            Requerimento::STATUS_EM_ANALISE => [
                'severidade' => 'info',
                'titulo' => 'Processo {protocolo} em análise',
                'mensagem' => 'O processo {protocolo} iniciou a fase de análise no setor responsável. Despacho: {observacao}',
            ],
            Requerimento::STATUS_EM_ANALISE_TECNICA => [
                'severidade' => 'info',
                'titulo' => 'Processo {protocolo} em análise técnica',
                'mensagem' => 'O processo {protocolo} está em análise técnica pela equipe ambiental. Despacho: {observacao}',
            ],
            Requerimento::STATUS_ANALISE_CONCLUIDA => [
                'severidade' => 'info',
                'titulo' => 'Análise técnica concluída — {protocolo}',
                'mensagem' => 'A análise técnica do processo {protocolo} foi concluída e segue para decisão. Despacho: {observacao}',
            ],
            Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => [
                'severidade' => 'urgente',
                'titulo' => 'Complementação solicitada — {protocolo}',
                'mensagem' => 'Foi solicitada complementação no processo {protocolo}. Prazo limite: {prazo_final}. Orientação: {observacao}',
            ],
            Requerimento::STATUS_AGUARDANDO_VISTORIA => [
                'severidade' => 'aviso',
                'titulo' => 'Vistoria agendada/solicitada — {protocolo}',
                'mensagem' => 'O processo {protocolo} aguarda vistoria técnica em campo. Observação: {observacao}',
            ],
            Requerimento::STATUS_VISTORIA_CONCLUIDA => [
                'severidade' => 'info',
                'titulo' => 'Vistoria concluída — {protocolo}',
                'mensagem' => 'A vistoria do processo {protocolo} foi concluída. Observação: {observacao}',
            ],
            Requerimento::STATUS_DEFERIDO => [
                'severidade' => 'info',
                'titulo' => 'Processo {protocolo} deferido',
                'mensagem' => 'Seu requerimento {protocolo} foi deferido pela Secretaria. Despacho: {observacao}',
            ],
            Requerimento::STATUS_LICENCA_EMITIDA => [
                'severidade' => 'info',
                'titulo' => 'Licença emitida — {protocolo}',
                'mensagem' => 'A licença ambiental {licenca} do processo {protocolo} foi emitida e já está disponível para acesso no portal.',
            ],
            Requerimento::STATUS_INDEFERIDO => [
                'severidade' => 'urgente',
                'titulo' => 'Processo {protocolo} indeferido',
                'mensagem' => 'O requerimento {protocolo} foi indeferido. Justificativa: {observacao}',
            ],
            Requerimento::STATUS_EM_RECURSO => [
                'severidade' => 'aviso',
                'titulo' => 'Recurso protocolado — {protocolo}',
                'mensagem' => 'O recurso administrativo do processo {protocolo} foi registrado e está em análise. Observação: {observacao}',
            ],
            Requerimento::STATUS_ENCERRADO => [
                'severidade' => 'aviso',
                'titulo' => 'Processo {protocolo} encerrado',
                'mensagem' => 'O processo {protocolo} foi encerrado. Motivo: {observacao}',
            ],
            Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO => [
                'severidade' => 'urgente',
                'titulo' => 'Processo {protocolo} arquivado por falta de complementação',
                'mensagem' => 'O processo {protocolo} foi arquivado automaticamente após o vencimento do prazo de complementação.',
            ],
        ];

        foreach (Requerimento::STATUS_DISPONIVEIS as $status) {
            $cfg = $definicoes[$status] ?? [
                'severidade' => 'info',
                'titulo' => "Atualização do processo {protocolo}: {$status}",
                'mensagem' => 'O status do processo {protocolo} foi atualizado para {status}. Despacho: {observacao}',
            ];

            $nome = "Mudança de status: {$status}";
            $existe = RegraAlerta::where('gatilho', 'status_alterado')
                ->where('nome', $nome)
                ->exists();

            if ($existe) {
                continue;
            }

            RegraAlerta::create([
                'nome' => $nome,
                'gatilho' => 'status_alterado',
                'status_alvo' => [$status],
                'dias_antecedencia' => null,
                'severidade' => $cfg['severidade'],
                'titulo_template' => $cfg['titulo'],
                'mensagem_template' => $cfg['mensagem'],
                'enviar_email' => true,
                'notificacao_interna' => true,
                'ativo' => true,
            ]);
        }
    }
}
