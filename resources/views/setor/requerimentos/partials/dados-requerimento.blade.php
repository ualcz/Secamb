<div class="card-painel">
    <div class="card-header-flex">
        <div>
            <span class="info-label">Nº Protocolo</span>
            <h1 class="card-titulo" style="font-size: 1.5rem; color: #2563eb;">
                {{ $requerimento->numero_protocolo }}
            </h1>
        </div>
        <div>
            @php
                $statusClass = match($requerimento->status) {
                    \App\Models\Requerimento::STATUS_PROTOCOLADO => 'badge-protocolado',
                    \App\Models\Requerimento::STATUS_EM_ANALISE => 'badge-em-analise',
                    \App\Models\Requerimento::STATUS_EM_ANALISE_TECNICA => 'badge-em-analise-tecnica',
                    \App\Models\Requerimento::STATUS_ANALISE_CONCLUIDA => 'badge-analise-concluida',
                    \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO => 'badge-aguardando-complementacao',
                    \App\Models\Requerimento::STATUS_AGUARDANDO_VISTORIA => 'badge-aguardando-vistoria',
                    \App\Models\Requerimento::STATUS_VISTORIA_CONCLUIDA => 'badge-vistoria-concluida',
                    \App\Models\Requerimento::STATUS_DEFERIDO => 'badge-deferido',
                    \App\Models\Requerimento::STATUS_LICENCA_EMITIDA => 'badge-licenca-emitida',
                    \App\Models\Requerimento::STATUS_INDEFERIDO => 'badge-indeferido',
                    \App\Models\Requerimento::STATUS_ENCERRADO,
                    \App\Models\Requerimento::STATUS_ARQUIVADO_COMPLEMENTACAO => 'badge-encerrado',
                    default => 'badge-protocolado'
                };
            @endphp
            <span class="badge {{ $statusClass }}">
                <svg width="12" height="12" fill="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                </svg>
                {{ $requerimento->status }}
            </span>
        </div>
    </div>

    <div class="grid-2">
        <div class="info-grupo">
            <span class="info-label">Objeto do Requerimento</span>
            <span class="info-valor">{{ $requerimento->objetoDoRequerimento }}</span>
        </div>
        <div class="info-grupo">
            <span class="info-label">Data e Hora de Envio</span>
            <span class="info-valor">{{ $requerimento->created_at->format('d/m/Y às H:i') }}</span>
        </div>
    </div>

    <div class="info-grupo" style="margin-top: 0.75rem;">
        <span class="info-label">Descrição da Solicitação</span>
        <div class="box-motivo">
            <span class="info-valor">{{ $requerimento->motivo ?: 'Sem observações adicionais informadas.' }}</span>
        </div>
    </div>

    @if($requerimento->empreendimento)
        <div class="empreendimento-vinculado">
            <div class="empreendimento-vinculado-cabecalho">
                <div class="empreendimento-vinculado-titulo">
                    <svg width="18" height="18" fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <strong>Empreendimento Vinculado</strong>
                </div>
                @if($requerimento->empreendimento->porte)
                    <span class="empreendimento-vinculado-porte">
                        Porte: {{ $requerimento->empreendimento->porte }}
                    </span>
                @endif
            </div>

            <div class="empreendimento-vinculado-resumo">
                <strong>{{ $requerimento->empreendimento->nome }}</strong>
                <span>{{ $requerimento->empreendimento->tipo_atividade ?? 'Atividade não informada' }}</span>
            </div>

            <div class="empreendimento-vinculado-acoes">
                <button
                    type="button"
                    class="empreendimento-detalhe-botao"
                    data-modal-target="modal-tecnicos-responsaveis"
                    aria-haspopup="dialog"
                    aria-controls="modal-tecnicos-responsaveis"
                >
                    Ver técnico responsável
                    <span class="empreendimento-tecnico-contagem">{{ $requerimento->empreendimento->tecnicos->count() }}</span>
                </button>
                <button
                    type="button"
                    class="empreendimento-detalhe-botao empreendimento-detalhe-botao-principal"
                    data-modal-target="modal-empreendimento"
                    aria-haspopup="dialog"
                    aria-controls="modal-empreendimento"
                >
                    Ver informações detalhadas da empresa
                </button>
            </div>
        </div>

        @include('setor.requerimentos.partials.modals.tecnicos-responsaveis')
        @include('setor.requerimentos.partials.modals.empreendimento')
    @endif

    @if(session('success'))
        <div style="background-color: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 16px; border-radius: 6px; margin-top: 16px; display: flex; align-items: center; gap: 8px; font-size: 0.875rem;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div style="background-color: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; padding: 12px 16px; border-radius: 6px; margin-top: 16px; font-size: 0.875rem;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
