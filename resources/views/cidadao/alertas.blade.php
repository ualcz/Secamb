@extends('layouts.app')

@section('title', 'Meus Alertas - SECAMB')
@section('tag', 'Cidadão')

@section('content')
<div style="max-width: 920px; margin: 0 auto 40px; padding: 0 16px;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <h1 style="margin: 0 0 4px; font-size: 1.4rem; color: #0f172a;">Central de Alertas e Prazos</h1>
            <p style="margin: 0; font-size: 0.875rem; color: #64748b;">
                Avisos automáticos e comunicados enviados pela Secretaria sobre seus documentos, prazos e licenças.
            </p>
        </div>
        @if($naoLidas > 0)
            <form action="{{ route('cidadao.alertas.ler-todas') }}" method="POST" style="margin: 0;">
                @csrf
                <button type="submit" style="background: #0284c7; color: #fff; border: none; border-radius: 8px; padding: 8px 14px; font-weight: 600; font-size: 0.85rem; cursor: pointer;">
                    Marcar todos como lidos ({{ $naoLidas }})
                </button>
            </form>
        @endif
    </div>

    @forelse($notificacoes as $alerta)
        @php
            $cores = match ($alerta->severidade) {
                'urgente' => ['borda' => '#dc2626', 'fundo' => '#fef2f2', 'badge' => '#fee2e2', 'texto' => '#991b1b', 'label' => 'Urgente'],
                'aviso'   => ['borda' => '#d97706', 'fundo' => '#fffbeb', 'badge' => '#fef3c7', 'texto' => '#92400e', 'label' => 'Aviso'],
                default   => ['borda' => '#0284c7', 'fundo' => '#f0f9ff', 'badge' => '#e0f2fe', 'texto' => '#075985', 'label' => 'Informativo'],
            };
        @endphp
        <article style="background: {{ $alerta->lida_em ? '#ffffff' : $cores['fundo'] }}; border: 1px solid #e2e8f0; border-left: 4px solid {{ $cores['borda'] }}; border-radius: 10px; padding: 18px; margin-bottom: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                        <span style="background: {{ $cores['badge'] }}; color: {{ $cores['texto'] }}; padding: 2px 8px; border-radius: 9999px; font-size: 0.72rem; font-weight: 700;">
                            {{ $cores['label'] }}
                        </span>
                        @if(!$alerta->lida_em)
                            <span style="background: #2563eb; color: #fff; padding: 2px 7px; border-radius: 9999px; font-size: 0.7rem; font-weight: 700;">Novo</span>
                        @endif
                        <small style="color: #64748b;">{{ $alerta->created_at?->format('d/m/Y H:i') }}</small>
                    </div>
                    <h3 style="margin: 0 0 6px; font-size: 1rem; color: #0f172a;">{{ $alerta->titulo }}</h3>
                    <p style="margin: 0; font-size: 0.9rem; color: #334155;">{{ $alerta->mensagem }}</p>
                </div>

                <div style="display: flex; gap: 8px; align-items: center;">
                    @php
                        $linkAcao = $alerta->url
                            ?: ($alerta->requerimento_id
                                ? route('requerimentos.cidadao.visualizar', $alerta->requerimento_id)
                                : route('requerimentos.cidadao.meusRequerimentos'));
                    @endphp
                    <a href="{{ $linkAcao }}" style="padding: 7px 12px; background: #059669; color: #fff; border-radius: 6px; text-decoration: none; font-size: 0.82rem; font-weight: 600;">
                        Acessar ação
                    </a>
                    @if(!$alerta->lida_em)
                        <form action="{{ route('cidadao.alertas.ler', $alerta) }}" method="POST" style="margin: 0;">
                            @csrf
                            <button type="submit" style="padding: 7px 12px; background: #fff; border: 1px solid #cbd5e1; color: #334155; border-radius: 6px; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                                Marcar lida
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 32px; text-align: center; color: #64748b;">
            Você não possui alertas no momento.
        </div>
    @endforelse

    <div style="margin-top: 14px;">
        {{ $notificacoes->links() }}
    </div>
</div>
@endsection
