@php
    $usuarioLogado = auth()->user();
    $statusPossiveis = array_values(array_filter(
        $requerimento->proximosStatusPossiveis(),
        fn (string $status) => \App\Models\Cargo::usuarioPodeMoverParaStatus($usuarioLogado, $status)
    ));
    $processoFinalizado = $requerimento->isTerminal();
    $statusAntigo = old('status');
    $acoesStatusDiretas = [
        [
            'rotulo' => 'Emitir licença',
            'status' => \App\Models\Requerimento::STATUS_LICENCA_EMITIDA,
            'classe' => 'acao-botao-atender',
        ],
        [
            'rotulo' => 'Encerrar',
            'status' => \App\Models\Requerimento::STATUS_ENCERRADO,
            'classe' => 'acao-botao-critico',
        ],
    ];
    $statusDiretos = array_column($acoesStatusDiretas, 'status');
    $statusParaAtender = array_values(array_diff($statusPossiveis, $statusDiretos));
    $statusDiretoSelecionado = in_array($statusAntigo, $statusDiretos, true)
        ? $statusAntigo
        : '';
    $statusSelecionado = in_array($statusAntigo, $statusParaAtender, true)
        ? $statusAntigo
        : ($statusParaAtender[0] ?? '');
    $statusModalSelecionado = $statusDiretoSelecionado ?: $statusSelecionado;
    $rotuloStatusDiretoSelecionado = match ($statusDiretoSelecionado) {
        \App\Models\Requerimento::STATUS_LICENCA_EMITIDA => 'Emitir licença',
        \App\Models\Requerimento::STATUS_ENCERRADO => 'Encerrar',
        default => 'Atender requerimento',
    };
    $haAtalhoIndisponivel = count(array_diff($statusDiretos, $statusPossiveis)) > 0;
    $statusAtual = $requerimento->status ?: \App\Models\Requerimento::STATUS_PROTOCOLADO;
    $statusDecisaoFinal = in_array($statusAtual, [
        \App\Models\Requerimento::STATUS_DEFERIDO,
        \App\Models\Requerimento::STATUS_INDEFERIDO,
    ], true);
    $podeAnexarDocumento = !$processoFinalizado
        && !$statusDecisaoFinal
        && $statusAtual !== \App\Models\Requerimento::STATUS_PROTOCOLADO
        && $usuarioLogado->temPermissao('processo.analisar');
    $podeEncaminhar = !$processoFinalizado
        && !$statusDecisaoFinal
        && $usuarioLogado->temPermissao('processo.encaminhar');
    $podeResponderEncaminhamento = $podeEncaminhar && $requerimento->setor_retorno_id;
    $motivoAnexarDocumentoIndisponivel = match ($statusAtual) {
        \App\Models\Requerimento::STATUS_PROTOCOLADO => 'Anexar documentos ficará disponível após o início da análise.',
        \App\Models\Requerimento::STATUS_DEFERIDO => 'Após o deferimento, anexe a licença pelo botão Emitir licença.',
        \App\Models\Requerimento::STATUS_INDEFERIDO => 'O processo indeferido não aceita novos documentos.',
        default => 'Não é possível anexar documentos nesta etapa.',
    };
    $motivoEncaminharIndisponivel = $statusDecisaoFinal
        ? 'Processos deferidos ou indeferidos não podem ser encaminhados.'
        : 'Processos finalizados não podem ser encaminhados.';
    $podeAlterarStatus = !empty($statusParaAtender);
    $haAcaoDesabilitada = $haAtalhoIndisponivel || !$podeAlterarStatus || !$podeAnexarDocumento || !$podeEncaminhar;
    $solicitaComplementacao = $statusModalSelecionado === \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO;
    $statusExigeJustificativa = in_array($statusModalSelecionado, [
        \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
        \App\Models\Requerimento::STATUS_INDEFERIDO,
        \App\Models\Requerimento::STATUS_ENCERRADO,
    ], true);
    $rotuloObservacao = match ($statusModalSelecionado) {
        \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => 'Orientação para complementação',
        \App\Models\Requerimento::STATUS_INDEFERIDO => 'Justificativa do indeferimento',
        \App\Models\Requerimento::STATUS_ENCERRADO => 'Motivo do encerramento',
        default => 'Mensagem para o histórico (opcional)',
    };
@endphp

