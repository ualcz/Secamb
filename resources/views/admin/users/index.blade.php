@extends('layouts.app')

@section('title', 'Usuários - SECAMB')
@section('tag', 'Administração')

@section('content')
    <style>
        {!! file_get_contents(resource_path('css/admin/users-table.css')) !!}
    </style>

<style>
    .modal {
  position: fixed;
  top: 0; left: 0;
  width: 100%; height: 100%;
  background: rgba(0,0,0,0.4);
  backdrop-filter: blur(4px); /* desfoca o fundo */
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 999;
}

.modal.hidden {
  display: none;
}

.modal-content {
  background: #fff;
  padding: 20px;
  border-radius: 8px;
  max-width: 600px;
  width: 100%;
}

</style>
<section class="dash-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <div>
            <h2 style="font-size: 1.5rem; font-weight: 700; margin: 0; color: #111827;">Usuários</h2>
        </div>
        <div style="display: flex; gap: 10px; align-items: center;">
            <button type="button" class="btn-acao" style="cursor:pointer;" onclick="openModalUser()">
                ＋ Novo usuário
            </button>
        </div>
    </div>
        <div style="overflow-x: auto;">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Perfil</th>
                        <th>Cargo / Permissões</th>
                        <th>Setores</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($usuarios as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->nome }}</strong>
                                @if(!$user->ativo)
                                    <span style="font-size: 0.72rem; color: #b91c1c; font-weight: 700;">(Inativo)</span>
                                @endif
                            </td>
                            <td>{{ $user->email }}</td>
                            @if ($user->role == 'servidor')
                                <td>Servidor Municipal</td>
                            @elseif ($user->role == 'admin')
                                <td>Administrador</td>
                            @else
                                <td>{{ ucfirst($user->role) }}</td>
                            @endif
                            <td>{{ $user->cargo?->nome ?? 'Acesso padrão' }}</td>
                            <td>
                                @if($user->setoresSobResponsabilidade->isNotEmpty())
                                    {{ $user->setoresSobResponsabilidade->pluck('setor_sigla')->implode(', ') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($user->ativo)
                                    <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Ativo</span>
                                @else
                                    <span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Inativo</span>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                <a href="{{ route('admin.users.edit', $user) }}" style="color: #1d4ed8; font-weight: 600; text-decoration: none; margin-right: 10px;">Editar</a>
                                @if((int) auth()->id() !== (int) $user->id)
                                    <form action="{{ route('admin.users.toggle-ativo', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('{{ $user->ativo ? 'Desativar' : 'Ativar' }} o usuário {{ addslashes($user->nome) }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" style="background: none; border: none; color: {{ $user->ativo ? '#dc2626' : '#059669' }}; font-weight: 600; cursor: pointer; padding: 0;">
                                            {{ $user->ativo ? 'Desativar' : 'Ativar' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
</section>

<script>
    function openModalUser() {
        document.getElementById('modalUser').classList.remove('hidden');
    }

    function closeModalUser() {
        document.getElementById('modalUser').classList.add('hidden');
    }
</script>
@include('admin.users.register')
@endsection