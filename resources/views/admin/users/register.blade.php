@vite('resources/css/admin/setor.css')
<style>
    main.container {
        max-width: 95% !important;
        width: 95% !important;
    }
</style>
<div id="modalUser" class="modal hidden">
    <div class="modal-content">
        <h2 style="font-size: 1.35rem; font-weight: 700; margin: 2px 0 0; color: #111827;">Registrar novo usuário</h2>
        <form method="POST" action="{{ route('admin.users.criar-usuario') }}">
            @csrf
            <div class="grid-dados-gerais">           
                <div class="form-group col-span-12">
                    <label for="nome" style="font-size:15px;">Nome:*</label>
                    <input type="text" id="nome" name="nome" placeholder="Digite o nome do usuário" required>
                </div>

                <div class="form-group col-span-12">
                    <label for="email" style="font-size:15px;">E-mail:*</label>
                    <input type="email" id="email" name="email" placeholder="Digite o email do usuário" required>
                </div>

                <div class="form-group col-span-12">
                    <label for="password" style="font-size:15px;">Senha:*</label>
                    <input type="password" id="password" name="password" placeholder="Digite a senha do usuário" required>
                </div>

                <div class="form-group col-span-12">
                    <label for="role" style="font-size:15px;">Perfil base:*</label>
                    <div class="col-md-6">
                        <select id="role" name="role">
                            <option value="servidor">Servidor</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>

                @if(isset($cargos))
                <div class="form-group col-span-12">
                    <label for="cargo_id" style="font-size:15px;">Cargo e Permissões:</label>
                    <select id="cargo_id" name="cargo_id">
                        <option value="">Acesso padrão completo no setor</option>
                        @foreach($cargos as $cargo)
                            <option value="{{ $cargo->id }}">{{ $cargo->nome }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                @if(isset($setores) && $setores->isNotEmpty())
                <div class="form-group col-span-12">
                    <label style="font-size:15px;">Setores vinculados:</label>
                    <div style="display:flex; flex-wrap:wrap; gap:10px; padding:8px; border:1px solid #cbd5e1; border-radius:6px;">
                        @foreach($setores as $setor)
                            <label style="display:flex; align-items:center; gap:6px; font-size:13px; cursor:pointer;">
                                <input type="checkbox" name="setores[]" value="{{ $setor->id }}">
                                <span>{{ $setor->setor_sigla }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <div style="display: flex; justify-content: flex-end; gap:10px; align-items: center;">
                <button type="button" onclick="closeModalUser()" class="btn-voltar" style="cursor:pointer;">Cancelar</button>
                <button type="submit" class="btn-salvar">Salvar</button>
            </div>
        </form>
    </div>
</div>