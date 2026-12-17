{{-- 1. DADOS GERAIS DO SETOR --}}
<div class="secao-bloco">
    <div style="margin-bottom: 16px;">
        <h3 style="margin: 0 0 4px 0; font-size: 1.15rem; font-weight: 700; color: #1e293b;">
            1. Dados Gerais do Setor
        </h3>
    </div>

    <form action="{{ route('admin.setores.update', $modelo->id) }}" method="POST" style="width: 100%; max-width: none;">
        @csrf
        @method('PUT')

        <div class="grid-dados-gerais" style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 14px; width: 100%; max-width: none !important;">
            {{-- Sigla do Setor --}}
            <div class="form-group col-span-3" style="grid-column: span 3;">
                <label for="setor_sigla">Sigla do Setor:*</label>
                <input type="text" id="setor_sigla" name="setor_sigla" style="width: 100%; box-sizing: border-box;" value="{{ old('setor_sigla', $modelo->setor_sigla) }}" placeholder="Ex: SECAMB" required>
            </div>

            {{-- Nome Completo do Setor --}}
            <div class="form-group col-span-9" style="grid-column: span 9;">
                <label for="setor_nome">Nome Completo do Setor:*</label>
                <input type="text" id="setor_nome" name="setor_nome" style="width: 100%; box-sizing: border-box;" value="{{ old('setor_nome', $modelo->setor_nome) }}" placeholder="Ex: Secretaria Municipal de Meio Ambiente" required>
            </div>

            {{-- Título do Formulário --}}
            <div class="form-group col-span-6" style="grid-column: span 6;">
                <label for="titulo">Título do Formulário:*</label>
                <input type="text" id="titulo" name="titulo" style="width: 100%; box-sizing: border-box;" value="{{ old('titulo', $modelo->titulo) }}" placeholder="Ex: Requerimento de Licenciamento Ambiental" required>
            </div>

            {{-- E-mail de Recebimento --}}
            <div class="form-group col-span-6" style="grid-column: span 6;">
                <label for="email">E-mail Oficial do Setor:*</label>
                <input type="email" id="email" name="email" style="width: 100%; box-sizing: border-box;" value="{{ old('email', $modelo->email) }}" placeholder="meioambiente@seabra.ba.gov.br">
            </div>

           @if(auth()->user()->role === 'admin')
           {{-- Responsáveis pelo Setor --}}
            <div class="form-group col-span-12" style="grid-column: span 12;">
                <label style="display: block; margin-bottom: 6px; font-weight: 600; color: #334155; white-space: nowrap;">
                    Responsáveis pelo Setor: <x-help-tooltip texto="Servidores vinculados que podem acessar o painel deste setor, analisar e tramitar processos." />
                </label>

                @php
                    $selecionados = old('responsaveis', isset($modelo->responsaveis) ? $modelo->responsaveis->pluck('id')->toArray() : []);

                    // Reordena a coleção: quem está em $selecionados fica em primeiro (true > false)
                    $usuariosOrdenados = $usuarios->sortByDesc(function ($usuario) use ($selecionados) {
                        return in_array($usuario->id, $selecionados);
                    });
                @endphp

                <input type="text" id="buscar-usuario" placeholder="🔍 Digite para buscar um usuário..."
                    style="width: 100%; padding: 8px 12px; margin-bottom: 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.875rem;">

                <div id="lista-responsaveis" style="max-height: 200px; overflow-y: auto; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px; background-color: #f8fafc;">
                    @foreach($usuariosOrdenados as $usuario)
                        @php $checked = in_array($usuario->id, $selecionados); @endphp
                        <label class="usuario-item" style="display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-radius: 4px; cursor: pointer; transition: background 0.2s;" onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='transparent'">
                            <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" {{ $checked ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: #2563eb;">
                            <span style="font-size: 0.875rem; color: #1e293b;" class="usuario-texto">
                                <strong>{{ $usuario->nome }}</strong> <span style="color: #64748b;">({{ $usuario->email }})</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            @if(auth()->user()->role === 'admin')
                {{-- Status Ativo --}}
                <div class="form-group col-span-6" style="grid-column: span 6; margin-top: 4px;">
                    <label class="card-toggle-ativo" style="width: 100%; height: 100%; box-sizing: border-box; display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 10px;">
                        <input type="checkbox" name="ativo" value="1" {{ old('ativo', $modelo->ativo) ? 'checked' : '' }} style="width: 18px; height: 18px; cursor: pointer; accent-color: #2563eb; margin: 0;">
                        <div>
                            <strong style="display: inline-block; font-size: 0.875rem; color: #1e293b; white-space: nowrap;">
                                Setor Ativo <x-help-tooltip texto="Quando marcado, o setor fica disponível para operação e recebimento de processos no sistema." />
                            </strong>
                        </div>
                    </label>
                </div>

                {{-- Setor Interno --}}
                <div class="form-group col-span-6" style="grid-column: span 6; margin-top: 4px;">
                    <label class="card-toggle-ativo" style="width: 100%; height: 100%; box-sizing: border-box; display: grid; grid-template-columns: auto 1fr; align-items: center; gap: 10px;">
                        <input type="checkbox" name="is_interno" value="1" {{ old('is_interno', $modelo->is_interno) ? 'checked' : '' }} style="width: 18px; height: 18px; cursor: pointer; accent-color: #7c3aed; margin: 0;">
                        <div>
                            <strong style="display: inline-block; font-size: 0.875rem; color: #1e293b; white-space: nowrap;">
                                Setor Interno <x-help-tooltip texto="Setores internos não aparecem para o cidadão na abertura de processos; são usados apenas para tramitações e despachos internos entre setores." />
                            </strong>
                        </div>
                    </label>
                </div>
            @endif

            {{-- Botão de Salvar --}}
            <div class="col-span-12" style="margin-top: 10px;">
                <button type="submit" class="btn-salvar">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    Salvar Dados Gerais
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    const campoBuscaUsuario = document.getElementById('buscar-usuario');

    if (campoBuscaUsuario) {
        campoBuscaUsuario.addEventListener('input', function() {
        const termo = this.value.toLowerCase();
        const itens = document.querySelectorAll('.usuario-item');

        itens.forEach(item => {
            const texto = item.querySelector('.usuario-texto').textContent.toLowerCase();
            if (texto.includes(termo)) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
        });
    }
</script>