<section class="card-painel painel-acoes" aria-labelledby="titulo-acoes-requerimento">
    <h2 id="titulo-acoes-requerimento" class="painel-acoes-titulo">Ações do requerimento</h2>

    <div class="acao-status-disponiveis">
        <h3 class="acao-status-disponiveis-titulo">Ações rápidas</h3>
        <div class="acao-botoes-status">
            <div class="acao-botao-grupo">
                <button
                    type="button"
                    class="acao-botao acao-botao-auxiliar acao-botao-atender"
                    @if($podeAlterarStatus)
                        data-modal-target="modal-atender"
                        data-status-label="Atender requerimento"
                        aria-haspopup="dialog"
                        aria-controls="modal-atender"
                    @else
                        disabled
                        title="Não há outros status disponíveis para atendimento nesta etapa."
                        aria-describedby="acao-status-indisponivel-ajuda"
                    @endif
                >
                    <span class="acao-botao-texto"><strong>Atender</strong></span>
                </button>
                <button
                    type="button"
                    class="acao-botao-ajuda"
                    data-acao-ajuda
                    data-ajuda-titulo="Atender requerimento"
                    data-ajuda-descricao="Selecione um dos próximos status permitidos para o requerimento. As opções variam conforme a etapa e podem exigir justificativa ou documentos."
                    aria-label="Ajuda: Atender requerimento"
                    aria-haspopup="dialog"
                    aria-controls="modal-ajuda-acao"
                >
                    <span aria-hidden="true">?</span>
                </button>
            </div>

            <div class="acao-botao-grupo">
                <button
                    type="button"
                    class="acao-botao acao-botao-auxiliar acao-botao-atender"
                    aria-disabled="{{ $podeAnexarDocumento ? 'false' : 'true' }}"
                    @if($podeAnexarDocumento)
                        data-modal-target="modal-anexar-documento"
                        aria-haspopup="dialog"
                        aria-controls="modal-anexar-documento"
                    @else
                        disabled
                        title="{{ $motivoAnexarDocumentoIndisponivel }}"
                        aria-describedby="acao-status-indisponivel-ajuda"
                    @endif
                >
                    <span class="acao-botao-texto"><strong>Anexar documento</strong></span>
                </button>
                @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => 'anexar-documento'])
            </div>

            <div class="acao-botao-grupo">
                <button
                    type="button"
                    class="acao-botao acao-botao-auxiliar acao-botao-encaminhar"
                    aria-disabled="{{ $podeEncaminhar ? 'false' : 'true' }}"
                    @if($podeEncaminhar)
                        data-modal-target="modal-encaminhar"
                        aria-haspopup="dialog"
                        aria-controls="modal-encaminhar"
                    @else
                        disabled
                        title="{{ $motivoEncaminharIndisponivel }}"
                        aria-describedby="acao-status-indisponivel-ajuda"
                    @endif
                >
                    <span class="acao-botao-texto"><strong>Encaminhar</strong></span>
                </button>
                @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => 'encaminhar'])
            </div>

            @foreach($acoesStatusDiretas as $acao)
                @php
                    $statusPermitido = in_array($acao['status'], $statusPossiveis, true);
                    $chaveAjudaStatus = 'status-' . \Illuminate\Support\Str::slug($acao['status']);
                @endphp
                <div class="acao-botao-grupo">
                    <button
                        type="button"
                        class="acao-botao acao-botao-auxiliar {{ $acao['classe'] }}"
                        @if($statusPermitido)
                            data-status-label="{{ $acao['rotulo'] }}"
                            data-status-target="{{ $acao['status'] }}"
                            data-modal-target="modal-atender"
                            aria-haspopup="dialog"
                            aria-controls="modal-atender"
                        @else
                            disabled
                            title="Esta ação não está disponível para o status atual."
                            aria-describedby="acao-status-indisponivel-ajuda"
                        @endif
                    >
                        <span class="acao-botao-texto"><strong>{{ $acao['rotulo'] }}</strong></span>
                    </button>
                    @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => $chaveAjudaStatus])
                </div>
            @endforeach
        </div>
        @if($haAcaoDesabilitada)
            <p id="acao-status-indisponivel-ajuda" class="acao-status-indisponivel-ajuda">
                Os botões desabilitados não estão disponíveis nesta etapa do processo.
            </p>
        @endif
    </div>

    @if($podeResponderEncaminhamento)
        <div class="acao-acoes-adicionais">
            <h3 class="acao-acoes-adicionais-titulo">Outras ações</h3>
            <div class="acao-botoes acao-botoes-adicionais">
                <div class="acao-botao-grupo">
                    <button type="button" class="acao-botao acao-botao-auxiliar acao-botao-responder" data-modal-target="modal-responder-encaminhamento" aria-haspopup="dialog" aria-controls="modal-responder-encaminhamento">
                        <span class="acao-botao-texto"><strong>Responder</strong></span>
                    </button>
                    @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => 'responder-encaminhamento'])
                </div>
            </div>
        </div>
    @endif

    @if($podeResponderEncaminhamento)
        @include('setor.requerimentos.partials.modals.responder-encaminhamento')
    @endif
    @if($statusPossiveis)
        @include('setor.requerimentos.partials.modals.atender')
    @endif
    @if($podeAnexarDocumento)
        @include('setor.requerimentos.partials.modals.anexar-documento')
    @endif
    @if($podeEncaminhar)
        @include('setor.requerimentos.partials.modals.encaminhar')
    @endif

    <dialog id="modal-ajuda-acao" class="acao-modal acao-ajuda-modal" aria-labelledby="titulo-modal-ajuda-acao">
        <div class="acao-modal-cabecalho">
            <div>
                <p class="acao-modal-etiqueta">Ajuda da ação</p>
                <h3 id="titulo-modal-ajuda-acao"></h3>
            </div>
            <button type="button" class="acao-modal-fechar" data-modal-close aria-label="Fechar ajuda">&times;</button>
        </div>
        <div class="acao-modal-conteudo">
            <p id="descricao-modal-ajuda-acao" class="acao-ajuda-descricao"></p>
        </div>
    </dialog>
</section>
