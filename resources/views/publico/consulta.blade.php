@extends('layouts.app')

@section('title', 'Consulta Pública - SECAMB')
@section('tag', 'Transparência')

@section('content')
<div style="max-width: 980px; margin: 0 auto 48px; padding: 0 16px;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div>
                <p style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #059669; margin: 0 0 6px 0;">
                    Transparência Pública · Prefeitura Municipal de Seabra
                </p>
                <h1 style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin: 0 0 6px 0;">
                    Consulta Pública de Processos e Licenças Ambientais
                </h1>
                <p style="color: #64748b; font-size: 0.9rem; margin: 0;">
                    Pesquise por número de protocolo, número da licença, CNPJ ou nome do empreendimento. Dados pessoais de pessoas físicas são protegidos conforme a LGPD.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('consulta-publica.index') }}" style="display: flex; gap: 10px; margin-top: 20px; flex-wrap: wrap;">
            <input
                type="text"
                name="q"
                value="{{ $termo }}"
                placeholder="Ex: 2026/15, LO 001/2026, 00.000.000/0001-00 ou nome da empresa"
                style="flex: 1; min-width: 240px; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem;"
                required
            >
            <button type="submit" style="background: #0284c7; color: #fff; border: none; border-radius: 8px; padding: 11px 22px; font-weight: 600; cursor: pointer;">
                Consultar
            </button>
        </form>
    </div>

    @if($termo !== '')
        @if($resultados->isEmpty())
            <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 28px; text-align: center; color: #64748b;">
                Nenhum processo ou licença encontrado para <strong>"{{ $termo }}"</strong>.
            </div>
        @endif

        @foreach($resultados as $item)
            <article style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 22px; margin-bottom: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 14px;">
                    <div>
                        <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Protocolo Nº</span>
                        <h2 style="margin: 2px 0 0; font-size: 1.2rem; color: #1e40af;">{{ $item->numero_protocolo ?: '#' . $item->id }}</h2>
                    </div>
                    <span style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; padding: 5px 12px; border-radius: 9999px; font-size: 0.8rem; font-weight: 700;">
                        {{ $item->status }}
                    </span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; font-size: 0.875rem;">
                    <div>
                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Modalidade / Objeto</span>
                        <strong style="color: #0f172a;">{{ $item->tipo_processo_formatado }}</strong>
                    </div>
                    <div>
                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Empreendimento / Titular</span>
                        <strong style="color: #0f172a;">{{ \App\Http\Controllers\ConsultaPublicaController::mascararTitularPublico($item) }}</strong>
                    </div>
                    <div>
                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Localidade</span>
                        <span>{{ $item->empreendimento?->bairro ? $item->empreendimento->bairro . ' · ' : '' }}{{ $item->empreendimento?->cidade ?? 'Seabra' }}/{{ $item->empreendimento?->estado ?? 'BA' }}</span>
                    </div>
                    <div>
                        <span style="color: #64748b; display: block; font-size: 0.75rem;">Setor / Entrada</span>
                        <span>{{ $item->setor_sigla }} · {{ $item->created_at?->format('d/m/Y') }}</span>
                    </div>
                </div>

                @if($item->licenca_numero)
                    <div style="margin-top: 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 14px; display: flex; gap: 18px; flex-wrap: wrap; font-size: 0.85rem;">
                        <div><strong>Licença Emitida:</strong> {{ $item->licenca_numero }}</div>
                        @if($item->licenca_emitida_em)
                            <div><strong>Emissão:</strong> {{ $item->licenca_emitida_em->format('d/m/Y') }}</div>
                        @endif
                        @if($item->licenca_validade)
                            <div><strong>Validade:</strong> {{ $item->licenca_validade->format('d/m/Y') }}</div>
                        @endif
                    </div>
                @endif

                @if($item->extrato_dom_edicao)
                    <div style="margin-top: 10px; font-size: 0.8rem; color: #475569;">
                        <strong>Diário Oficial:</strong> Edição {{ $item->extrato_dom_edicao }} ({{ $item->extrato_dom_publicado_em?->format('d/m/Y') }})
                    </div>
                @endif

                @if($item->codigo_verificacao)
                    <div style="margin-top: 12px; font-size: 0.78rem; color: #64748b;">
                        Código verificador: <code>{{ $item->codigo_verificacao }}</code>
                    </div>
                @endif
            </article>
        @endforeach
    @endif
</div>
@endsection
