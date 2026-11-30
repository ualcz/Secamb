<dialog id="modal-empreendimento" class="acao-modal acao-modal-detalhes" aria-labelledby="titulo-modal-empreendimento">
    <div class="acao-modal-cabecalho">
        <div>
            <p class="acao-modal-etiqueta">Cadastro do empreendimento</p>
            <h3 id="titulo-modal-empreendimento">Informações detalhadas da empresa</h3>
        </div>
        <button type="button" class="acao-modal-fechar" data-modal-close aria-label="Fechar informações do empreendimento">&times;</button>
    </div>

    <div class="acao-modal-conteudo">
        <div class="empreendimento-vinculado empreendimento-vinculado-modal">
            <div class="empreendimento-vinculado-cabecalho">
                <div class="empreendimento-vinculado-titulo">
                    <svg width="18" height="18" fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <strong>{{ $requerimento->empreendimento->nome }}</strong>
                </div>
                @if($requerimento->empreendimento->porte)
                    <span class="empreendimento-vinculado-porte">Porte: {{ $requerimento->empreendimento->porte }}</span>
                @endif
            </div>

            <div class="grid-2">
                <div class="info-grupo">
                    <span class="info-label">Nome / Razão Social</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->nome }}</span>
                </div>
                <div class="info-grupo">
                    <span class="info-label">CNPJ</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->cnpj ?? 'Não informado' }}</span>
                </div>
                <div class="info-grupo">
                    <span class="info-label">Atividade / Ramo</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->tipo_atividade ?? 'Não informada' }}</span>
                </div>
                <div class="info-grupo">
                    <span class="info-label">Cód. Atividade / CNAE</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->cnae ?? 'Não informado' }}</span>
                </div>
                <div class="info-grupo">
                    <span class="info-label">Porte</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->porte ?? 'Não informado' }}</span>
                </div>
                <div class="info-grupo">
                    <span class="info-label">Fase Atual</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->fase_operacao ?? 'Não informada' }}</span>
                </div>
                <div class="info-grupo">
                    <span class="info-label">Localização</span>
                    <span class="info-valor">{{ $requerimento->empreendimento->endereco_completo ?: 'Seabra - BA' }}</span>
                </div>
                @if(!$requerimento->caracterizacao_empreendimento)
                    <div class="info-grupo">
                        <span class="info-label">Bacia Hidrográfica</span>
                        <span class="info-valor">{{ $requerimento->empreendimento->bacia_hidrografica ?? 'Não informada' }}</span>
                    </div>
                    <div class="info-grupo">
                        <span class="info-label">Recurso Hídrico</span>
                        <span class="info-valor">{{ $requerimento->empreendimento->recurso_hidrico ?? 'Não informado' }}</span>
                    </div>
                    @if($requerimento->empreendimento->latitude || $requerimento->empreendimento->longitude)
                        <div class="info-grupo">
                            <span class="info-label">Coordenadas (SIRGAS 2000)</span>
                            <span class="info-valor">
                                Lat: {{ $requerimento->empreendimento->latitude ?? '—' }} | Long: {{ $requerimento->empreendimento->longitude ?? '—' }}
                            </span>
                        </div>
                    @endif
                    <div class="info-grupo">
                        <span class="info-label">Unidade de Conservação</span>
                        <span class="info-valor">{{ $requerimento->empreendimento->unidade_conservacao ?? 'Não possui' }}</span>
                    </div>
                @endif
            </div>

            @if(!$requerimento->caracterizacao_empreendimento)
                @if($requerimento->empreendimento->licenca_anterior_tipo || $requerimento->empreendimento->resolucao_cepram || $requerimento->empreendimento->processo_semma_numero)
                    <div class="empreendimento-historico-ambiental">
                        <strong>Histórico Ambiental</strong>
                        <ul>
                            @if($requerimento->empreendimento->licenca_anterior_tipo)
                                <li>Licença Municipal Anterior: {{ $requerimento->empreendimento->licenca_anterior_tipo }} (Proc. {{ $requerimento->empreendimento->licenca_anterior_processo ?? '—' }})</li>
                            @endif
                            @if($requerimento->empreendimento->resolucao_cepram || $requerimento->empreendimento->portaria_inema)
                                <li>Licença Estadual: CEPRAM nº {{ $requerimento->empreendimento->resolucao_cepram ?? '—' }} | INEMA: {{ $requerimento->empreendimento->portaria_inema ?? '—' }}</li>
                            @endif
                            @if($requerimento->empreendimento->processo_semma_numero)
                                <li>Processo em tramitação na SEMMA: Nº {{ $requerimento->empreendimento->processo_semma_numero }} ({{ $requerimento->empreendimento->processo_semma_tipo ?? '—' }})</li>
                            @endif
                        </ul>
                    </div>
                @endif

                @php
                    $pendencias = array_filter([
                        $requerimento->empreendimento->notificacao_pendencia ? 'Notificação: ' . $requerimento->empreendimento->notificacao_pendencia : null,
                        $requerimento->empreendimento->embargo_pendencia ? 'Embargo: ' . $requerimento->empreendimento->embargo_pendencia : null,
                        $requerimento->empreendimento->multa_pendencia ? 'Multa: ' . $requerimento->empreendimento->multa_pendencia : null,
                        $requerimento->empreendimento->advertencia_pendencia ? 'Advertência: ' . $requerimento->empreendimento->advertencia_pendencia : null,
                        $requerimento->empreendimento->apreensao_pendencia ? 'Apreensão: ' . $requerimento->empreendimento->apreensao_pendencia : null,
                        $requerimento->empreendimento->interdicao_pendencia ? 'Interdição: ' . $requerimento->empreendimento->interdicao_pendencia : null,
                    ]);
                @endphp
                @if(count($pendencias) > 0)
                    <div class="empreendimento-pendencias">
                        <strong>Pendências Declaradas</strong>
                        <p>{{ implode(', ', $pendencias) }}</p>
                    </div>
                @endif
            @else
                <h4 class="subtitulo-secao">Caracterização Ambiental</h4>
                @include('requerimentos.partials.caracterizacao-resumo')
            @endif
        </div>
    </div>
</dialog>
