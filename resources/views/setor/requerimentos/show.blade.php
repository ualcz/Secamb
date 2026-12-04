@extends('layouts.app')

@vite('resources/css/requerimentos/show.css')

@section('content')
<div class="detalhes-container">
    <x-btn-voltar class="detalhes-voltar"/>

    {{-- 1. Histórico e Linha do Tempo da Tramitação --}}
    @include('requerimentos.partials.timeline')

    <div class="protocolo-info">
        {{-- Ações disponíveis para o setor --}}
        @include('setor.requerimentos.partials.acoes')

        {{-- Informações Cadastrais do Solicitante (Accordion) --}}
        @include('setor.requerimentos.partials.info-usuario')

        {{-- Dados do Requerimento e Empreendimento Vinculado --}}
        @include('setor.requerimentos.partials.dados-requerimento')

        @php
            $usuarioAtual = auth()->user();
            $configSistemaAtual = $configSistema ?? \App\Models\ConfiguracaoSistema::atual();
            $documentosSolicitados = $requerimento->historicos->where('solicita_novo_documento', true);
        @endphp

        {{-- Distribuição / Técnico Responsável --}}
        <div class="card-painel" style="margin-top: 16px;">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 10px;">
                <h3 style="margin: 0; font-size: 1rem; color: #0f172a;">Distribuição e Técnico Responsável</h3>
                <span style="font-size: 0.78rem; padding: 3px 10px; border-radius: 999px; background: {{ $configSistemaAtual->isHierarquico() ? '#e0e7ff' : '#dcfce7' }}; color: {{ $configSistemaAtual->isHierarquico() ? '#3730a3' : '#166534' }}; font-weight: 600;">
                    Modo: {{ $configSistemaAtual->isHierarquico() ? 'Hierárquico' : 'Enxuto (multifunção)' }}
                </span>
            </div>
            <p style="margin: 0 0 12px; font-size: 0.875rem; color: #475569;">
                Técnico responsável atual:
                <strong>{{ $requerimento->tecnicoResponsavel?->nome ?? 'Não atribuído' }}</strong>
                @if($requerimento->tecnicoResponsavel?->cargo)
                    ({{ $requerimento->tecnicoResponsavel->cargo->nome }})
                @endif
            </p>

            @if($usuarioAtual->temPermissao('processo.distribuir') || !$configSistemaAtual->isHierarquico())
                <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
                    @if($usuarioAtual->temPermissao('processo.distribuir'))
                        <form action="{{ route('setor.requerimentos.atribuirTecnico', [$setor->id, $requerimento->id]) }}" method="POST" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: end; flex: 1;">
                            @csrf
                            <div style="min-width: 240px; flex: 1;">
                                <label for="tecnico_responsavel_id" class="info-label">Atribuir / Redistribuir para</label>
                                <select name="tecnico_responsavel_id" id="tecnico_responsavel_id" class="form-control">
                                    <option value="">Sem técnico atribuído</option>
                                    @foreach($servidoresSetor as $srv)
                                        <option value="{{ $srv->id }}" @selected((int) $requerimento->tecnico_responsavel_id === (int) $srv->id)>
                                            {{ $srv->nome }}{{ $srv->cargo ? ' — ' . $srv->cargo->nome : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn-atualizar">Salvar atribuição</button>
                        </form>
                    @endif

                    @if(!$configSistemaAtual->isHierarquico() && (int) $requerimento->tecnico_responsavel_id !== (int) $usuarioAtual->id)
                        <form action="{{ route('setor.requerimentos.atribuirTecnico', [$setor->id, $requerimento->id]) }}" method="POST">
                            @csrf
                            <input type="hidden" name="tecnico_responsavel_id" value="{{ $usuarioAtual->id }}">
                            <button type="submit" class="btn-atualizar" style="background: #0f766e;">Assumir processo</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        {{-- Documentos Solicitados e Prazos Específicos --}}
        @if($documentosSolicitados->isNotEmpty())
            <div class="card-painel" style="margin-top: 16px; border-left: 4px solid #0284c7;">
                <h3 style="margin: 0 0 10px; font-size: 1rem; color: #0f172a;">Documentos Solicitados e Prazos Individuais</h3>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    @foreach($documentosSolicitados as $docSolicitado)
                        <div style="padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc;">
                            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 8px;">
                                <div>
                                    <strong>{{ $docSolicitado->nome_documento_solicitado ?: 'Documento complementar' }}</strong>
                                    <div style="font-size: 0.8rem; color: #64748b;">
                                        Solicitado em {{ $docSolicitado->created_at?->format('d/m/Y H:i') }}
                                        @if($docSolicitado->prazo_dias)
                                            · Prazo definido: {{ $docSolicitado->prazo_dias }} dia(s)
                                        @endif
                                    </div>
                                </div>
                                <div style="font-size: 0.85rem; color: #0369a1; font-weight: 600;">
                                    Vencimento: {{ $docSolicitado->prazo_limite?->format('d/m/Y') ?? 'Prazo padrão' }}
                                </div>
                            </div>

                            @if($usuarioAtual->temPermissao('processo.prorrogar'))
                                <form action="{{ route('setor.requerimentos.documento-prazo', [$setor->id, $requerimento->id, $docSolicitado->id]) }}" method="POST" style="display: grid; grid-template-columns: 120px 160px 1fr auto; gap: 8px; align-items: end;">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label class="info-label">Dias</label>
                                        <input type="number" name="prazo_dias" class="form-control" min="1" max="365" value="{{ $docSolicitado->prazo_dias }}" placeholder="Ex: 15">
                                    </div>
                                    <div>
                                        <label class="info-label">Ou data limite</label>
                                        <input type="date" name="prazo_limite" class="form-control" value="{{ $docSolicitado->prazo_limite?->format('Y-m-d') }}">
                                    </div>
                                    <div>
                                        <label class="info-label">Motivo da alteração (opcional)</label>
                                        <input type="text" name="motivo" class="form-control" placeholder="Ex: Ajuste conforme complexidade do estudo">
                                    </div>
                                    <button type="submit" class="btn-atualizar">Atualizar prazo</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($requerimento->status === \App\Models\Requerimento::STATUS_AGUARDANDO_COMPLEMENTACAO && $usuarioAtual->temPermissao('processo.prorrogar'))
            <div class="card-painel" style="margin-top: 16px; border-left: 4px solid #d97706;">
                <h3 style="margin: 0 0 8px; font-size: 1rem; color: #92400e;">Controle de Prazo de Complementação</h3>
                <p style="margin: 0 0 12px; font-size: 0.875rem; color: #475569;">
                    Limite atual: <strong>{{ $requerimento->prazoLimiteComplementacao()?->format('d/m/Y') ?? '—' }}</strong>
                    @if($requerimento->data_ciencia_complementacao)
                        · Ciência eletrônica: {{ $requerimento->data_ciencia_complementacao->format('d/m/Y H:i') }}
                    @else
                        · Aguardando ciência eletrônica do requerente
                    @endif
                    @if($requerimento->prazo_prorrogado_dias > 0)
                        · Prorrogado em +{{ $requerimento->prazo_prorrogado_dias }} dia(s)
                    @endif
                </p>
                <form action="{{ route('setor.requerimentos.prorrogar', [$setor->id, $requerimento->id]) }}" method="POST" style="display: grid; grid-template-columns: 160px 1fr auto; gap: 10px; align-items: end;">
                    @csrf
                    <div>
                        <label for="dias_adicionais" class="info-label">Dias extras</label>
                        <input type="number" name="dias_adicionais" id="dias_adicionais" class="form-control" min="1" max="180" value="30" required>
                    </div>
                    <div>
                        <label for="motivo_prorrogacao" class="info-label">Justificativa da prorrogação</label>
                        <input type="text" name="motivo_prorrogacao" id="motivo_prorrogacao" class="form-control" placeholder="Ex: Aguardando anuência externa / estudo complementar" required>
                    </div>
                    <button type="submit" class="btn-atualizar">Prorrogar prazo</button>
                </form>
            </div>
        @endif

        {{-- Enviar Alerta Manual ao Cidadão --}}
        @if($usuarioAtual->temPermissao('alerta.enviar'))
            <div class="card-painel" style="margin-top: 16px; border-left: 4px solid #7c3aed;">
                <h3 style="margin: 0 0 8px; font-size: 1rem; color: #4c1d95;">Enviar Alerta ao Cidadão</h3>
                <form action="{{ route('setor.requerimentos.alertarCidadao', [$setor->id, $requerimento->id]) }}" method="POST" style="display: flex; flex-direction: column; gap: 10px;">
                    @csrf
                    <div style="display: grid; grid-template-columns: 1fr 180px; gap: 10px;">
                        <div>
                            <label for="alerta_titulo" class="info-label">Título do alerta</label>
                            <input type="text" name="titulo" id="alerta_titulo" class="form-control" placeholder="Ex: Atenção ao prazo do documento pendente" required>
                        </div>
                        <div>
                            <label for="alerta_severidade" class="info-label">Severidade</label>
                            <select name="severidade" id="alerta_severidade" class="form-control">
                                @foreach(\App\Models\RegraAlerta::SEVERIDADES as $chaveSev => $rotuloSev)
                                    <option value="{{ $chaveSev }}">{{ $rotuloSev }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="alerta_mensagem" class="info-label">Mensagem</label>
                        <textarea name="mensagem" id="alerta_mensagem" rows="2" class="form-control" placeholder="Informe orientações ou lembretes importantes para o cidadão..." required></textarea>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 0.85rem; color: #334155;">
                            <input type="checkbox" name="enviar_email" value="1" checked>
                            Enviar também por e-mail ao requerente
                        </label>
                        <button type="submit" class="btn-atualizar">Enviar alerta</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="card-painel" style="margin-top: 16px;">
            <h3 style="margin: 0 0 8px; font-size: 1rem; color: #0f172a;">Transparência, Autenticidade e Diário Oficial (DOM)</h3>
            <div style="display: flex; flex-wrap: wrap; gap: 16px; font-size: 0.875rem; color: #334155; margin-bottom: 12px;">
                <div><strong>Código verificador:</strong> <code>{{ $requerimento->codigo_verificacao ?? '—' }}</code></div>
                @if($requerimento->licenca_numero)
                    <div><strong>Licença nº:</strong> {{ $requerimento->licenca_numero }}</div>
                    <div><strong>Validade:</strong> {{ $requerimento->licenca_validade?->format('d/m/Y') ?? '—' }}</div>
                @endif
                @if($requerimento->extrato_dom_edicao)
                    <div><strong>Publicado no DOM:</strong> Edição {{ $requerimento->extrato_dom_edicao }} ({{ $requerimento->extrato_dom_publicado_em?->format('d/m/Y') }})</div>
                @endif
            </div>

            <details>
                <summary style="cursor: pointer; font-weight: 600; color: #0284c7; font-size: 0.875rem;">Gerar extrato para publicação no Diário Oficial e registrar edição</summary>
                <textarea readonly rows="7" style="width: 100%; margin-top: 10px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-family: monospace; font-size: 0.8rem; background: #f8fafc;">{{ $requerimento->textoExtratoDiarioOficial() }}</textarea>
                <form action="{{ route('setor.requerimentos.dom', [$setor->id, $requerimento->id]) }}" method="POST" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 10px; margin-top: 10px; align-items: end;">
                    @csrf
                    <div>
                        <label for="extrato_dom_edicao" class="info-label">Edição do DOM</label>
                        <input type="text" name="extrato_dom_edicao" id="extrato_dom_edicao" class="form-control" value="{{ old('extrato_dom_edicao', $requerimento->extrato_dom_edicao) }}" placeholder="Ex: Edição nº 1.420" required>
                    </div>
                    <div>
                        <label for="extrato_dom_publicado_em" class="info-label">Data da publicação</label>
                        <input type="date" name="extrato_dom_publicado_em" id="extrato_dom_publicado_em" class="form-control" value="{{ old('extrato_dom_publicado_em', $requerimento->extrato_dom_publicado_em?->format('Y-m-d')) }}" required>
                    </div>
                    <button type="submit" class="btn-atualizar">Registrar publicação</button>
                </form>
            </details>
        </div>
    </div>
</div>

<div
    id="acao-loading-overlay"
    class="acao-loading-overlay"
    role="status"
    aria-live="polite"
    aria-hidden="true"
    tabindex="-1"
    hidden
>
    <div class="acao-loading-card">
        <span class="acao-loading-spinner" aria-hidden="true"></span>
        <p class="acao-loading-titulo" data-loading-message>Processando solicitação...</p>
        <p class="acao-loading-ajuda">Aguarde enquanto o sistema registra a ação.</p>
    </div>
</div>

@vite('resources/js/entries/requerimento-show.js')
@endsection
