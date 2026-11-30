<dialog id="modal-tecnicos-responsaveis" class="acao-modal acao-modal-detalhes" aria-labelledby="titulo-modal-tecnicos">
    <div class="acao-modal-cabecalho">
        <div>
            <p class="acao-modal-etiqueta">Empreendimento vinculado</p>
            <h3 id="titulo-modal-tecnicos">Técnico responsável</h3>
        </div>
        <button type="button" class="acao-modal-fechar" data-modal-close aria-label="Fechar técnicos responsáveis">&times;</button>
    </div>

    <div class="acao-modal-conteudo">
        @if($requerimento->empreendimento->tecnicos->isNotEmpty())
            <div class="tecnicos-responsaveis-lista">
                @foreach($requerimento->empreendimento->tecnicos as $tecnico)
                    <section class="tecnico-responsavel-card">
                        <h3>{{ $tecnico->nome }}</h3>
                        <div class="tecnico-responsavel-dados">
                            <div class="info-grupo">
                                <span class="info-label">CPF</span>
                                <span class="info-valor">{{ $tecnico->cpf ?: 'Não informado' }}</span>
                            </div>
                            <div class="info-grupo">
                                <span class="info-label">E-mail</span>
                                <span class="info-valor">{{ $tecnico->email ?: 'Não informado' }}</span>
                            </div>
                            <div class="info-grupo">
                                <span class="info-label">Celular / WhatsApp</span>
                                <span class="info-valor">{{ $tecnico->celular ?: 'Não informado' }}</span>
                            </div>
                            <div class="info-grupo">
                                <span class="info-label">Tipo de cadastro</span>
                                <span class="info-valor">{{ $tecnico->tipo_pessoa_formatado }}</span>
                            </div>
                            @if($tecnico->pivot->created_at)
                                <div class="info-grupo">
                                    <span class="info-label">Vinculado em</span>
                                    <span class="info-valor">{{ $tecnico->pivot->created_at->format('d/m/Y') }}</span>
                                </div>
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>
        @else
            <p class="texto-vazio">Nenhum técnico responsável está vinculado a este empreendimento.</p>
        @endif
    </div>
</dialog>
