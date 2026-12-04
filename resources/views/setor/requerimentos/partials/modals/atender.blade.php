<dialog
    id="modal-atender"
    class="acao-modal"
    data-open-on-load="{{ old('acao') === 'atualizar_status' ? 'true' : 'false' }}"
    data-status-direto-on-load="{{ $statusDiretoSelecionado ? 'true' : 'false' }}"
    aria-labelledby="titulo-modal-atender"
>
    <div class="acao-modal-cabecalho">
        <div>
            <p class="acao-modal-etiqueta">Atendimento do processo</p>
            <h3 id="titulo-modal-atender">{{ $rotuloStatusDiretoSelecionado }}</h3>
            <p>Selecione o próximo status e registre uma descrição e/ou documento do setor.</p>
        </div>
        <button type="button" class="acao-modal-fechar" data-modal-close aria-label="Fechar modal">&times;</button>
    </div>

    <div class="acao-modal-conteudo">
        @include('setor.requerimentos.partials.modals.erros')

        <form action="{{ route('setor.requerimentos.atualizarStatus', [$setor->id, $requerimento->id]) }}" method="POST" enctype="multipart/form-data" id="formCorrecao" data-loading-message="Registrando atendimento...">
            @csrf
            @method('PATCH')
            <input type="hidden" name="acao" value="atualizar_status">
            <input
                type="hidden"
                name="status"
                id="status-direto"
                value="{{ $statusDiretoSelecionado }}"
                {{ $statusDiretoSelecionado ? '' : 'disabled' }}
            >

            <div
                id="seletor-status"
                class="acao-modal-secao acao-modal-campo-status"
                style="display: {{ $statusDiretoSelecionado ? 'none' : 'block' }};"
            >
                <div class="acao-modal-label-ajuda">
                    <label for="status" class="info-label">Novo status</label>
                    @include('setor.requerimentos.partials.modals.ajuda-campo', [
                        'idAjuda' => 'ajuda-novo-status',
                        'tituloAjuda' => 'Novo status',
                        'descricaoAjuda' => 'Escolha a próxima etapa permitida para o processo. O nome da opção descreve a ação; o sistema registra o status correspondente no histórico.',
                    ])
                </div>
                @php
                    $rotulosStatus = [
                        \App\Models\Requerimento::STATUS_EM_ANALISE => 'Iniciar análise',
                        \App\Models\Requerimento::STATUS_EM_ANALISE_TECNICA => 'Iniciar análise técnica',
                        \App\Models\Requerimento::STATUS_ANALISE_CONCLUIDA => 'Concluir análise',
                        \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => 'Pedir documento',
                        \App\Models\Requerimento::STATUS_AGUARDANDO_VISTORIA => 'Solicitar vistoria',
                        \App\Models\Requerimento::STATUS_VISTORIA_CONCLUIDA => 'Registrar vistoria concluída',
                        \App\Models\Requerimento::STATUS_DEFERIDO => 'Deferir requerimento',
                        \App\Models\Requerimento::STATUS_INDEFERIDO => 'Indeferir requerimento',
                        \App\Models\Requerimento::STATUS_ENCERRADO => 'Encerrar requerimento',
                    ];
                @endphp
                <select
                    name="status"
                    id="status"
                    class="select-status"
                    required
                    {{ $statusDiretoSelecionado ? 'disabled' : '' }}
                >
                    @foreach($statusParaAtender as $status)
                        <option value="{{ $status }}" {{ $status === $statusSelecionado ? 'selected' : '' }}>
                            {{ $rotulosStatus[$status] ?? $status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="campo-mensagem" class="acao-modal-secao">
                <div class="acao-modal-label-ajuda">
                    <label for="observacao" class="info-label" id="label-observacao">{{ $rotuloObservacao }}</label>
                    @include('setor.requerimentos.partials.modals.ajuda-campo', [
                        'idAjuda' => 'ajuda-mensagem-historico',
                        'tituloAjuda' => 'Mensagem para o histórico',
                        'descricaoAjuda' => 'Escreva uma orientação ou justificativa para ficar registrada no histórico do processo. O preenchimento é obrigatório apenas nas etapas que exigem justificativa.',
                    ])
                </div>
                <textarea
                    name="observacao"
                    id="observacao"
                    class="form-control"
                    rows="3"
                    placeholder="Adicione uma observação se necessário."
                    {{ $statusExigeJustificativa ? 'required' : '' }}
                >{{ old('observacao') }}</textarea>
                <p class="acao-modal-ajuda">A descrição é opcional, exceto quando a etapa exige justificativa. Você também pode anexar um documento ou parecer.</p>

                <div id="box-nome-documento" style="display: {{ $solicitaComplementacao ? 'block' : 'none' }};">
                    <label for="nome_documento_solicitado" class="info-label">Documento solicitado</label>
                    <input
                        type="text"
                        name="nome_documento_solicitado"
                        id="nome_documento_solicitado"
                        class="select-status campo-documento-solicitado"
                        placeholder="Ex.: Relatório ou estudo técnico"
                        value="{{ old('nome_documento_solicitado') }}"
                        {{ $solicitaComplementacao ? 'required' : '' }}
                    >
                </div>
            </div>

            <div class="acao-modal-secao acao-modal-anexo">
                <div class="acao-modal-label-ajuda">
                    <label for="arquivos_servidor" class="info-label">
                        <span id="rotulo-arquivos">{{ $statusModalSelecionado === \App\Models\Requerimento::STATUS_LICENCA_EMITIDA ? 'Licença ambiental emitida' : 'Documento ou parecer' }}</span>
                        <span id="obrigatoriedade-arquivos">{{ $statusModalSelecionado === \App\Models\Requerimento::STATUS_LICENCA_EMITIDA ? '(obrigatório)' : '(opcional)' }}</span>
                    </label>
                    @include('setor.requerimentos.partials.modals.ajuda-campo', [
                        'idAjuda' => 'ajuda-documento-parecer',
                        'tituloAjuda' => 'Documento ou parecer',
                        'descricaoAjuda' => 'Anexe arquivos que apoiem a análise ou a decisão do setor. Eles ficarão vinculados ao histórico; o arquivo da licença é obrigatório ao emitir a licença.',
                    ])
                </div>
                <input
                    type="file"
                    name="arquivos[]"
                    id="arquivos_servidor"
                    class="form-control file-input"
                    multiple
                    accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                    {{ $statusModalSelecionado === \App\Models\Requerimento::STATUS_LICENCA_EMITIDA ? 'required' : '' }}
                >
                <p class="acao-modal-ajuda" id="ajuda-arquivos">
                    {{ $statusModalSelecionado === \App\Models\Requerimento::STATUS_LICENCA_EMITIDA
                        ? 'Anexe o arquivo da licença para concluir a emissão.'
                        : 'Os arquivos enviados serão registrados no histórico com a identificação do setor.' }}
                </p>
            </div>

            <div class="acao-modal-rodape">
                <button type="button" class="btn-modal-secundario" data-modal-close>Cancelar</button>
                <button type="submit" class="btn-atualizar btn-atender">Salvar mudança</button>
            </div>
        </form>
    </div>
</dialog>
