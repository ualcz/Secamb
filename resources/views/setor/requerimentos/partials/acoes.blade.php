@php
    $statusPossiveis = $requerimento->proximosStatusPossiveis();
    $processoFinalizado = $requerimento->isTerminal();
    $statusAntigo = old('status');
    $statusSelecionado = in_array($statusAntigo, $statusPossiveis, true)
        ? $statusAntigo
        : ($statusPossiveis[0] ?? '');
    $statusAtual = $requerimento->status ?: \App\Models\Requerimento::STATUS_PROTOCOLADO;
    $podeAnexarDocumento = !$processoFinalizado
        && $statusAtual !== \App\Models\Requerimento::STATUS_PROTOCOLADO;
    $solicitaComplementacao = $statusSelecionado === \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO;
    $statusExigeJustificativa = in_array($statusSelecionado, [
        \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO,
        \App\Models\Requerimento::STATUS_INDEFERIDO,
        \App\Models\Requerimento::STATUS_ENCERRADO,
    ], true);
    $ajudaStatusSelecionado = $statusSelecionado
        ? $ajudasAcoes->get('status-' . \Illuminate\Support\Str::slug($statusSelecionado))
        : null;
    $rotuloAcaoSelecionada = $ajudaStatusSelecionado
        ? $ajudaStatusSelecionado->titulo
        : 'Atualizar status';
    $rotuloObservacao = match ($statusSelecionado) {
        \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => 'Orientação para complementação',
        \App\Models\Requerimento::STATUS_INDEFERIDO => 'Justificativa do indeferimento',
        \App\Models\Requerimento::STATUS_ENCERRADO => 'Motivo do encerramento',
        default => 'Observação (opcional)',
    };
@endphp

<section class="card-painel painel-acoes" aria-labelledby="titulo-acoes-requerimento">
    <h2 id="titulo-acoes-requerimento" class="painel-acoes-titulo">Ações do requerimento</h2>

    <div class="acao-status-disponiveis">
        <h3 class="acao-status-disponiveis-titulo">Ações disponíveis</h3>
        @if($statusPossiveis)
            <div class="acao-status-lista">
                @foreach($statusPossiveis as $status)
                    @php
                        $chaveAjudaStatus = 'status-' . \Illuminate\Support\Str::slug($status);
                        $rotuloAcao = $ajudasAcoes->get($chaveAjudaStatus)->titulo;
                        $acaoCritica = in_array($status, [
                            \App\Models\Requerimento::STATUS_INDEFERIDO,
                            \App\Models\Requerimento::STATUS_ENCERRADO,
                        ], true);
                    @endphp
                    <div class="acao-status-item">
                        <button
                            type="button"
                            class="acao-botao acao-status-botao acao-botao-atender {{ $acaoCritica ? 'acao-botao-critico' : '' }}"
                            data-status-label="{{ $rotuloAcao }}"
                            data-status-target="{{ $status }}" aria-disabled="false"
                            aria-label="{{ $rotuloAcao }}: {{ $status }}"
                            data-modal-target="modal-atender"
                            aria-haspopup="dialog"
                            aria-controls="modal-atender"
                        >
                            <span class="acao-status-texto">{{ $rotuloAcao }}</span>
                        </button>
                        @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => $chaveAjudaStatus])
                    </div>
                @endforeach
            </div>
        @else
            <p class="acao-sem-transicao">Não há mudanças de status disponíveis nesta etapa.</p>
        @endif
    </div>

    <div class="acao-acoes-adicionais">
        <h3 class="acao-acoes-adicionais-titulo">Outras ações</h3>
        <div class="acao-botoes acao-botoes-adicionais">
            @if(!$processoFinalizado && $requerimento->setor_retorno_id)
                <div class="acao-botao-grupo">
                    <button type="button" class="acao-botao acao-botao-auxiliar acao-botao-responder" data-modal-target="modal-responder-encaminhamento" aria-haspopup="dialog" aria-controls="modal-responder-encaminhamento">
                        <span class="acao-botao-texto"><strong>Responder</strong></span>
                    </button>
                    @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => 'responder-encaminhamento'])
                </div>
            @endif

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
                        title="Anexar documentos ficará disponível após o início da análise."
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
                    aria-disabled="{{ $processoFinalizado ? 'true' : 'false' }}"
                    @if(!$processoFinalizado)
                        data-modal-target="modal-encaminhar"
                        aria-haspopup="dialog"
                        aria-controls="modal-encaminhar"
                    @else
                        disabled
                        title="Processos encerrados não podem ser encaminhados."
                    @endif
                >
                    <span class="acao-botao-texto"><strong>Encaminhar</strong></span>
                </button>
                @include('setor.requerimentos.partials.ajuda-acao', ['chaveAjuda' => 'encaminhar'])
            </div>
        </div>
    </div>

    @if(!$processoFinalizado && $requerimento->setor_retorno_id)
        @include('setor.requerimentos.partials.modals.responder-encaminhamento')
    @endif
    @if($statusPossiveis)
        @include('setor.requerimentos.partials.modals.atender')
    @endif
    @if($podeAnexarDocumento)
        @include('setor.requerimentos.partials.modals.anexar-documento')
    @endif
    @if(!$processoFinalizado)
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
