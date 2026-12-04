@extends('layouts.app')

@section('title', 'Meus Requerimentos - SECAMB')
@section('tag', 'Cidadão')

@section('content')
@vite('resources/css/requerimentos/meus-requerimentos.css')

<div class="req-container">

    @php
        $alertasNaoLidos = \App\Models\NotificacaoCidadao::where('usuario_id', auth()->id())
            ->naoLidas()
            ->latest()
            ->take(3)
            ->get();
    @endphp
    @if($alertasNaoLidos->isNotEmpty())
        <div style="background: #fffbeb; border: 1px solid #fcd34d; border-left: 4px solid #d97706; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 6px;">
                <strong style="color: #92400e;">Você possui {{ $alertasNaoLidos->count() }} alerta(s) recente(s)</strong>
                <a href="{{ route('cidadao.alertas.index') }}" style="color: #b45309; font-weight: 600; font-size: 0.875rem;">Ver central de alertas</a>
            </div>
            <ul style="margin: 0; padding-left: 18px; color: #78350f; font-size: 0.85rem;">
                @foreach($alertasNaoLidos as $alertaItem)
                    @php
                        $linkAlerta = $alertaItem->url
                            ?: ($alertaItem->requerimento_id
                                ? route('requerimentos.cidadao.visualizar', $alertaItem->requerimento_id)
                                : route('requerimentos.cidadao.meusRequerimentos'));
                    @endphp
                    <li style="margin-bottom: 6px;">
                        <strong>{{ $alertaItem->titulo }}</strong> — {{ \Illuminate\Support\Str::limit($alertaItem->mensagem, 110) }}
                        <a href="{{ $linkAlerta }}" style="display: inline-block; margin-left: 8px; padding: 2px 10px; background: #059669; color: #fff; border-radius: 5px; text-decoration: none; font-size: 0.78rem; font-weight: 600;">
                            Acessar
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Filtro de Pesquisa com Campo Único --}}
    <div class="req-filter-card">
        <form method="GET" action="{{ route('requerimentos.cidadao.meusRequerimentos') }}" class="req-filter-form">
            <input
                type="text"
                name="busca"
                value="{{ request('busca') }}"
                placeholder="Buscar por objeto do requerimento, protocolo ou status..."
                class="req-input"
            />

            <button type="submit" class="req-btn-filtrar">
                Buscar
            </button>

            @if(request()->filled('busca'))
                <a href="{{ route('requerimentos.cidadao.meusRequerimentos') }}" class="req-btn-limpar">
                    Limpar
                </a>
            @endif
        </form>
    </div>

    {{-- Conteúdo / Tabela ou Cards --}}
    @if($requerimentos->isEmpty())
        <div class="req-empty-card">
            <p class="req-empty-title">Nenhum requerimento encontrado.</p>
            <p style="margin-top: 4px;">
                @if(request()->filled('busca'))
                    Tente buscar por outro termo.
                @else
                    Você ainda não realizou nenhum requerimento.
                @endif
            </p>
        </div>
    @else

        {{-- Visualização em Tabela (Desktop) --}}
        <div class="req-table-card">
            <div class="req-table-scroll">
                <table class="req-table">
                    <thead>
                        <tr>
                            <th class="req-col-data">Data</th>
                            <th class="req-col-protocolo">Protocolo</th>
                            <th class="req-col-setor">CNPJ</th>
                            <th class="req-col-setor">Empreendimento</th>
                            <th class="req-col-objeto">Objeto do Requerimento</th>
                            <th class="req-col-status">Status</th>
                            <th class="req-col-acoes">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($requerimentos as $requerimento)
                            <tr>
                                <td class="req-col-data">
                                    {{ isset($requerimento->created_at) && $requerimento->created_at ? $requerimento->created_at->format('d/m/Y H:i') : (isset($requerimento['created_at']) && $requerimento['created_at'] ? \Carbon\Carbon::parse($requerimento['created_at'])->format('d/m/Y H:i') : date('d/m/Y')) }}
                                </td>
                                <td class="req-col-protocolo">
                                    <span class="req-badge-protocolo">
                                        {{ $requerimento->numero_protocolo ?? (($requerimento->created_at?->format('Y') ?? date('Y')) . '/' . $requerimento->id) }}
                                    </span>
                                </td>
                                <td class="req-col-setor">
                                    <span class="req-text-setor">
                                       {{ $requerimento->empreendimento?->cnpj ?? 'Sem CNPJ' }}
                                    </span>
                                </td>
                                <td class="req-col-setor">
                                    <span class="req-text-setor">
                                       {{ $requerimento->empreendimento?->nome ?? 'Sem Empreendimento' }}
                                    </span>
                                </td>
                                <td class="req-col-objeto">
                                    <div> {{ $requerimento['objetoDoRequerimento'] ?? $requerimento->objetoDoRequerimento }}</div>
                                </td>
                                @if($requerimento->status)
                                    <td class="req-col-status status-{{ Str::slug($requerimento->status) }}">
                                        <span style="border-radius: 6px; white-space: nowrap;">
                                            {{ $requerimento->status }}
                                        </span>
                                    </td>
                                @else
                                    <td class="req-col-status status-protocolado">
                                        <span style="border-radius: 6px; white-space: nowrap;">Protocolado</span>
                                    </td>
                                @endif
                                <td class="req-col-acoes">
                                    <a href="{{ route('requerimentos.cidadao.visualizar', $requerimento->id) }}" class="req-btn-imprimir">Ver mais</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Visualização em Cards (Celular) --}}
        <div class="req-mobile-cards">
            @foreach($requerimentos as $requerimento)
                <div class="req-card">
                    <div class="req-card-top">
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <span class="req-badge-protocolo">
                                {{ $requerimento->numero_protocolo ?? (($requerimento->created_at?->format('Y') ?? date('Y')) . '/' . $requerimento->id) }}
                            </span>
                            <span class="req-text-setor">
                                {{ $requerimento->setor?->setor_sigla ?? $requerimento->setor_sigla ?? 'N/A' }}
                            </span>
                        </div>
                        <span class="req-card-date">
                            {{ isset($requerimento->created_at) && $requerimento->created_at ? $requerimento->created_at->format('d/m/Y H:i') : (isset($requerimento['created_at']) && $requerimento['created_at'] ? \Carbon\Carbon::parse($requerimento['created_at'])->format('d/m/Y H:i') : date('d/m/Y')) }}
                        </span>
                    </div>

                    <div class="req-card-objeto">
                        <strong>{{ $requerimento['objetoDoRequerimento'] ?? $requerimento->objetoDoRequerimento }}</strong>
                        @if($requerimento->empreendimento)
                            <div style="font-size: 0.8rem; color: #059669; font-weight: 600; margin-top: 3px;">
                                {{ $requerimento->empreendimento->nome }}
                            </div>
                        @endif
                    </div>

                    <div class="req-card-actions">
                        <div class="req-card-status status-{{ Str::slug($requerimento->status ?? 'protocolado') }}">
                            <span style="border-radius: 6px;">{{ $requerimento->status ?? 'Protocolado' }}</span>
                        </div>
                        <a href="{{ route('requerimentos.cidadao.visualizar', $requerimento->id) }}" class="req-btn-imprimir">Ver mais</a>
                    </div>
                </div>
            @endforeach
        </div>

    @endif

</div>
@endsection
