@extends('layouts.app')

@section('title', 'Editar Usuário - SECAMB')
@section('tag', 'Configurações')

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
        <h2 class="dash-section-title" style="margin: 0;">Editar Usuário</h2>
        <a href="{{ route('admin.users.index') }}" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-size: 0.85rem; font-weight: 600;">
            ← Voltar
        </a>
    </div>

    <form action="{{ route('admin.users.update', $usuario) }}" method="POST" style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
        @csrf
        @method('PUT')

        <div>
            <label class="filter-label" for="nome">Nome *</label>
            <input type="text" name="nome" id="nome" class="input-filtro" style="width: 100%;" value="{{ old('nome', $usuario->nome) }}" required>
        </div>

        <div>
            <label class="filter-label" for="email">E-mail *</label>
            <input type="email" name="email" id="email" class="input-filtro" style="width: 100%;" value="{{ old('email', $usuario->email) }}" required>
        </div>

        <div>
            <label class="filter-label" for="role">Perfil *</label>
            <select name="role" id="role" class="input-filtro" style="width: 100%;">
                <option value="servidor" {{ old('role', $usuario->role) === 'servidor' ? 'selected' : '' }}>Servidor</option>
                <option value="admin" {{ old('role', $usuario->role) === 'admin' ? 'selected' : '' }}>Administrador</option>
            </select>
        </div>

        <div>
            <label class="filter-label" for="cargo_id">Cargo</label>
            <select name="cargo_id" id="cargo_id" class="input-filtro" style="width: 100%;">
                <option value="">Padrão (completo)</option>
                @foreach($cargos as $cargo)
                    <option value="{{ $cargo->id }}" {{ (string) old('cargo_id', $usuario->cargo_id) === (string) $cargo->id ? 'selected' : '' }}>
                        {{ $cargo->nome }}{{ !$cargo->ativo ? ' (Inativo)' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div style="grid-column: 1 / -1;">
            <label class="filter-label">Setores</label>
            @php
                $setoresAtuais = old('setores', $usuario->setoresSobResponsabilidade->pluck('id')->all());
            @endphp
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 8px; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc;">
                @foreach($setores as $setor)
                    <label style="display: block; font-size: 0.85rem; cursor: pointer;">
                        <input type="checkbox" name="setores[]" value="{{ $setor->id }}" {{ in_array($setor->id, $setoresAtuais) ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                        {{ $setor->setor_sigla }} — {{ $setor->setor_nome }}
                    </label>
                @endforeach
            </div>
        </div>

        <div style="grid-column: 1 / -1;">
            <label style="display: inline-block; font-size: 0.875rem; cursor: pointer;">
                <input type="checkbox" name="ativo" value="1" {{ old('ativo', $usuario->ativo) ? 'checked' : '' }} style="vertical-align: middle; margin-right: 6px;">
                Ativo
            </label>
        </div>

        <div style="grid-column: 1 / -1; text-align: right; border-top: 1px solid #f1f5f9; padding-top: 14px;">
            <a href="{{ route('admin.users.index') }}" style="display: inline-block; padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 6px; text-decoration: none; color: #334155; font-weight: 600; margin-right: 8px;">Cancelar</a>
            <button type="submit" style="background: #059669; color: #fff; border: none; border-radius: 6px; padding: 9px 20px; font-weight: 600; cursor: pointer;">
                Salvar
            </button>
        </div>
    </form>
</section>
@endsection
