@extends('layouts.app')

@section('title', 'Auditoria do Sistema - SECAMB')
@section('tag', 'Administração')

@section('content')
@vite('resources/css/setor/consulta-requerimento.css')

<div class="dash-filter-card">
    <form method="GET" action="{{ route('admin.auditoria.index') }}" class="dash-filter-form">
        <div class="filter-grid" style="display:grid; grid-template-columns: 2fr 1fr 1fr auto; gap:1rem; align-items:end;">
            <div class="filter-group">
                <label class="filter-label">Evento ou detalhe</label>
                <input type="text" name="busca" value="{{ request('busca') }}" placeholder="Descrição, protocolo, IP..." class="input-filtro">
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
                <button type="submit" class="btn-filtrar">Filtrar</button>
                @if(request()->anyFilled(['busca', 'data_inicio', 'data_fim']))
                    <a href="{{ route('admin.auditoria.index') }}" class="btn-limpar">Limpar</a>
                @endif
            </div>
        </div>
    </form>
</div>

<section class="dash-section">
    <div class="consulta-section-heading">
        <h3 class="dash-section-title">Trilha de Auditoria</h3>
        <span>{{ $atividades->total() }} registro{{ $atividades->total() === 1 ? '' : 's' }}</span>
    </div>

    @if($atividades->isEmpty())
        <p style="color: #64748b; font-size: 0.875rem;">Nenhum evento registrado.</p>
    @else
        <div style="overflow-x: auto;">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th style="width: 150px;">Data/Hora</th>
                        <th>Ação</th>
                        <th>Responsável</th>
                        <th>Objeto</th>
                        <th>Detalhes / IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($atividades as $atividade)
                        <tr>
                            <td style="color: #64748b; font-size: 0.8125rem;">
                                {{ $atividade->created_at?->format('d/m/Y H:i:s') }}
                            </td>
                            <td><strong>{{ $atividade->description }}</strong></td>
                            <td>{{ $atividade->causer?->nome ?? 'Sistema' }}</td>
                            <td style="font-size: 0.8125rem;">
                                @if($atividade->subject_type)
                                    {{ class_basename($atividade->subject_type) }} #{{ $atividade->subject_id }}
                                @else
                                    —
                                @endif
                            </td>
                            <td style="font-size: 0.78rem; color: #475569; max-width: 340px; word-break: break-word;">
                                @if($atividade->properties && $atividade->properties->isNotEmpty())
                                    {{ $atividade->properties->map(fn ($v, $k) => $k . ': ' . (is_scalar($v) ? $v : json_encode($v)))->implode(' · ') }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <style>
            .secamb-paginacao nav {
                display: grid;
                gap: 10px;
                align-items: center;
            }
            .secamb-paginacao p {
                color: #64748b !important;
                font-size: 0.85rem;
                margin: 0;
            }
            .secamb-paginacao a,
            .secamb-paginacao span[aria-disabled="true"] > span,
            .secamb-paginacao span[aria-current="page"] > span {
                background-color: #ffffff !important;
                color: #334155 !important;
                border-color: #cbd5e1 !important;
                font-size: 0.85rem;
                font-weight: 600;
            }
            .secamb-paginacao a:hover {
                background-color: #f1f5f9 !important;
                color: #0f172a !important;
            }
            .secamb-paginacao span[aria-current="page"] > span {
                background-color: #2563eb !important;
                color: #ffffff !important;
                border-color: #2563eb !important;
            }
            .secamb-paginacao span[aria-disabled="true"] > span {
                background-color: #f8fafc !important;
                color: #94a3b8 !important;
            }
        </style>
        <div class="secamb-paginacao" style="margin-top: 1.25rem;">
            {{ $atividades->links() }}
        </div>
    @endif
</section>
@endsection
