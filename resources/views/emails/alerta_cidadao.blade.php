<x-mail::message>
# {{ $tituloAlerta }}

Olá, **{{ $requerimento->usuario?->nome ?? 'Requerente' }}**.

<x-mail::panel>
{!! nl2br(e($mensagemAlerta)) !!}
</x-mail::panel>

**Protocolo:** {{ $requerimento->numero_protocolo ?: '#' . $requerimento->id }}  
**Objeto:** {{ $requerimento->tipo_processo_formatado }}

@if($urlDestino)
<x-mail::button :url="$urlDestino">
Acessar Processo no SECAMB
</x-mail::button>
@endif

Atenciosamente,<br>
**{{ config('app.name') }}**
</x-mail::message>
