<div class="acao-modal-ajuda-campo">
    <button
        type="button"
        class="acao-modal-ajuda-toggle"
        aria-label="Ajuda: {{ $tituloAjuda }}"
        aria-expanded="false"
        aria-controls="{{ $idAjuda }}"
        aria-describedby="{{ $idAjuda }}"
        data-ajuda-campo-toggle
    >
        <span aria-hidden="true">?</span>
    </button>
    <div id="{{ $idAjuda }}" class="acao-modal-ajuda-cartao" role="tooltip">
        <strong>{{ $tituloAjuda }}</strong>
        <p>{{ $descricaoAjuda }}</p>
    </div>
</div>
