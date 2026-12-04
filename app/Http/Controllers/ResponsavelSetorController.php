<?php

namespace App\Http\Controllers;

use App\Models\Setor;
use App\Models\AssuntoRequerimento;
use App\Models\AjudaAcaoRequerimento;
use App\Models\Cargo;
use App\Models\ConfiguracaoSistema;
use App\Models\Requerimento;
use App\Models\HistoricoRequerimento;
use App\Models\Usuario;
use App\Services\AlertaCidadaoService;
use App\Services\DocumentoRequerimentoService;
use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ResponsavelSetorController extends Controller
{
    private function autorizarSetor(Setor $setor): void
    {
        if (!Auth::user()->ehResponsavelDoSetor($setor->id)) {
            abort(403, 'Você não possui permissão para acessar este setor.');
        }
    }

    private function autorizarPermissao(string $permissao): void
    {
        if (!Auth::user()->temPermissao($permissao)) {
            abort(403, 'Seu cargo não possui permissão para executar esta ação.');
        }
    }

    private function autorizarPermissaoStatus(string $statusDestino): void
    {
        if (!Cargo::usuarioPodeMoverParaStatus(Auth::user(), $statusDestino)) {
            abort(403, 'Seu cargo não possui permissão para mover o processo para "' . $statusDestino . '".');
        }
    }

    public function index(Request $request, $id)
    {
        $setor = Setor::findOrFail($id);

        $this->autorizarSetor($setor);

        $baseQuery = Requerimento::with(['usuario', 'empreendimento', 'assunto.setor'])
            ->where('setor_id', $setor->id);

        $totalAnalise = (clone $baseQuery)
            ->whereIn('status', Requerimento::STATUS_ANALISE_ATIVA)
            ->count();

        $totalConcluidos = (clone $baseQuery)
            ->whereIn('status', Requerimento::STATUS_TERMINAIS)
            ->count();

        $totalIndeferidos = (clone $baseQuery)
            ->where('status', Requerimento::STATUS_INDEFERIDO)
            ->count();

        $totalAberto = (clone $baseQuery)
            ->where('status', Requerimento::STATUS_PROTOCOLADO)
            ->count();

        $query = (clone $baseQuery)->latest();

        $solicitante = trim((string) ($request->input('solicitante') ?: $request->input('aluno')));
        if ($solicitante !== '') {
            $query->where(function ($q) use ($solicitante) {
                $q->where('numero_protocolo', 'LIKE', "%{$solicitante}%")
                  ->orWhereHas('usuario', function ($uq) use ($solicitante) {
                      $uq->where('nome', 'LIKE', "%{$solicitante}%")
                         ->orWhere('cpf', 'LIKE', "%{$solicitante}%")
                         ->orWhere('cnpj', 'LIKE', "%{$solicitante}%")
                         ->orWhere('email', 'LIKE', "%{$solicitante}%");
                  })
                  ->orWhereHas('empreendimento', function ($eq) use ($solicitante) {
                      $eq->where('nome', 'LIKE', "%{$solicitante}%")
                         ->orWhere('cnpj', 'LIKE', "%{$solicitante}%");
                  });
            });
        }

        $tipoPessoa = $request->input('tipo_pessoa') ?: $request->input('turma');
        if (!empty($tipoPessoa)) {
            $query->whereHas('usuario', function ($q) use ($tipoPessoa) {
                $q->where('tipo_registro', $tipoPessoa);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('data_inicio')) {
            $query->whereDate('created_at', '>=', $request->input('data_inicio'));
        }

        if ($request->filled('data_fim')) {
            $query->whereDate('created_at', '<=', $request->input('data_fim'));
        }

        $requerimentos = $query->paginate(15)->appends($request->query());
        $statusBanco = Requerimento::query()
            ->whereNotNull('status')
            ->distinct()
            ->pluck('status');
        $statusPresentes = $statusBanco->all();
        $statusFiltro = collect(Requerimento::STATUS_DISPONIVEIS)
            ->filter(fn ($status) => in_array($status, $statusPresentes, true))
            ->merge($statusBanco->reject(
                fn ($status) => in_array($status, Requerimento::STATUS_DISPONIVEIS, true)
            ))
            ->values();

        return view('setor.responsavel.dashboard', compact(
            'setor',
            'totalAnalise',
            'totalConcluidos',
            'totalIndeferidos',
            'totalAberto',
            'requerimentos',
            'statusFiltro'
        ));
    }

    public function show(Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        // Carrega o usuário, endereço, assunto, empreendimento e os históricos (linha do tempo com documentos)
        $requerimento->load([
            'usuario.endereco',
            'protocoladoPor',
            'tecnicoResponsavel.cargo',
            'assunto',
            'requerimentoOrigem',
            'historicos.usuario',
            'historicos.setor',
            'historicos.documentos',
            'setorRetorno',
            'empreendimento.tecnicos:id,nome,email,cpf,celular,tipo_registro',
        ]);
        $setoresDestino = Setor::query()
            ->with(['assuntosAtivos' => function ($q) {
                $q->orderBy('ordem');
            }])
            ->where('ativo', true)
            ->where('id', '!=', $setor->id)
            ->whereHas('responsaveis')
            ->orderBy('setor_nome')
            ->get();

        $catalogoSetoresDestino = $setoresDestino->mapWithKeys(function ($s) {
            return [
                $s->id => $s->assuntosAtivos->map(function ($a) {
                    return [
                        'id'         => $a->id,
                        'descricao'  => $a->descricao,
                        'observacao' => $a->observacao,
                    ];
                })->values()->all(),
            ];
        })->all();

        $ajudasAcoes = AjudaAcaoRequerimento::query()->get()->keyBy('chave');
        $configSistema = ConfiguracaoSistema::atual();
        $servidoresSetor = $setor->responsaveis()
            ->with('cargo')
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();

        return view('setor.requerimentos.show', compact(
            'setor',
            'requerimento',
            'setoresDestino',
            'catalogoSetoresDestino',
            'ajudasAcoes',
            'configSistema',
            'servidoresSetor'
        ));
    }

    public function atualizarStatus(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        $validated = $request->validate([
            'status'     => ['required', 'string', Rule::in($requerimento->proximosStatusPossiveis())],
            'observacao' => [
                Rule::requiredIf(fn () => in_array($request->input('status'), [
                    Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
                    Requerimento::STATUS_INDEFERIDO,
                    Requerimento::STATUS_ENCERRADO,
                ], true)),
                'nullable',
                'string',
                'max:10000',
            ],
            'nome_documento_solicitado' => [
                Rule::requiredIf(fn () => $request->input('status') === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO),
                'nullable',
                'string',
                'max:255',
            ],
            'arquivos'   => [
                Rule::requiredIf(fn () => $request->input('status') === Requerimento::STATUS_LICENCA_EMITIDA),
                'nullable',
                'array',
                'min:1',
            ],
            'arquivos.*' => 'required|file|max:51200',
            'licenca_numero' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('requerimentos', 'licenca_numero')->ignore($requerimento->id),
            ],
            'licenca_validade' => ['nullable', 'date'],
            'prazo_dias' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $this->autorizarPermissaoStatus($validated['status']);

        $configSistema = ConfiguracaoSistema::atual();
        if (
            $configSistema->isHierarquico()
            && $configSistema->bloquear_autohomologacao
            && !Auth::user()->isAdmin()
            && (int) $requerimento->tecnico_responsavel_id === (int) Auth::id()
            && in_array($validated['status'], [
                Requerimento::STATUS_DEFERIDO,
                Requerimento::STATUS_INDEFERIDO,
                Requerimento::STATUS_LICENCA_EMITIDA,
            ], true)
        ) {
            abort(403, 'Segregação de função ativa: o técnico responsável pela análise não pode proferir a decisão ou emitir a licença deste processo.');
        }

        $solicitaNovoDocumento = $validated['status'] === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO;
        $nomeDocumentoSolicitado = $solicitaNovoDocumento
            ? $validated['nome_documento_solicitado']
            : null;
        $prazoDocumentoDias = $solicitaNovoDocumento
            ? (int) ($validated['prazo_dias'] ?? $configSistema->prazo_padrao_complementacao_dias ?: Requerimento::DIAS_LIMITE_COMPLEMENTACAO)
            : null;
        $prazoDocumentoLimite = $solicitaNovoDocumento && $prazoDocumentoDias
            ? now()->addDays($prazoDocumentoDias)
            : null;
        $observacaoHistorico = trim((string) ($validated['observacao'] ?? '')) ?: null;
        $mensagemNotificacao = $observacaoHistorico
            ?? "O status do requerimento foi atualizado para {$validated['status']}.";

        $novoHistorico = DB::transaction(function () use (
            $requerimento,
            $setor,
            $validated,
            $observacaoHistorico,
            $solicitaNovoDocumento,
            $nomeDocumentoSolicitado,
            $prazoDocumentoDias,
            $prazoDocumentoLimite
        ) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);

            if ((int) $atual->setor_id !== (int) $setor->id) {
                abort(404);
            }
            if (!in_array($validated['status'], $atual->proximosStatusPossiveis(), true)) {
                abort(409, 'O status do processo mudou. Atualize a página e tente novamente.');
            }

            $dadosAtualizacao = [
                'status' => $validated['status'],
                'data_devolucao' => $validated['status'] === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO ? now() : null,
                'setor_retorno_id' => in_array($validated['status'], Requerimento::STATUS_TERMINAIS, true)
                    ? null
                    : $atual->setor_retorno_id,
            ];

            if ($validated['status'] === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO) {
                $dadosAtualizacao['data_ciencia_complementacao'] = null;
                $dadosAtualizacao['prazo_prorrogado_dias'] = 0;
                $dadosAtualizacao['prazo_complementacao_limite'] = $prazoDocumentoLimite;
                $dadosAtualizacao['motivo_prorrogacao'] = null;
            } else {
                $dadosAtualizacao['prazo_complementacao_limite'] = null;
            }

            if ($validated['status'] === Requerimento::STATUS_INDEFERIDO) {
                $dadosAtualizacao['data_ciencia_indeferimento'] = null;
                $dadosAtualizacao['prazo_recurso_ate'] = now()->addDays(Requerimento::DIAS_PRAZO_RECURSO);
            }

            if ($validated['status'] === Requerimento::STATUS_LICENCA_EMITIDA) {
                $numeroLicenca = trim((string) ($validated['licenca_numero'] ?? ''))
                    ?: ($atual->licenca_numero ?: $atual->gerarProximoNumeroLicenca());
                $dadosAtualizacao['licenca_numero'] = $numeroLicenca;
                $dadosAtualizacao['licenca_emitida_em'] = $atual->licenca_emitida_em ?? now();
                $dadosAtualizacao['licenca_validade'] = !empty($validated['licenca_validade'])
                    ? $validated['licenca_validade']
                    : ($atual->licenca_validade ?? now()->addYears(2)->toDateString());
                $dadosAtualizacao['codigo_verificacao'] = $atual->codigo_verificacao ?: Requerimento::gerarCodigoVerificacaoUnico();
            }

            $atual->update($dadosAtualizacao);

            return HistoricoRequerimento::create([
                'requerimento_id'           => $atual->id,
                'user_id'                   => Auth::id() ?? $atual->usuario_id,
                'setor_id'                  => $setor->id,
                'status'                    => $atual->status,
                'observacao'                => $observacaoHistorico,
                'solicita_novo_documento'   => $solicitaNovoDocumento,
                'nome_documento_solicitado' => $nomeDocumentoSolicitado,
                'prazo_dias'                => $prazoDocumentoDias,
                'prazo_limite'              => $prazoDocumentoLimite,
            ]);
        });
        $requerimento->refresh();

        // Salva arquivos anexados pelo servidor vinculados ao histórico
        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos) && $novoHistorico) {
            $tituloDocumento = $validated['status'] === Requerimento::STATUS_LICENCA_EMITIDA
                ? 'Licença ambiental emitida'
                : 'Documento do setor';

            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $novoHistorico,
                arquivos: is_array($arquivos) ? $arquivos : [$arquivos],
                usuario: auth()->user(),
                titulo: $tituloDocumento
            );
        }

        $alertaService = app(AlertaCidadaoService::class);
        if ($solicitaNovoDocumento) {
            $alertaService->dispararPorGatilho('complementacao_solicitada', $requerimento, [
                'documento' => $nomeDocumentoSolicitado,
                'prazo_final' => $prazoDocumentoLimite?->format('d/m/Y') ?? '—',
                'dias_restantes' => (string) $prazoDocumentoDias,
                'observacao' => $observacaoHistorico,
            ]);
        }
        $alertaService->dispararPorGatilho('status_alterado', $requerimento, [
            'observacao' => $observacaoHistorico,
        ]);

        Auditoria::registrar('Status do requerimento atualizado', $requerimento, [
            'status' => $validated['status'],
            'setor' => $setor->setor_sigla,
            'licenca_numero' => $requerimento->licenca_numero,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Status do requerimento atualizado para "' . $requerimento->status . '" com sucesso!');
    }

    public function anexarDocumento(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('processo.analisar');

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        $validated = $request->validate([
            'titulo_documento' => 'nullable|string|max:255',
            'observacao' => 'nullable|string|max:10000',
            'arquivos' => 'required|array|min:1|max:10',
            'arquivos.*' => 'required|file|max:51200',
        ]);

        $historico = DB::transaction(function () use ($setor, $requerimento, $validated) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);

            if ((int) $atual->setor_id !== (int) $setor->id) {
                abort(409, 'Este requerimento mudou de setor.');
            }
            if ($atual->isTerminal()) {
                abort(409, 'Não é possível anexar documentos a processos finalizados.');
            }

            if (($atual->status ?: Requerimento::STATUS_PROTOCOLADO) === Requerimento::STATUS_PROTOCOLADO) {
                abort(409, 'Documentos podem ser anexados após o início da análise do processo.');
            }

            return HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => Auth::id(),
                'setor_id' => $setor->id,
                'status' => $atual->status ?: Requerimento::STATUS_PROTOCOLADO,
                'tipo_evento' => HistoricoRequerimento::TIPO_EVENTO_DOCUMENTO_ANEXADO,
                'observacao' => trim((string) ($validated['observacao'] ?? '')) ?: null,
            ]);
        });

        app(DocumentoRequerimentoService::class)->salvarArquivos(
            requerimento: $requerimento,
            historico: $historico,
            arquivos: $request->file('arquivos'),
            usuario: Auth::user(),
            titulo: $validated['titulo_documento'] ?? 'Documento do setor'
        );

        Auditoria::registrar('Documento juntado ao processo', $requerimento, [
            'status' => $historico->status,
            'setor' => $setor->setor_sigla,
            'documentos' => count($request->file('arquivos')),
        ]);

        return redirect()
            ->route('setor.requerimentos.show', [$setor->id, $requerimento->id])
            ->with('success', 'Documento juntado ao processo. O status foi mantido.');
    }

    public function encaminhar(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('processo.encaminhar');

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }
        if ($requerimento->isTerminal()) {
            abort(409, 'Processos encerrados não podem ser encaminhados.');
        }

        $validated = $request->validate([
            'setor_destino_id'    => ['required', 'integer', Rule::exists('setores', 'id')->where('ativo', true)],
            'assunto_destino_id'  => ['nullable', 'integer', Rule::exists('assuntos_requerimentos', 'id')->where('ativo', true)],
            'tipo_encaminhamento' => ['nullable', 'string', 'in:transferencia,despacho'],
            'observacao'          => 'required|string|max:10000',
            'arquivos'            => 'nullable|array',
            'arquivos.*'          => 'nullable|file|max:51200',
        ]);

        $tipoEncaminhamento = $validated['tipo_encaminhamento'] ?? 'transferencia';

        $destino = Setor::query()
            ->where('ativo', true)
            ->whereHas('responsaveis')
            ->find($validated['setor_destino_id']);

        if (!$destino || (int) $destino->id === (int) $setor->id) {
            return back()->withErrors(['setor_destino_id' => 'Selecione outro setor ativo com responsáveis.']);
        }

        $assuntoDestino = !empty($validated['assunto_destino_id'])
            ? AssuntoRequerimento::where('setor_id', $destino->id)->where('ativo', true)->find($validated['assunto_destino_id'])
            : null;

        $historico = DB::transaction(function () use ($setor, $destino, $requerimento, $validated, $assuntoDestino, $tipoEncaminhamento) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);
            if ((int) $atual->setor_id !== (int) $setor->id) {
                abort(409, 'Este requerimento já foi encaminhado ou mudou de setor.');
            }
            if ($atual->isTerminal()) {
                abort(409, 'Processos encerrados não podem ser encaminhados.');
            }

            if ($tipoEncaminhamento === 'despacho') {
                $atual->update([
                    'setor_id' => $destino->id,
                    'setor_retorno_id' => $setor->id,
                    'status' => Requerimento::STATUS_EM_ANALISE,
                    'data_devolucao' => null,
                ]);
                $orientacaoTexto = "Despacho de {$setor->setor_sigla} para {$destino->setor_sigla}.";
            } else {
                // Transferência direta/definitiva entre setores
                $atual->update([
                    'setor_id' => $destino->id,
                    'setor_retorno_id' => null,
                    'status' => Requerimento::STATUS_EM_ANALISE,
                    'data_devolucao' => null,
                ]);
                $orientacaoTexto = "Encaminhado de {$setor->setor_sigla} para {$destino->setor_sigla}.";
            }

            if ($assuntoDestino) {
                $orientacaoTexto .= "\n[Serviço Solicitado: {$assuntoDestino->descricao}]";
            }
            $orientacaoTexto .= "\n{$validated['observacao']}";

            return HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => Auth::id(),
                'setor_id' => $setor->id,
                'status' => $atual->status,
                'observacao' => $orientacaoTexto,
            ]);
        });

        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos)) {
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $historico,
                arquivos: $arquivos,
                usuario: Auth::user(),
                titulo: $tipoEncaminhamento === 'despacho' ? 'Documento de despacho' : 'Documento de encaminhamento'
            );
        }

        $msgSucesso = $tipoEncaminhamento === 'despacho'
            ? 'Requerimento encaminhado para despacho em ' . $destino->setor_nome . '.'
            : 'Requerimento transferido para ' . $destino->setor_nome . ' com sucesso.';

        return redirect()
            ->route('setor.responsavel.dashboard', $setor->id)
            ->with('success', $msgSucesso);
    }

    public function responderEncaminhamento(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('processo.encaminhar');

        if ((int) $requerimento->setor_id !== (int) $setor->id || !$requerimento->setor_retorno_id) {
            abort(404);
        }
        if ($requerimento->isTerminal()) {
            abort(409, 'Processos encerrados não podem receber respostas de encaminhamento.');
        }

        $validated = $request->validate([
            'observacao' => 'required|string|max:10000',
            'arquivos' => 'nullable|array',
            'arquivos.*' => 'nullable|file|max:51200',
        ]);

        [$setorOrigem, $historico] = DB::transaction(function () use ($setor, $requerimento, $validated) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);
            if ((int) $atual->setor_id !== (int) $setor->id || !$atual->setor_retorno_id) {
                abort(409, 'Este requerimento já foi devolvido ou mudou de setor.');
            }
            if ($atual->isTerminal()) {
                abort(409, 'Processos encerrados não podem receber respostas de encaminhamento.');
            }

            $setorOrigem = Setor::findOrFail($atual->setor_retorno_id);
            $atual->update([
                'setor_id' => $setorOrigem->id,
                'setor_retorno_id' => null,
            ]);

            $historico = HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => Auth::id(),
                'setor_id' => $setor->id,
                'status' => $atual->status,
                'observacao' => "Resposta de {$setor->setor_sigla} para {$setorOrigem->setor_sigla}.\n{$validated['observacao']}",
            ]);

            return [$setorOrigem, $historico];
        });

        $arquivos = $request->file('arquivos', []);
        if (!empty($arquivos)) {
            app(DocumentoRequerimentoService::class)->salvarArquivos(
                requerimento: $requerimento,
                historico: $historico,
                arquivos: $arquivos,
                usuario: Auth::user(),
                titulo: 'Resposta do setor'
            );
        }

        Auditoria::registrar('Resposta de encaminhamento registrada', $requerimento, [
            'setor_origem' => $setor->setor_sigla,
            'setor_destino' => $setorOrigem->setor_sigla,
        ]);

        return redirect()
            ->route('setor.responsavel.dashboard', $setor->id)
            ->with('success', 'Resposta registrada e requerimento devolvido para ' . $setorOrigem->setor_nome . '.');
    }

    public function prorrogarComplementacao(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('processo.prorrogar');

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        if ($requerimento->status !== Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO) {
            abort(409, 'Somente processos aguardando complementação podem ter o prazo prorrogado.');
        }

        $validated = $request->validate([
            'dias_adicionais' => 'required|integer|min:1|max:180',
            'motivo_prorrogacao' => 'required|string|max:2000',
        ]);

        DB::transaction(function () use ($requerimento, $setor, $validated) {
            $atual = Requerimento::query()->lockForUpdate()->findOrFail($requerimento->id);
            if ($atual->status !== Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO) {
                abort(409, 'O status do processo mudou.');
            }

            $novoTotal = (int) $atual->prazo_prorrogado_dias + (int) $validated['dias_adicionais'];
            $novoLimite = $atual->prazo_complementacao_limite
                ? $atual->prazo_complementacao_limite->copy()->addDays((int) $validated['dias_adicionais'])
                : null;

            $atual->update([
                'prazo_prorrogado_dias' => $novoTotal,
                'prazo_complementacao_limite' => $novoLimite,
                'motivo_prorrogacao' => trim($validated['motivo_prorrogacao']),
            ]);

            $limite = $atual->prazoLimiteComplementacao()?->format('d/m/Y') ?? '—';

            HistoricoRequerimento::create([
                'requerimento_id' => $atual->id,
                'user_id' => Auth::id(),
                'setor_id' => $setor->id,
                'status' => $atual->status,
                'observacao' => "Prazo de complementação prorrogado em +{$validated['dias_adicionais']} dia(s) (novo limite: {$limite}).\nJustificativa: {$validated['motivo_prorrogacao']}",
            ]);
        });

        $requerimento->refresh();
        $requerimento->notificarPartes(
            mensagem: "O prazo para complementação foi prorrogado em {$validated['dias_adicionais']} dia(s). Justificativa: {$validated['motivo_prorrogacao']}",
            remetente: 'setor'
        );

        app(AlertaCidadaoService::class)->dispararPorGatilho('prazo_editado', $requerimento, [
            'prazo_final' => $requerimento->prazoLimiteComplementacao()?->format('d/m/Y') ?? '—',
        ]);

        Auditoria::registrar('Prazo de complementação prorrogado', $requerimento, [
            'dias_adicionais' => (int) $validated['dias_adicionais'],
            'total_prorrogado_dias' => $requerimento->prazo_prorrogado_dias,
            'setor' => $setor->setor_sigla,
        ]);

        return redirect()
            ->route('setor.requerimentos.show', [$setor->id, $requerimento->id])
            ->with('success', "Prazo prorrogado em +{$validated['dias_adicionais']} dia(s).");
    }

    public function editarPrazoDocumento(
        Request $request,
        Setor $setor,
        Requerimento $requerimento,
        HistoricoRequerimento $historico
    ) {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('processo.prorrogar');

        if (
            (int) $requerimento->setor_id !== (int) $setor->id
            || (int) $historico->requerimento_id !== (int) $requerimento->id
            || !$historico->solicita_novo_documento
        ) {
            abort(404);
        }

        $validated = $request->validate([
            'prazo_dias' => 'nullable|integer|min:1|max:365|required_without:prazo_limite',
            'prazo_limite' => 'nullable|date|required_without:prazo_dias',
            'motivo_edicao' => 'nullable|string|max:1000',
        ]);

        $novaDataLimite = !empty($validated['prazo_limite'])
            ? Carbon::parse($validated['prazo_limite'])->endOfDay()
            : ($historico->created_at ?? now())->copy()->addDays((int) $validated['prazo_dias']);

        $novosDias = !empty($validated['prazo_dias'])
            ? (int) $validated['prazo_dias']
            : max(1, (int) ($historico->created_at ?? now())->startOfDay()->diffInDays($novaDataLimite->copy()->startOfDay(), false));

        DB::transaction(function () use ($requerimento, $historico, $setor, $novaDataLimite, $novosDias, $validated) {
            $historico->update([
                'prazo_dias' => $novosDias,
                'prazo_limite' => $novaDataLimite,
            ]);

            $ultimaSolicitacao = $requerimento->historicos()
                ->where('solicita_novo_documento', true)
                ->reorder()
                ->latest('id')
                ->first();

            if (
                $requerimento->status === Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO
                && $ultimaSolicitacao
                && (int) $ultimaSolicitacao->id === (int) $historico->id
            ) {
                $requerimento->update([
                    'prazo_complementacao_limite' => $novaDataLimite,
                    'prazo_prorrogado_dias' => 0,
                ]);
            }

            $motivoTxt = !empty($validated['motivo_edicao']) ? "\nMotivo: " . trim($validated['motivo_edicao']) : '';
            HistoricoRequerimento::create([
                'requerimento_id' => $requerimento->id,
                'user_id' => Auth::id(),
                'setor_id' => $setor->id,
                'status' => $requerimento->status,
                'observacao' => "Prazo do documento \"{$historico->nome_documento_solicitado}\" definido para {$novaDataLimite->format('d/m/Y')} ({$novosDias} dia(s)).{$motivoTxt}",
            ]);
        });

        $requerimento->refresh();
        app(AlertaCidadaoService::class)->dispararPorGatilho('prazo_editado', $requerimento, [
            'documento' => $historico->nome_documento_solicitado ?? 'Documento solicitado',
            'prazo_final' => $novaDataLimite->format('d/m/Y'),
        ]);

        Auditoria::registrar('Prazo específico de documento editado', $requerimento, [
            'historico_id' => $historico->id,
            'documento' => $historico->nome_documento_solicitado,
            'prazo_dias' => $novosDias,
            'prazo_limite' => $novaDataLimite->toDateString(),
        ]);

        return redirect()
            ->route('setor.requerimentos.show', [$setor->id, $requerimento->id])
            ->with('success', "Prazo do documento \"{$historico->nome_documento_solicitado}\" atualizado para {$novaDataLimite->format('d/m/Y')}.");
    }

    public function atribuirTecnico(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        $config = ConfiguracaoSistema::atual();
        $tecnicoId = $request->input('tecnico_responsavel_id');
        $autoAtribuicaoEnxuta = !$config->isHierarquico() && (int) $tecnicoId === (int) Auth::id();

        if (!$autoAtribuicaoEnxuta) {
            $this->autorizarPermissao('processo.distribuir');
        }

        $validated = $request->validate([
            'tecnico_responsavel_id' => 'nullable|integer|exists:usuarios,id',
            'motivo_redistribuicao' => 'nullable|string|max:1000',
        ]);

        $novoTecnico = null;
        if (!empty($validated['tecnico_responsavel_id'])) {
            $novoTecnico = Usuario::findOrFail($validated['tecnico_responsavel_id']);
            if (!$novoTecnico->isServidor()) {
                return back()->withErrors(['tecnico_responsavel_id' => 'Selecione um servidor válido para assumir a análise.']);
            }
        }

        $requerimento->update([
            'tecnico_responsavel_id' => $novoTecnico?->id,
        ]);

        $texto = $novoTecnico
            ? "Processo atribuído/redistribuído para {$novoTecnico->nome}."
            : 'Atribuição de técnico removida (processo devolvido à fila do setor).';
        if (!empty($validated['motivo_redistribuicao'])) {
            $texto .= "\nMotivo: " . trim($validated['motivo_redistribuicao']);
        }

        HistoricoRequerimento::create([
            'requerimento_id' => $requerimento->id,
            'user_id' => Auth::id(),
            'setor_id' => $setor->id,
            'status' => $requerimento->status,
            'observacao' => $texto,
        ]);

        Auditoria::registrar('Técnico responsável pelo processo alterado', $requerimento, [
            'tecnico_responsavel_id' => $novoTecnico?->id,
            'tecnico_nome' => $novoTecnico?->nome,
            'setor' => $setor->setor_sigla,
        ]);

        return redirect()
            ->route('setor.requerimentos.show', [$setor->id, $requerimento->id])
            ->with('success', $novoTecnico ? "Processo atribuído a {$novoTecnico->nome}." : 'Processo devolvido à fila do setor.');
    }

    public function enviarAlertaManual(Request $request, Setor $setor, Requerimento $requerimento, AlertaCidadaoService $alertaService)
    {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('alerta.enviar');

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'mensagem' => 'required|string|max:3000',
            'severidade' => ['required', Rule::in(['info', 'aviso', 'urgente'])],
            'enviar_email' => 'nullable|boolean',
        ]);

        $alertaService->enviarAlertaManual(
            requerimento: $requerimento,
            titulo: trim($validated['titulo']),
            mensagem: trim($validated['mensagem']),
            severidade: $validated['severidade'],
            enviarEmail: $request->has('enviar_email')
        );

        Auditoria::registrar('Alerta manual enviado ao cidadão', $requerimento, [
            'titulo' => $validated['titulo'],
            'severidade' => $validated['severidade'],
            'setor' => $setor->setor_sigla,
        ]);

        return redirect()
            ->route('setor.requerimentos.show', [$setor->id, $requerimento->id])
            ->with('success', 'Alerta enviado ao cidadão com sucesso.');
    }

    public function registrarPublicacaoDom(Request $request, Setor $setor, Requerimento $requerimento)
    {
        $this->autorizarSetor($setor);
        $this->autorizarPermissao('dom.publicar');

        if ((int) $requerimento->setor_id !== (int) $setor->id) {
            abort(404);
        }

        $validated = $request->validate([
            'extrato_dom_publicado_em' => 'required|date',
            'extrato_dom_edicao' => 'required|string|max:80',
        ]);

        $requerimento->update($validated);

        Auditoria::registrar('Publicação no Diário Oficial registrada', $requerimento, [
            'edicao' => $validated['extrato_dom_edicao'],
            'data' => $validated['extrato_dom_publicado_em'],
            'setor' => $setor->setor_sigla,
        ]);

        return redirect()
            ->route('setor.requerimentos.show', [$setor->id, $requerimento->id])
            ->with('success', 'Registro de publicação no Diário Oficial salvo.');
    }
}
