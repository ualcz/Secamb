@extends('layouts.app')

@vite('resources/css/requerimentos/show.css')

@section('content')
<div class="detalhes-container">
    <x-btn-voltar/>
    <a href="{{ route('requerimentos.gerar-comprovante', ['id' => $requerimento->id]) }}"
    target="_blank"
    class="req-btn-imprimir"
    >
        <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        Imprimir comprovante
    </a>
    @include('requerimentos.partials.timeline')


    <div class="protocolo-info">
            @php
                $ultimoHistorico = $requerimento->historicos->sortByDesc('created_at')->first();
                $prazoLimiteComplementacao = $requerimento->prazoLimiteComplementacao();
            @endphp

            @if($requerimento->status === \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO)
                <div class="alert-acao-necessaria card-painel">
                    <div class="alert-header">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                        <h4 class="alert-titulo">Ação necessária: complementação solicitada</h4>
                    </div>

                    @if($prazoLimiteComplementacao || $ultimoHistorico?->prazo_limite)
                        <div style="background: #fff7ed; border: 1px solid #fed7aa; border-radius: 6px; padding: 10px 12px; margin-bottom: 12px; font-size: 0.85rem; color: #9a3412;">
                            @if($ultimoHistorico?->prazo_limite)
                                <div>
                                    <strong>Prazo específico para {{ $ultimoHistorico->nome_documento_solicitado ?? 'este documento' }}:</strong>
                                    até <strong>{{ $ultimoHistorico->prazo_limite->format('d/m/Y') }}</strong>
                                    @if($ultimoHistorico->prazo_dias)
                                        ({{ $ultimoHistorico->prazo_dias }} dia(s))
                                    @endif
                                </div>
                            @elseif($prazoLimiteComplementacao)
                                <strong>Prazo legal para resposta:</strong> até <strong>{{ $prazoLimiteComplementacao->format('d/m/Y') }}</strong>
                            @endif
                            @if($requerimento->data_ciencia_complementacao)
                                (ciência eletrônica registrada em {{ $requerimento->data_ciencia_complementacao->format('d/m/Y H:i') }})
                            @endif
                            @if($requerimento->prazo_prorrogado_dias > 0)
                                · Prorrogado em +{{ $requerimento->prazo_prorrogado_dias }} dia(s)
                            @endif
                        </div>
                    @endif

                    <div class="alert-detalhes">
                        <div class="info-grupo">
                            <span class="info-label">OBSERVAÇÃO DO SETOR</span>
                            <div class="box-motivo">
                                <span class="info-valor">{{ $ultimoHistorico?->observacao ?? 'O setor solicitou informações complementares.' }}</span>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('requerimentos.reenviar', $requerimento->id) }}" method="POST" enctype="multipart/form-data" class="form-correcao">
                        @csrf

                        <div class="mb-3">
                            <label for="motivo_correcao" class="info-label">RESPOSTA À SOLICITAÇÃO DE COMPLEMENTAÇÃO</label>
                            <textarea name="motivo_correcao" id="motivo_correcao" class="form-control" rows="4" placeholder="Descreva as informações e documentos enviados..." required>{{ old('motivo_correcao') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label for="arquivos" class="info-label">{{ $ultimoHistorico?->nome_documento_solicitado ?? 'Documentos de complementação' }}</label>
                            <input type="file" name="arquivos[]" id="arquivos" class="form-control file-input" multiple required>
                        </div>

                        <button type="submit" class="btn-atualizar btn-enviar-correcao">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m5 12 7-7 7 7"/>
                                <path d="M12 19V5"/>
                            </svg>
                            Enviar complementação
                        </button>
                    </form>
                </div>
            @endif

            @if($requerimento->podeProtocolarRecurso())
                <div class="card-painel" style="border-left: 4px solid #7c3aed; background: #faf5ff;">
                    <h4 style="margin: 0 0 6px; color: #5b21b6; font-size: 1rem;">Recurso Administrativo / Pedido de Reconsideração</h4>
                    <p style="margin: 0 0 12px; font-size: 0.875rem; color: #4c1d95;">
                        Você pode protocolar recurso administrativo fundamentado
                        @if($requerimento->prazo_recurso_ate)
                            até <strong>{{ $requerimento->prazo_recurso_ate->format('d/m/Y') }}</strong>
                        @endif
                        para reanálise pela Secretaria.
                    </p>
                    <form action="{{ route('requerimentos.recurso', $requerimento->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="fundamentacao_recurso" class="info-label">RAZÕES DO RECURSO ADMINISTRATIVO</label>
                            <textarea name="fundamentacao_recurso" id="fundamentacao_recurso" class="form-control" rows="4" placeholder="Apresente os fundamentos técnicos e jurídicos do pedido de reconsideração..." required>{{ old('fundamentacao_recurso') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="arquivos_recurso" class="info-label">Documentos comprobatórios (opcional)</label>
                            <input type="file" name="arquivos[]" id="arquivos_recurso" class="form-control file-input" multiple>
                        </div>
                        <button type="submit" class="btn-atualizar">Protocolar Recurso Administrativo</button>
                    </form>
                </div>
            @endif

            @if($requerimento->licenca_numero)
                <div class="card-painel" style="border-left: 4px solid #059669; background: #f0fdf4;">
                    <h4 style="margin: 0 0 8px; color: #065f46; font-size: 1rem;">Licença Ambiental Emitida</h4>
                    <div style="display: flex; flex-wrap: wrap; gap: 18px; font-size: 0.9rem; color: #064e3b;">
                        <div><strong>Nº da Licença:</strong> {{ $requerimento->licenca_numero }}</div>
                        @if($requerimento->licenca_emitida_em)
                            <div><strong>Emitida em:</strong> {{ $requerimento->licenca_emitida_em->format('d/m/Y') }}</div>
                        @endif
                        @if($requerimento->licenca_validade)
                            <div><strong>Validade:</strong> {{ $requerimento->licenca_validade->format('d/m/Y') }}</div>
                        @endif
                    </div>
                </div>
            @endif


        {{-- CABEÇALHO DO REQUERIMENTO --}}
        <div class="card-painel">
            <div class="card-header-flex requerimento-cabecalho">
                <div class="requerimento-protocolo">
                    <span class="info-label">Protocolo Nº</span>
                    <h1 class="card-titulo">
                        {{ $requerimento->numero_protocolo ?: (($requerimento->created_at?->format('Y') ?? date('Y')) . '/' . $requerimento->id) }}
                    </h1>
                    <span class="requerimento-cabecalho-data">{{ $requerimento->created_at->format('d/m/Y \à\s H:i') }}</span>
                </div>
                <div class="requerimento-cabecalho-status">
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
                        {{ $requerimento->status ?? \App\Models\Requerimento::STATUS_PROTOCOLADO }}
                    </span>
                </div>
            </div>

            <div class="info-grupo">
                <span class="info-label">Objeto do Requerimento</span>
                <span class="info-valor">{{ $requerimento->objetoDoRequerimento }}</span>
            </div>

            <div class="info-grupo" style="margin-top: 0.75rem;">
                <span class="info-label">Descrição da Solicitação</span>
                <div class="box-motivo">
                    <span class="info-valor">{{ $requerimento->motivo ?: 'Sem observações adicionais informadas.' }}</span>
                </div>
            </div>

            @if($requerimento->empreendimento)
                <div class="empreendimento-vinculado empreendimento-vinculado-usuario">
                    <div class="empreendimento-vinculado-cabecalho">
                        <div class="empreendimento-vinculado-titulo">
                            <svg width="18" height="18" fill="none" stroke="#2563eb" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <strong>Empreendimento vinculado</strong>
                        </div>
                        @if($requerimento->empreendimento->porte)
                            <span class="empreendimento-vinculado-porte">Porte: {{ $requerimento->empreendimento->porte }}</span>
                        @endif
                    </div>

                    <div class="empreendimento-vinculado-resumo">
                        <strong>{{ $requerimento->empreendimento->nome }}</strong>
                        <span>CNPJ: {{ $requerimento->empreendimento->cnpj ?? 'Não informado' }}</span>
                    </div>

                    <div class="empreendimento-vinculado-acoes">
                        <button
                            type="button"
                            class="empreendimento-detalhe-botao empreendimento-detalhe-botao-principal"
                            data-modal-target="modal-empreendimento"
                            aria-haspopup="dialog"
                            aria-controls="modal-empreendimento"
                        >
                            Ver informações e caracterização
                        </button>
                    </div>
                </div>

                @include('setor.requerimentos.partials.modals.empreendimento')
            @endif

        </div>

    </div>
</div>

@vite('resources/js/entries/requerimento-show.js')
@endsection
