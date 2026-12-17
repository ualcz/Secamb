@extends('layouts.app')

@section('title', 'Editar Modelo - ' . $modelo->setor_sigla)
@section('tag', 'Administração')

@section('content')
@vite('resources/css/admin/setor.css')
<style>
    main.container {
        max-width: 95% !important;
        width: 95% !important;
    }
    .campo-nao-salvo {
        border-color: #dc2626 !important;
        box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.15) !important;
    }
</style>

<div class="admin-card">
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; margin-bottom: 20px;">
        <div>
            <h2 style="font-size: 1.5rem; font-weight: 700; margin: 0; color: #111827;">
                Setor: {{ $modelo->setor_sigla }} &mdash; {{ $modelo->setor_nome }}
            </h2>
        </div>
        <div style="display: grid; grid-auto-flow: column; gap: 8px; align-items: center;">
            <a href="{{ route('admin.setores.visualizar-formulario', $modelo->id) }}"
               class="btn-voltar"
               title="Visualizar formulário"
               aria-label="Visualizar formulário"
               style="padding: 8px 10px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </a>
            <a href="{{ auth()->user()->role === 'admin' ? route('admin.setores.index') : route('setor.responsavel.dashboard', $modelo->id) }}" class="btn-voltar" id="btn-voltar-setor">
                &larr; Voltar
            </a>
        </div>
    </div>

    {{-- Feedback de mensagens e erros --}}
    @if(session('success'))
        <div style="background: #e6f4ea; color: #137333; padding: 12px 16px; margin-bottom: 20px; border: 1px solid #ceead6; border-radius: 6px;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div style="background: #fce8e6; color: #c5221f; padding: 12px 16px; margin-bottom: 20px; border: 1px solid #fad2cf; border-radius: 6px;">
            <ul style="margin: 0; padding-left: 20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Seção 1: Dados Gerais do Setor / Modelo --}}
    @include('admin.setor.partials.dados-gerais', ['modelo' => $modelo])

    {{-- Seção 2: Requerimentos e Documentos Obrigatórios --}}
    @include('admin.setor.partials.tabela-assuntos', ['modelo' => $modelo])
</div>

<script>
(function () {
    let alterado = false;
    const camposAlterados = new Set();
    const card = document.querySelector('.admin-card');

    function registrarAlteracao(el) {
        if (!el || el.id === 'buscar-usuario') return;
        alterado = true;
        const alvo = el.type === 'checkbox' ? (el.closest('label') || el) : el;
        camposAlterados.add(alvo);
    }

    if (card) {
        card.addEventListener('input', (e) => registrarAlteracao(e.target));
        card.addEventListener('change', (e) => registrarAlteracao(e.target));
        card.querySelectorAll('form').forEach((form) => {
            form.addEventListener('submit', () => {
                alterado = false;
                camposAlterados.forEach((alvo) => alvo.classList.remove('campo-nao-salvo'));
                camposAlterados.clear();
            });
        });
    }

    window.secambSetorTemAlteracao = () => alterado;
    window.secambSinalizarAlteracoes = function (mensagem) {
        camposAlterados.forEach((alvo) => alvo.classList.add('campo-nao-salvo'));
        if (typeof window.mostrarToast === 'function') {
            window.mostrarToast(mensagem || 'Existem alterações não salvas. Salve antes de continuar.', 'erro');
        }
    };

    const btnVoltar = document.getElementById('btn-voltar-setor');
    if (btnVoltar) {
        btnVoltar.addEventListener('click', (e) => {
            if (alterado) {
                e.preventDefault();
                window.secambSinalizarAlteracoes('Existem alterações não salvas. Salve antes de voltar.');
            }
        });
    }
})();

function toggleDocumentos(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'table-row' : 'none';
}
</script>
@endsection
