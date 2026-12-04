@extends('layouts.app')

@section('title', 'Cargos - SECAMB')
@section('tag', 'Configurações')

@section('content')
@vite('resources/css/setor/consulta-requerimento.css')

<section class="dash-section">
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
        <h2 class="dash-section-title" style="margin: 0;">Cargos</h2>
        <div style="display: grid; grid-auto-flow: column; gap: 8px;">
            <a href="{{ route('admin.users.index') }}" style="padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; color: #334155; text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                Usuários
            </a>
            <a href="{{ route('admin.cargos.create') }}" style="background: #2563eb; color: #fff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                + Novo cargo
            </a>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Cargo</th>
                    <th>Permissões</th>
                    <th style="text-align: center;">Servidores</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center;">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cargos as $cargo)
                    <tr>
                        <td><strong>{{ $cargo->nome }}</strong></td>
                        <td>
                            @foreach($cargo->permissoes ?? [] as $perm)
                                <span style="display: inline-block; margin: 2px 3px 2px 0; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 2px 8px; border-radius: 9999px; font-size: 0.72rem; font-weight: 600;">
                                    {{ $permissoesCatalogo[$perm]['rotulo'] ?? $perm }}
                                </span>
                            @endforeach
                        </td>
                        <td style="text-align: center; font-weight: 700;">{{ $cargo->usuarios_count }}</td>
                        <td style="text-align: center;">
                            @if($cargo->ativo)
                                <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Ativo</span>
                            @else
                                <span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Inativo</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="{{ route('admin.cargos.edit', $cargo) }}" style="color: #1d4ed8; font-weight: 600; text-decoration: none; margin-right: 10px;">Editar</a>
                            <form action="{{ route('admin.cargos.destroy', $cargo) }}" method="POST" style="display: inline;" onsubmit="return confirm('Excluir o cargo {{ addslashes($cargo->nome) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: none; border: none; color: #dc2626; font-weight: 600; cursor: pointer; padding: 0;">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: #64748b; padding: 20px;">Nenhum cargo cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
