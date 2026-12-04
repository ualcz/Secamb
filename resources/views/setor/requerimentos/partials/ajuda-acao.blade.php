@php($ajudaAcao = $ajudasAcoes->get($chaveAjuda))

<button
    type="button"
    class="acao-botao-ajuda"
    data-acao-ajuda
    data-ajuda-chave="{{ $chaveAjuda }}"
    data-ajuda-titulo="{{ $ajudaAcao->titulo }}"
    data-ajuda-descricao="{{ $ajudaAcao->descricao }}"
    title="{{ $ajudaAcao->descricao }}"
    aria-label="Ajuda: {{ $ajudaAcao->titulo }}"
    aria-haspopup="dialog"
    aria-controls="modal-ajuda-acao"
>
    <span aria-hidden="true">?</span>
</button>
