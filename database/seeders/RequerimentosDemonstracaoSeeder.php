<?php

namespace Database\Seeders;

use App\Models\AssuntoRequerimento;
use App\Models\DocumentoRequerimento;
use App\Models\Empreendimento;
use App\Models\HistoricoRequerimento;
use App\Models\Requerimento;
use App\Models\Setor;
use App\Models\Usuario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RequerimentosDemonstracaoSeeder extends Seeder
{
    public function run(): void
    {
        $setor = Setor::query()->where('setor_sigla', 'SECAMB')->firstOrFail();
        $cidadaos = [
            Usuario::query()->where('email', 'joao.silva@cidadao.test')->firstOrFail(),
            Usuario::query()->where('email', 'empresa.teste@pj.test')->firstOrFail(),
        ];
        $servidor = Usuario::query()->where('email', 'tecnico@secamb.test')->firstOrFail();
        $tecnicos = collect([
            [
                'email' => 'tecnico.demo.01@secamb.test',
                'nome' => 'Técnico Ambiental de Demonstração 01',
                'cpf' => '333.333.333-33',
            ],
            [
                'email' => 'tecnico.demo.02@secamb.test',
                'nome' => 'Técnica Ambiental de Demonstração 02',
                'cpf' => '444.444.444-44',
            ],
            [
                'email' => 'tecnico.demo.03@secamb.test',
                'nome' => 'Engenheiro Ambiental de Demonstração 03',
                'cpf' => '555.555.555-55',
            ],
        ])->map(fn (array $tecnico) => Usuario::query()->updateOrCreate(
            ['email' => $tecnico['email']],
            [
                'nome' => $tecnico['nome'],
                'cpf' => $tecnico['cpf'],
                'tipo_registro' => 'fisica',
                'password' => Hash::make('secamb123'),
                'role' => 'cidadao',
                'ativo' => true,
            ]
        ));
        $assuntos = AssuntoRequerimento::query()
            ->where('setor_id', $setor->id)
            ->get()
            ->keyBy('ordem');

        $exemplos = [
            ['ordem' => 1, 'sigla' => 'LP', 'status' => Requerimento::STATUS_PROTOCOLADO, 'tecnicos' => 1],
            ['ordem' => 2, 'sigla' => 'LI', 'status' => Requerimento::STATUS_EM_ANALISE, 'tecnicos' => 2],
            ['ordem' => 3, 'sigla' => 'LO', 'status' => Requerimento::STATUS_EM_ANALISE_TECNICA, 'tecnicos' => 3],
            ['ordem' => 4, 'sigla' => 'LRA', 'status' => Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO, 'tecnicos' => 2],
            ['ordem' => 5, 'sigla' => 'AA', 'status' => Requerimento::STATUS_AGUARDANDO_VISTORIA, 'tecnicos' => 2],
            ['ordem' => 6, 'sigla' => 'DLA', 'status' => Requerimento::STATUS_VISTORIA_CONCLUIDA, 'tecnicos' => 1],
            ['ordem' => 7, 'sigla' => 'LU', 'status' => Requerimento::STATUS_ANALISE_CONCLUIDA, 'tecnicos' => 3],
            ['ordem' => 8, 'sigla' => 'RLO', 'status' => Requerimento::STATUS_DEFERIDO, 'tecnicos' => 2],
            ['ordem' => 9, 'sigla' => 'LA', 'status' => Requerimento::STATUS_LICENCA_EMITIDA, 'tecnicos' => 3],
            ['ordem' => 10, 'sigla' => 'RC', 'status' => Requerimento::STATUS_INDEFERIDO, 'tecnicos' => 1],
            ['ordem' => 11, 'sigla' => 'TLA', 'status' => Requerimento::STATUS_ENCERRADO, 'tecnicos' => 1],
            ['ordem' => 12, 'sigla' => 'PPV', 'status' => Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO, 'tecnicos' => 2],
        ];
        $fluxosStatus = [
            Requerimento::STATUS_PROTOCOLADO => [
                Requerimento::STATUS_PROTOCOLADO,
            ],
            Requerimento::STATUS_EM_ANALISE => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
            ],
            Requerimento::STATUS_EM_ANALISE_TECNICA => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
            ],
            Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
            ],
            Requerimento::STATUS_AGUARDANDO_VISTORIA => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_ANALISE_CONCLUIDA,
                Requerimento::STATUS_AGUARDANDO_VISTORIA,
            ],
            Requerimento::STATUS_VISTORIA_CONCLUIDA => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_ANALISE_CONCLUIDA,
                Requerimento::STATUS_AGUARDANDO_VISTORIA,
                Requerimento::STATUS_VISTORIA_CONCLUIDA,
            ],
            Requerimento::STATUS_ANALISE_CONCLUIDA => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_ANALISE_CONCLUIDA,
            ],
            Requerimento::STATUS_DEFERIDO => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_ANALISE_CONCLUIDA,
                Requerimento::STATUS_DEFERIDO,
            ],
            Requerimento::STATUS_LICENCA_EMITIDA => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_ANALISE_CONCLUIDA,
                Requerimento::STATUS_DEFERIDO,
                Requerimento::STATUS_LICENCA_EMITIDA,
            ],
            Requerimento::STATUS_INDEFERIDO => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_EM_ANALISE_TECNICA,
                Requerimento::STATUS_ANALISE_CONCLUIDA,
                Requerimento::STATUS_INDEFERIDO,
            ],
            Requerimento::STATUS_ENCERRADO => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_ENCERRADO,
            ],
            Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO => [
                Requerimento::STATUS_PROTOCOLADO,
                Requerimento::STATUS_EM_ANALISE,
                Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
                Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO,
            ],
        ];
        $agora = now();

        foreach ($exemplos as $indice => $exemplo) {
            $assunto = $assuntos->get($exemplo['ordem']);
            if (!$assunto) {
                throw new RuntimeException("O assunto de demonstração de ordem {$exemplo['ordem']} não foi encontrado.");
            }

            $cidadao = $cidadaos[$indice % count($cidadaos)];
            $numeroProtocolo = sprintf('DEMO-SECAMB-%03d', $indice + 1);
            $fluxo = $fluxosStatus[$exemplo['status']];
            $datasEtapas = [];

            foreach ($fluxo as $etapa => $statusEtapa) {
                $diasAtras = $exemplo['status'] === Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO
                    ? [132, 131, 130, 10][$etapa]
                    : 45 + $indice - ($etapa * 2);
                $datasEtapas[] = $agora->copy()->subDays($diasAtras);
            }

            $indiceDevolucao = array_search(
                Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
                $fluxo,
                true
            );
            $dataDevolucao = in_array($exemplo['status'], [
                Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
                Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO,
            ], true) && $indiceDevolucao !== false
                ? $datasEtapas[$indiceDevolucao]
                : null;

            $nomeEmpreendimento = sprintf(
                'Empreendimento DEMO %s %02d',
                $exemplo['sigla'],
                $indice + 1
            );
            $empreendimento = Empreendimento::query()->firstOrNew([
                'nome' => $nomeEmpreendimento,
            ]);
            $empreendimento->fill([
                'usuario_id' => $cidadao->id,
                'tipo_atividade' => "Atividade fictícia para {$assunto->descricao}.",
                'endereco' => sprintf('Estrada de demonstração, km %d', $indice + 1),
                'bairro' => 'Zona rural de demonstração',
                'cidade' => 'Seabra',
                'estado' => 'BA',
                'contato_nome' => $cidadao->nome,
                'contato_email' => $cidadao->email,
                'ativo' => true,
            ]);
            $empreendimento->saveQuietly();
            $empreendimento->representantes()->sync([
                $cidadao->id => [
                    'termo_aceito' => true,
                    'termo_aceito_em' => $agora,
                    'status' => 'ativo',
                ],
            ]);

            $tecnicosRelacionados = $tecnicos->take($exemplo['tecnicos']);
            $empreendimento->tecnicos()->sync($tecnicosRelacionados->pluck('id')->all());

            $requerimento = Requerimento::query()->firstOrNew(['numero_protocolo' => $numeroProtocolo]);
            $requerimento->fill([
                'usuario_id' => $cidadao->id,
                'protocolado_por_id' => $cidadao->id,
                'empreendimento_id' => $empreendimento->id,
                'setor_id' => $setor->id,
                'tecnico_responsavel_id' => $servidor->id,
                'assunto_requerimento_id' => $assunto->id,
                'objetoDoRequerimento' => $assunto->descricao,
                'tipo_processo' => $exemplo['sigla'],
                'descricao' => "Requerimento de demonstração para {$assunto->descricao}.",
                'motivo' => 'Dados fictícios para testes de desenvolvimento.',
                'status' => $exemplo['status'],
                'data_devolucao' => $dataDevolucao,
            ]);
            $requerimento->created_at = $datasEtapas[0];
            $requerimento->updated_at = $datasEtapas[count($datasEtapas) - 1];
            $requerimento->saveQuietly();

            HistoricoRequerimento::query()
                ->where('requerimento_id', $requerimento->id)
                ->delete();

            $historicoAtual = null;
            foreach ($fluxo as $etapa => $statusEtapa) {
                $solicitaComplementacao = $statusEtapa === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO;
                $recebeuComplementacao = $etapa > 0
                    && $fluxo[$etapa - 1] === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO
                    && $statusEtapa === Requerimento::STATUS_EM_ANALISE;
                $eventoDoCidadao = $statusEtapa === Requerimento::STATUS_PROTOCOLADO
                    || $recebeuComplementacao;
                $observacao = match (true) {
                    $statusEtapa === Requerimento::STATUS_PROTOCOLADO =>
                        'Requerimento protocolado pelo cidadão.',
                    $solicitaComplementacao =>
                        'Envie o relatório ambiental atualizado para continuar a análise.',
                    $recebeuComplementacao =>
                        'O solicitante enviou o documento corrigido; a análise foi retomada.',
                    $statusEtapa === Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO =>
                        'Prazo de complementação esgotado; processo arquivado.',
                    default => 'Etapa de demonstração registrada pelo setor.',
                };
                $historico = new HistoricoRequerimento([
                    'requerimento_id' => $requerimento->id,
                    'user_id' => $eventoDoCidadao ? $cidadao->id : $servidor->id,
                    'setor_id' => $eventoDoCidadao ? null : $setor->id,
                    'status' => $statusEtapa,
                    'tipo_evento' => HistoricoRequerimento::TIPO_EVENTO_TRAMITACAO,
                    'observacao' => $observacao,
                    'solicita_novo_documento' => $solicitaComplementacao,
                    'nome_documento_solicitado' => $solicitaComplementacao
                        ? 'Relatório ambiental atualizado'
                        : null,
                ]);
                $historico->created_at = $datasEtapas[$etapa];
                $historico->updated_at = $datasEtapas[$etapa];
                $historico->save();
                $historicoAtual = $historico;

                if ($recebeuComplementacao) {
                    $nomeCorrecao = 'Relatório ambiental corrigido';
                    $arquivoCorrecao = sprintf('DEMO-SECAMB-%03d-complementacao.pdf', $indice + 1);
                    $this->salvarDocumentoDemonstracao(
                        $requerimento,
                        $historico,
                        $cidadao,
                        $assunto,
                        $nomeCorrecao,
                        $arquivoCorrecao,
                        $statusEtapa
                    );
                }
            }

            $nomeDocumento = $requerimento->status === Requerimento::STATUS_LICENCA_EMITIDA
                ? 'Licença ambiental de demonstração'
                : "Documento de demonstração {$exemplo['sigla']}";
            $nomeArquivo = sprintf('DEMO-SECAMB-%03d-%s.pdf', $indice + 1, strtolower($exemplo['sigla']));
            $this->salvarDocumentoDemonstracao(
                $requerimento,
                $historicoAtual,
                $servidor,
                $assunto,
                $nomeDocumento,
                $nomeArquivo,
                $requerimento->status
            );
        }
    }

    private function salvarDocumentoDemonstracao(
        Requerimento $requerimento,
        HistoricoRequerimento $historico,
        Usuario $usuario,
        AssuntoRequerimento $assunto,
        string $nomeDocumento,
        string $nomeArquivo,
        string $status
    ): void {
        $caminho = "documentos_requerimentos/{$requerimento->id}/{$nomeArquivo}";
        $disco = Storage::disk('local');

        if (!$disco->exists($caminho)) {
            $html = sprintf(
                '<html><head><meta charset="UTF-8"></head><body>'
                    . '<h1>%s</h1><p>Protocolo: %s</p><p>Tipo: %s</p><p>Status: %s</p>'
                    . '<p>Arquivo fictício gerado para testes de desenvolvimento. Sem validade legal.</p>'
                    . '</body></html>',
                e($nomeDocumento),
                e($requerimento->numero_protocolo),
                e($assunto->descricao),
                e($status)
            );
            $conteudoPdf = Pdf::loadHTML($html)->setPaper('a4')->output();

            if (!$disco->put($caminho, $conteudoPdf)) {
                throw new RuntimeException("Não foi possível salvar o documento de demonstração {$nomeArquivo}.");
            }
        }

        DocumentoRequerimento::query()->updateOrCreate(
            ['caminho' => $caminho],
            [
                'requerimento_id' => $requerimento->id,
                'historico_requerimento_id' => $historico->id,
                'user_id' => $usuario->id,
                'nome_documento' => $nomeDocumento,
                'nome_original' => $nomeArquivo,
                'extensao' => 'pdf',
                'mime_type' => 'application/pdf',
                'tamanho' => $disco->size($caminho),
            ]
        );
    }
}
