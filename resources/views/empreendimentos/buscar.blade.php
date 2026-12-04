@extends('layouts.app')

@section('title', 'Buscar Empreendimento por CNPJ - SECAMB')
@section('tag', 'Empreendimentos')

@section('content')
@vite('resources/css/empreendimentos/form.css')

<div class="emp-container">

    <div style="margin-bottom: 20px;">
        <a href="{{ route('empreendimentos.index') }}" class="emp-btn-cancel" style="display: inline-flex; align-items: center; gap: 6px;">
            ← Voltar para Empreendimentos
        </a>
    </div>

    @if ($errors->any())
        <div class="emp-alert emp-alert-error">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div>
                <strong>Verifique os dados informados:</strong>
                <ul style="margin: 6px 0 0 18px; padding: 0;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="emp-form-card">
        <div class="emp-form-header">
            <h2>Buscar Empreendimento por CNPJ</h2>
            <p>Localize uma empresa já cadastrada na Secretaria Municipal de Meio Ambiente de Seabra para solicitar representação legal.</p>
        </div>

        <form method="GET" action="{{ route('empreendimentos.buscar') }}" class="emp-form-grid" style="align-items: end;">
            <div class="emp-form-group emp-col-8">
                <label for="cnpj">CNPJ do Empreendimento</label>
                <input
                    type="text"
                    id="cnpj"
                    name="cnpj"
                    class="emp-input"
                    value="{{ old('cnpj', request('cnpj')) }}"
                    placeholder="00.000.000/0000-00"
                    maxlength="18"
                    required
                >
            </div>
            <div class="emp-form-group emp-col-4">
                <button type="submit" class="emp-btn-submit" style="width: 100%; justify-content: center;">
                    Buscar CNPJ
                </button>
            </div>
        </form>

        @if(!empty($cnpjBusca))
            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">

            @if($empreendimento)
                <div class="emp-section" style="margin-bottom: 0;">
                    <h3 class="emp-section-title">Empreendimento Encontrado</h3>

                    <div class="emp-form-grid">
                        <div class="emp-form-group emp-col-8">
                            <span style="font-size: 0.78rem; color: #64748b; display: block;">Nome / Razão Social</span>
                            <strong style="font-size: 1rem; color: #0f172a;">{{ $empreendimento->nome }}</strong>
                        </div>
                        <div class="emp-form-group emp-col-4">
                            <span style="font-size: 0.78rem; color: #64748b; display: block;">CNPJ</span>
                            <strong>{{ $empreendimento->cnpj ?? 'Não informado' }}</strong>
                        </div>
                        <div class="emp-form-group emp-col-6">
                            <span style="font-size: 0.78rem; color: #64748b; display: block;">Atividade Principal</span>
                            <span>{{ $empreendimento->tipo_atividade ?? 'Não informada' }}</span>
                        </div>
                        <div class="emp-form-group emp-col-6">
                            <span style="font-size: 0.78rem; color: #64748b; display: block;">Localização</span>
                            <span>{{ $empreendimento->endereco_completo ?: 'Seabra - BA' }}</span>
                        </div>
                    </div>

                    @if($jaRepresenta)
                        <div class="emp-alert emp-alert-success" style="margin-top: 18px;">
                            <span>Você já possui vínculo de representação com este empreendimento.</span>
                        </div>
                        <div class="emp-form-actions">
                            <a href="{{ route('empreendimentos.index') }}" class="emp-btn-cancel">Meus Empreendimentos</a>
                            <a href="{{ route('requerimentos.cidadao.novo', ['empreendimento_id' => $empreendimento->id]) }}" class="emp-btn-submit">
                                Nova Requisição
                            </a>
                        </div>
                    @else
                        <form action="{{ route('empreendimentos.vincular', $empreendimento->id) }}" method="POST" style="margin-top: 20px;">
                            @csrf
                            <div class="emp-termo-box">
                                <div class="emp-termo-text">
                                    <strong>Declaração do Representante Legal:</strong><br>
                                    Declaro que possuo poderes legais para representar este empreendimento perante a Secretaria Municipal de Meio Ambiente de Seabra, respondendo administrativa, civil e penalmente pela veracidade das informações prestadas, conforme a Lei Municipal nº 498/2013, o Decreto Estadual nº 14.024/2012 e a Lei Federal nº 9.605/1998.
                                </div>
                                <label class="emp-termo-check">
                                    <input type="checkbox" name="termo_aceito" value="1" required>
                                    <span>Li e concordo com a Declaração do Representante Legal.</span>
                                </label>
                            </div>

                            <div class="emp-form-actions">
                                <a href="{{ route('empreendimentos.index') }}" class="emp-btn-cancel">Cancelar</a>
                                <button type="submit" class="emp-btn-submit">Solicitar Representação Legal</button>
                            </div>
                        </form>
                    @endif
                </div>
            @else
                <div class="emp-empty-state" style="padding: 24px 12px;">
                    <h3 style="margin: 0 0 8px 0; color: #1e293b;">Nenhum empreendimento encontrado para este CNPJ</h3>
                    <p style="margin: 0 0 16px 0; color: #64748b;">Caso a empresa ainda não esteja registrada no SECAMB, realize o cadastro inicial.</p>
                    <a href="{{ route('empreendimentos.create') }}" class="emp-btn-create">
                        ＋ Cadastrar Novo Empreendimento
                    </a>
                </div>
            @endif
        @endif
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cnpjInput = document.getElementById('cnpj');
        if (cnpjInput) {
            cnpjInput.addEventListener('input', function (e) {
                let v = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 14);
                v = v.slice(0, 12) + v.slice(12).replace(/\D/g, '').slice(0, 2);
                e.target.value = v.slice(0, 2)
                    + (v.length > 2 ? '.' + v.slice(2, 5) : '')
                    + (v.length > 5 ? '.' + v.slice(5, 8) : '')
                    + (v.length > 8 ? '/' + v.slice(8, 12) : '')
                    + (v.length > 12 ? '-' + v.slice(12, 14) : '');
            });
        }
    });
</script>
@endsection
