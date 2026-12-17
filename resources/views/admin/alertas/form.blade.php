@extends('layouts.app')

@section('title', ($regra->exists ? 'Editar Regra de Alerta' : 'Nova Regra de Alerta') . ' - SECAMB')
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
            {{ $regra->exists ? 'Editar Regra' : 'Nova Regra de Alerta' }}
        </h2>
        <a href="{{ route('admin.alertas.index') }}" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-size: 0.85rem; font-weight: 600;">
            ← Voltar
        </a>
    </div>

    <form action="{{ $regra->exists ? route('admin.alertas.update', $regra) : route('admin.alertas.store') }}" method="POST" style="display: grid; gap: 14px;">
        @csrf
        @if($regra->exists)
            @method('PUT')
        @endif

        <div>
            <label class="filter-label" for="nome">Nome *</label>
            <input type="text" name="nome" id="nome" class="input-filtro" style="width: 100%;" value="{{ old('nome', $regra->nome) }}" placeholder="Ex: Lembrete 5 dias" required>
        </div>

        <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 12px;">
            <div>
                <label class="filter-label" for="gatilho" style="display: block; margin-bottom: 6px; white-space: nowrap;">Gatilho * <x-help-tooltip texto="Evento do sistema que dispara este alerta automaticamente." /></label>
                <select name="gatilho" id="gatilho" class="input-filtro" style="width: 100%;" required>
                    @foreach($gatilhos as $chave => $rotulo)
                        <option value="{{ $chave }}" {{ old('gatilho', $regra->gatilho) === $chave ? 'selected' : '' }}>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="filter-label" for="dias_antecedencia" style="display: block; margin-bottom: 6px; white-space: nowrap;">Dias antes <x-help-tooltip texto="Quantidade de dias antes do vencimento para disparar alertas agendados." /></label>
                <input type="number" name="dias_antecedencia" id="dias_antecedencia" class="input-filtro" style="width: 100%;" min="1" max="365" value="{{ old('dias_antecedencia', $regra->dias_antecedencia) }}">
            </div>
            <div>
                <label class="filter-label" for="severidade" style="display: block; margin-bottom: 6px; white-space: nowrap;">Severidade * <x-help-tooltip texto="Define o nível de destaque visual do alerta para o cidadão." /></label>
                <select name="severidade" id="severidade" class="input-filtro" style="width: 100%;" required>
                    @foreach($severidades as $chave => $rotulo)
                        <option value="{{ $chave }}" {{ old('severidade', $regra->severidade) === $chave ? 'selected' : '' }}>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="filter-label" for="titulo_template">Título *</label>
            <input type="text" name="titulo_template" id="titulo_template" class="input-filtro" style="width: 100%;" value="{{ old('titulo_template', $regra->titulo_template) }}" required>
        </div>

        @php
            $gatilhoAtual = old('gatilho', $regra->gatilho);
            $statusAlvoSelecionados = old('status_alvo', $regra->status_alvo ?? []);
        @endphp
        <div id="box-status-alvo" style="display: {{ $gatilhoAtual === 'status_alterado' ? 'block' : 'none' }}; padding: 12px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc;">
            <label class="filter-label" style="margin-bottom: 6px; display: block; white-space: nowrap;">Status que disparam este alerta <x-help-tooltip texto="Marque os status desejados ou deixe todos desmarcados para disparar em qualquer mudança de status." /></label>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 6px;">
                @foreach($statusDisponiveis as $statusItem)
                    <label style="display: block; font-size: 0.83rem; cursor: pointer;">
                        <input
                            type="checkbox"
                            name="status_alvo[]"
                            value="{{ $statusItem }}"
                            {{ in_array($statusItem, $statusAlvoSelecionados, true) ? 'checked' : '' }}
                            style="vertical-align: middle; margin-right: 6px;"
                        >
                        {{ $statusItem }}
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label class="filter-label" for="mensagem_template" style="display: block; margin-bottom: 6px; white-space: nowrap;">Mensagem * <x-help-tooltip texto="Use as variáveis abaixo para preencher automaticamente protocolo, status, despacho e prazos no texto." /></label>
            <textarea name="mensagem_template" id="mensagem_template" rows="3" class="input-filtro" style="width: 100%;" required>{{ old('mensagem_template', $regra->mensagem_template) }}</textarea>
            <div style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">
                Variáveis: <code>{protocolo}</code>, <code>{objeto}</code>, <code>{status}</code>, <code>{observacao}</code>, <code>{documento}</code>, <code>{prazo_final}</code>, <code>{dias_restantes}</code>, <code>{licenca}</code>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(3, max-content); gap: 18px;">
            <label style="display: inline-block; font-size: 0.875rem; cursor: pointer;">
                <input type="checkbox" name="notificacao_interna" value="1" {{ old('notificacao_interna', $regra->notificacao_interna) ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                Portal
            </label>
            <label style="display: inline-block; font-size: 0.875rem; cursor: pointer;">
                <input type="checkbox" name="enviar_email" value="1" {{ old('enviar_email', $regra->enviar_email) ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                E-mail
            </label>
            <label style="display: inline-block; font-size: 0.875rem; cursor: pointer;">
                <input type="checkbox" name="ativo" value="1" {{ old('ativo', $regra->ativo) ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                Ativa
            </label>
        </div>

        <div style="text-align: right; border-top: 1px solid #f1f5f9; padding-top: 14px;">
            <a href="{{ route('admin.alertas.index') }}" style="display: inline-block; padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600; margin-right: 8px;">Cancelar</a>
            <button type="submit" style="background: #059669; color: #fff; border: none; border-radius: 6px; padding: 9px 20px; font-weight: 600; cursor: pointer;">
                Salvar
            </button>
        </div>
    </form>
</section>

<script>
document.getElementById('gatilho')?.addEventListener('change', function () {
    const box = document.getElementById('box-status-alvo');
    if (box) {
        box.style.display = this.value === 'status_alterado' ? 'block' : 'none';
    }
});
</script>
@endsection
