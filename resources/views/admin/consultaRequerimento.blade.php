@extends('layouts.app')

@section('title', 'Consulta de Requerimentos - SECAMB')
@section('tag', 'Administração')

@section('content')
@vite('resources/css/setor/consulta-requerimento.css')

<div class="consulta-metrics" aria-label="Resumo da consulta">
    <article>
        <span>Encontrados</span>
        <strong>{{ number_format($totalEncontrados, 0, ',', '.') }}</strong>
        <small>Na seleção atual</small>
    </article>
    <article>
        <span>Em andamento</span>
        <strong>{{ number_format($totalAtivos, 0, ',', '.') }}</strong>
        <small>{{ $idadeMediaAtivos }} dias de idade média</small>
    </article>
    <article>
        <span>Concluídos</span>
        <strong>{{ number_format($totalConcluidos, 0, ',', '.') }}</strong>
        <small>Na seleção atual</small>
    </article>
    <article class="{{ $complementacoesVencidas > 0 ? 'metric-alert' : '' }}">
        <span>Aguardando complementação</span>
        <strong>{{ number_format($totalComplementacao, 0, ',', '.') }}</strong>
        <small>{{ $complementacoesVencidas }} vencidas há mais de 120 dias</small>
    </article>
</div>

{{-- Filtro Avançado de Pesquisa --}}
<div class="dash-filter-card">
    <form method="GET" action="" class="dash-filter-form">
        <div class="filter-grid">

            <div class="filter-group">
                <label class="filter-label">Solicitante / Protocolo</label>
                <input type="text" name="solicitante" value="{{ request('solicitante', request('aluno')) }}" placeholder="Nome, CPF/CNPJ ou protocolo..." class="input-filtro">
            </div>

            <div class="filter-group">
                <label class="filter-label">Tipo de Pessoa</label>
                <select name="tipo_pessoa" class="input-filtro">
                    <option value="">Todos</option>
                    <option value="fisica" {{ request('tipo_pessoa', request('turma')) == 'fisica' ? 'selected' : '' }}>Pessoa Física</option>
                    <option value="juridica" {{ request('tipo_pessoa', request('turma')) == 'juridica' ? 'selected' : '' }}>Pessoa Jurídica</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Setor</label>
                <select name="setor" class="input-filtro">
                    <option value="">Todos</option>
                    @foreach($setores as $s)
                        <option value="{{ $s->id }}" {{ request('setor') == $s->id ? 'selected' : '' }}>
                            {{ $s->setor_sigla }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Status</label>
                <select name="status" class="input-filtro">
                    <option value="">Todos</option>
                    @foreach($statusFiltro as $status)
                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Data Inicial</label>
                <input type="date" name="data_inicio" value="{{ request('data_inicio') }}" class="input-filtro">
            </div>

            <div class="filter-group">
                <label class="filter-label">Data Final</label>
                <input type="date" name="data_fim" value="{{ request('data_fim') }}" class="input-filtro">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-filtrar">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </button>

                @if(request()->anyFilled(['solicitante', 'aluno', 'tipo_pessoa', 'turma', 'setor', 'status', 'data_inicio', 'data_fim']))
                    <a href="{{ route('admin.consultar-requerimentos') }}" class="btn-limpar">
                       <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12"/>
                        </svg>
                    </a>
                @endif
            </div>
        </div>

    </form>
</div>

<section class="dash-section">
    <div class="consulta-section-heading">
        <h3 class="dash-section-title">Requerimentos</h3>
        <span>{{ $requerimentos->total() }} resultado{{ $requerimentos->total() === 1 ? '' : 's' }}</span>
    </div>

    @if($requerimentos->isEmpty())
        <p style="color: #64748b; font-size: 0.875rem; margin: 0; padding: 12px 0;">
            @if(request()->anyFilled(['solicitante', 'aluno', 'setor', 'status', 'tipo_pessoa', 'turma', 'data_inicio', 'data_fim']))
                Nenhum requerimento encontrado para esta busca.
            @else
                Nenhum requerimento cadastrado.
            @endif
        </p>
    @else
        <div style="overflow-x: auto;">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Protocolo</th>
                        <th style="width: 140px;">Entrada</th>
                        <th>Solicitante</th>
                        <th>Tipo de Pessoa</th>
                        <th>Requerimento</th>
                        <th style="width: 120px; text-align: center;">Setor</th>
                        <th style="text-align: center;">Status</th>
                        <th style="text-align: center;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requerimentos as $requerimento)
                        <tr>
                            <td><strong>{{ $requerimento->numero_protocolo ?: '#' . $requerimento->id }}</strong></td>
                            <td style="color: #64748b; font-size: 0.8125rem;">
                                {{ $requerimento->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td>{{ $requerimento->usuario?->nome ?? 'Usuário removido' }}</td>
                            <td>{{ $requerimento->usuario?->tipo_pessoa_formatado ?? '—' }}</td>
                            <td>{{ $requerimento->objetoDoRequerimento }}</td>
                            <td style="text-align: center;">
                                <span class="badge badge-setor" title="{{ $requerimento->setor_nome }}">
                                    {{ $requerimento->setor?->setor_sigla ?? $requerimento->setor_sigla }}
                                </span>
                            </td>
                            <td class="req-col-objeto status-{{ Str::slug($requerimento->status ?? \App\Models\Requerimento::STATUS_PROTOCOLADO) }}" style="text-align: center;">
                                <span>
                                    {{ $requerimento->status ?? '-'}}
                                </span>
                            </td>
                            <td style="text-align: center; width: 120px;">
                                <span class="badge badge-setor border">
                                    <a href="{{ route('admin.historico', $requerimento->id) }}">Visualizar</a>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top: 1rem;">
            {{ $requerimentos->links() }}
        </div>
    @endif
</section>
@endsection
