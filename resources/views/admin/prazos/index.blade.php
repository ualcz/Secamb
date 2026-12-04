@extends('layouts.app')

@section('title', 'Prazos e Estrutura - SECAMB')
@section('tag', 'Configurações')

@section('content')
@vite('resources/css/setor/consulta-requerimento.css')

<section class="dash-section" style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
        <h2 class="dash-section-title" style="margin: 0;">Prazos e Estrutura</h2>
    </div>

    <form action="{{ route('admin.prazos.update') }}" method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
        @csrf
        @method('PUT')

        <div>
            <label class="filter-label" for="prazo_padrao_complementacao_dias">Prazo padrão (dias)</label>
            <input
                type="number"
                name="prazo_padrao_complementacao_dias"
                id="prazo_padrao_complementacao_dias"
                class="input-filtro"
                style="width: 100%;"
                min="1"
                max="365"
                value="{{ old('prazo_padrao_complementacao_dias', $config->prazo_padrao_complementacao_dias) }}"
                required
            >
        </div>

        <div>
            <label class="filter-label" for="modo_operacao">Modelo de fluxo</label>
            <select name="modo_operacao" id="modo_operacao" class="input-filtro" style="width: 100%;">
                <option value="enxuto" {{ $config->modo_operacao === 'enxuto' ? 'selected' : '' }}>Enxuto</option>
                <option value="hierarquico" {{ $config->modo_operacao === 'hierarquico' ? 'selected' : '' }}>Hierárquico</option>
            </select>
        </div>

        <div>
            <label class="filter-label" for="nome_prefeitura">Prefeitura</label>
            <input type="text" name="nome_prefeitura" id="nome_prefeitura" class="input-filtro" style="width: 100%;" value="{{ old('nome_prefeitura', $config->nome_prefeitura) }}">
        </div>

        <div>
            <label class="filter-label" for="sigla_orgao">Sigla do órgão</label>
            <input type="text" name="sigla_orgao" id="sigla_orgao" class="input-filtro" style="width: 100%;" value="{{ old('sigla_orgao', $config->sigla_orgao) }}">
        </div>

        <div style="grid-column: 1 / -1; display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; padding-top: 8px; border-top: 1px solid #f1f5f9;">
            <label style="display: inline-block; font-size: 0.875rem; color: #1e293b; cursor: pointer;">
                <input type="checkbox" name="bloquear_autohomologacao" value="1" {{ $config->bloquear_autohomologacao ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                Bloquear autohomologação no modo hierárquico
            </label>

            <button type="submit" style="background: #059669; color: #fff; border: none; border-radius: 6px; padding: 9px 20px; font-weight: 600; cursor: pointer;">
                Salvar
            </button>
        </div>
    </form>
</section>
@endsection
