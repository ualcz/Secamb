@extends('layouts.app')

@section('title', 'Alertas - SECAMB')
@section('tag', 'Configurações')

@section('content')
@vite('resources/css/setor/consulta-requerimento.css')

<section class="dash-section">
    <div style="display: grid; grid-template-columns: 1fr auto; gap: 12px; align-items: center; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
        <h2 class="dash-section-title" style="margin: 0;">Alertas</h2>
        <div style="display: grid; grid-auto-flow: column; gap: 8px;">
            <form action="{{ route('admin.alertas.executar') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" style="padding: 8px 14px; border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer;">
                    Verificar agora
                </button>
            </form>
            <a href="{{ route('admin.alertas.create') }}" style="background: #2563eb; color: #fff; padding: 8px 16px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                + Nova regra
            </a>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Regra</th>
                    <th>Gatilho</th>
                    <th style="text-align: center;">Antecedência</th>
                    <th style="text-align: center;">Canais</th>
                    <th style="text-align: center;">Status</th>
                    <th style="text-align: center;">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($regras as $regra)
                    <tr>
                        <td><strong>{{ $regra->nome }}</strong></td>
                        <td style="font-size: 0.85rem;">{{ $gatilhos[$regra->gatilho] ?? $regra->gatilho }}</td>
                        <td style="text-align: center;">
                            {{ $regra->dias_antecedencia ? $regra->dias_antecedencia . ' dia(s)' : 'Imediato' }}
                        </td>
                        <td style="text-align: center; font-size: 0.8rem;">
                            {{ $regra->notificacao_interna ? 'Portal' : '' }}
                            {{ $regra->notificacao_interna && $regra->enviar_email ? ' + ' : '' }}
                            {{ $regra->enviar_email ? 'E-mail' : '' }}
                        </td>
                        <td style="text-align: center;">
                            @if($regra->ativo)
                                <span style="background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Ativa</span>
                            @else
                                <span style="background: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">Inativa</span>
                            @endif
                        </td>
                        <td style="text-align: center; white-space: nowrap;">
                            <a href="{{ route('admin.alertas.edit', $regra) }}" style="color: #1d4ed8; font-weight: 600; text-decoration: none; margin-right: 10px;">Editar</a>
                            <form action="{{ route('admin.alertas.destroy', $regra) }}" method="POST" style="display: inline;" onsubmit="return confirm('Excluir a regra {{ addslashes($regra->nome) }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: none; border: none; color: #dc2626; font-weight: 600; cursor: pointer; padding: 0;">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px; color: #64748b;">Nenhuma regra cadastrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
