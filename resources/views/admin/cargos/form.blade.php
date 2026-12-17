@extends('layouts.app')

@section('title', ($cargo->exists ? 'Editar Cargo' : 'Novo Cargo') . ' - SECAMB')
@section('tag', 'Administração')

@section('content')
@vite('resources/css/setor/consulta-requerimento.css')
<style>
    main.container {
        max-width: 95% !important;
        width: 95% !important;
    }
</style>

<section class="dash-section" style="width: 100%;">
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
        <h2 class="dash-section-title" style="margin: 0;">
            {{ $cargo->exists ? 'Editar Cargo: ' . $cargo->nome : 'Novo Cargo' }}
        </h2>
        <a href="{{ route('admin.cargos.index') }}" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-size: 0.85rem; font-weight: 600;">
            ← Voltar
        </a>
    </div>

    <form action="{{ $cargo->exists ? route('admin.cargos.update', $cargo) : route('admin.cargos.store') }}" method="POST">
        @csrf
        @if($cargo->exists)
            @method('PUT')
        @endif

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 18px;">
            <div>
                <label class="filter-label" for="nome">Nome *</label>
                <input type="text" name="nome" id="nome" class="input-filtro" style="width: 100%;" value="{{ old('nome', $cargo->nome) }}" placeholder="Ex: Fiscal Ambiental" required>
            </div>

            <div>
                <label class="filter-label" for="descricao">Descrição</label>
                <input type="text" name="descricao" id="descricao" class="input-filtro" style="width: 100%;" value="{{ old('descricao', $cargo->descricao) }}" placeholder="Opcional">
            </div>

            <div style="grid-column: 1 / -1;">
                <label style="display: inline-block; font-size: 0.875rem; cursor: pointer;">
                    <input type="checkbox" name="ativo" value="1" {{ old('ativo', $cargo->ativo ?? true) ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                    Cargo ativo <x-help-tooltip texto="Quando desmarcado, este cargo não pode ser atribuído a novos usuários." />
                </label>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: center; margin-bottom: 12px;">
            <strong style="font-size: 0.92rem; color: #0f172a;">
                Permissões * <x-help-tooltip texto="Defina exatamente o que este cargo pode executar ou use os presets ao lado para preencher rapidamente." />
            </strong>
            <div style="display: grid; grid-auto-flow: column; gap: 6px;">
                <button type="button" onclick="selecionarPreset('enxuto')" style="padding: 5px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-size: 0.78rem; cursor: pointer;">Enxuto</button>
                <button type="button" onclick="selecionarPreset('analista')" style="padding: 5px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-size: 0.78rem; cursor: pointer;">Analista</button>
                <button type="button" onclick="selecionarPreset('decisor')" style="padding: 5px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; font-size: 0.78rem; cursor: pointer;">Decisor</button>
                <button type="button" onclick="selecionarPreset('admin')" style="padding: 5px 10px; border: 1px solid #bfdbfe; border-radius: 6px; background: #eff6ff; color: #1d4ed8; font-size: 0.78rem; font-weight: 600; cursor: pointer;">Admin</button>
            </div>
        </div>

        @php
            $selecionadas = old('permissoes', $cargo->permissoes ?? []);
        @endphp

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 10px; margin-bottom: 20px;">
            @foreach($permissoesCatalogo as $chave => $meta)
                <label style="display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 8px; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc; cursor: pointer; font-size: 0.85rem; color: #0f172a;">
                    <input
                        type="checkbox"
                        name="permissoes[]"
                        value="{{ $chave }}"
                        class="perm-checkbox"
                        {{ in_array($chave, $selecionadas, true) ? 'checked' : '' }}
                        style="margin: 0;"
                    >
                    <span><strong>{{ $meta['rotulo'] }}</strong>@if(!empty($meta['descricao']))<x-help-tooltip :texto="$meta['descricao']" />@endif</span>
                </label>
            @endforeach
        </div>

        <div style="text-align: right; border-top: 1px solid #f1f5f9; padding-top: 14px;">
            <a href="{{ route('admin.cargos.index') }}" style="display: inline-block; padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600; margin-right: 8px;">Cancelar</a>
            <button type="submit" style="background: #059669; color: #fff; border: none; border-radius: 6px; padding: 9px 20px; font-weight: 600; cursor: pointer;">
                Salvar
            </button>
        </div>
    </form>
</section>

<script>
function selecionarPreset(tipo) {
    const presets = {
        enxuto: ['processo.triar', 'processo.distribuir', 'processo.analisar', 'processo.vistoriar', 'processo.prorrogar', 'processo.encaminhar', 'processo.decidir', 'licenca.emitir', 'dom.publicar', 'alerta.enviar'],
        analista: ['processo.triar', 'processo.analisar', 'processo.vistoriar', 'processo.prorrogar', 'processo.encaminhar', 'alerta.enviar'],
        decisor: ['processo.triar', 'processo.distribuir', 'processo.analisar', 'processo.vistoriar', 'processo.prorrogar', 'processo.encaminhar', 'processo.decidir', 'licenca.emitir', 'dom.publicar', 'alerta.enviar', 'setor.configurar'],
        admin: ['sistema.admin']
    };
    const lista = presets[tipo] || [];
    document.querySelectorAll('.perm-checkbox').forEach(cb => {
        cb.checked = lista.includes(cb.value);
    });
}
</script>
@endsection
