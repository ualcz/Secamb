<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastre-se - SECAMB Seabra</title>
    @vite('resources/css/auth/login.css')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .register-wrapper {
            width: 100%;
            max-width: 560px;
            margin: auto;
            padding: 32px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .tipo-registro-group {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 8px 12px;
            background: #f1f5f9;
            border-radius: 10px;
            justify-content: center;
        }

        .tipo-radio-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            color: #334155;
        }

        .tipo-radio-label input[type="radio"] {
            accent-color: #0284c7;
            width: 17px;
            height: 17px;
            cursor: pointer;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        @media (max-width: 600px) {
            .grid-2 {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }

        .btn-cadastrar {
            width: 100%;
            padding: 13px 20px;
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
            transition: all 0.2s ease;
        }

        .btn-cadastrar:hover {
            background-color: #0369a1;
        }

        .toggle-senha-btn {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            cursor: pointer;
        }
    </style>
</head>

<body>

    <div class="register-wrapper">

        <!-- Logo / Marca -->
        <a href="{{ route('home') }}" class="login-brand">
            <img src="{{ asset('img/logo_prefeitura_seabra.png') }}" alt="Logo Prefeitura de Seabra">
            <div class="login-brand-text">
                <span class="login-brand-title">SECAMB</span>
                <span class="login-brand-subtitle">Licenciamento Ambiental — Seabra</span>
            </div>
        </a>

        <!-- Card de Cadastro -->
        <div class="login-card">

            <h1>Cadastre-se</h1>
            <p class="login-subtitulo">
                Preencha seus dados para solicitar e acompanhar processos ambientais.
            </p>

            <!-- Erros -->
            @if($errors->any())
                <div class="login-erro" style="margin-bottom: 18px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <!-- Formulário -->
            <form method="POST" action="{{ route('register.submit') }}" id="formCadastro">
                @csrf

                <!-- Tipo de Registro -->
                <div class="campo">
                    <label style="font-weight: 700; margin-bottom: 8px; display: block; color: #475569;">Tipo de Registro:</label>
                    <div class="tipo-registro-group">
                        <label class="tipo-radio-label">
                            <input type="radio" name="tipo_registro" value="fisica" id="radioFisica" {{ old('tipo_registro', 'fisica') === 'fisica' ? 'checked' : '' }} onchange="alternarTipoRegistro()">
                            Pessoa Física
                        </label>
                        <label class="tipo-radio-label">
                            <input type="radio" name="tipo_registro" value="juridica" id="radioJuridica" {{ old('tipo_registro') === 'juridica' ? 'checked' : '' }} onchange="alternarTipoRegistro()">
                            Pessoa Jurídica
                        </label>
                    </div>
                </div>

                <!-- Campos de Pessoa Física -->
                <div id="secaoPessoaFisica">
                    <div class="campo">
                        <label for="nome">Nome completo:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-user icon-prefix"></i>
                            <input type="text" id="nome" name="nome" value="{{ old('nome') }}" placeholder="Nome Completo">
                        </div>
                    </div>

                    <div class="campo">
                        <label for="cpf">CPF:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-id-card icon-prefix"></i>
                            <input type="text" id="cpf" name="cpf" value="{{ old('cpf') }}" placeholder="000.000.000-00" maxlength="14" oninput="mascaraCPF(this)">
                        </div>
                    </div>
                </div>

                <!-- Campos de Pessoa Jurídica -->
                <div id="secaoPessoaJuridica" style="display: none;">
                    <div class="campo">
                        <label for="razao_social">Razão Social:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-building icon-prefix"></i>
                            <input type="text" id="razao_social" name="razao_social" value="{{ old('razao_social') }}" placeholder="Nome da Empresa / Razão Social">
                        </div>
                    </div>

                    <div class="campo">
                        <label for="cnpj">CNPJ:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-briefcase icon-prefix"></i>
                            <input type="text" id="cnpj" name="cnpj" value="{{ old('cnpj') }}" placeholder="AA.AAA.AAA/AAAA-00" maxlength="18" oninput="mascaraCNPJ(this)">
                        </div>
                    </div>
                </div>

                <!-- E-mail -->
                <div class="campo">
                    <label for="email">E-mail:*</label>
                    <div class="input-icon">
                        <i class="fa-solid fa-envelope icon-prefix"></i>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="jose@email.com" required>
                    </div>
                </div>

                <!-- Endereço -->
                <div class="campo">
                    <label for="endereco">Endereço:*</label>
                    <div class="input-icon">
                        <i class="fa-solid fa-location-dot icon-prefix"></i>
                        <input type="text" id="endereco" name="endereco" value="{{ old('endereco') }}" placeholder="Rua Horácio de Matos, Nº" required>
                    </div>
                </div>

                <!-- Bairro e CEP -->
                <div class="grid-2">
                    <div class="campo">
                        <label for="bairro">Bairro:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-map-pin icon-prefix"></i>
                            <input type="text" id="bairro" name="bairro" value="{{ old('bairro') }}" placeholder="Bairro" required>
                        </div>
                    </div>

                    <div class="campo">
                        <label for="cep">CEP:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-envelopes-bulk icon-prefix"></i>
                            <input type="text" id="cep" name="cep" value="{{ old('cep') }}" placeholder="46980-000" maxlength="9" oninput="mascaraCEP(this)" required>
                        </div>
                    </div>
                </div>

                <!-- Cidade e UF -->
                <div class="grid-2">
                    <div class="campo">
                        <label for="cidade">Município:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-city icon-prefix"></i>
                            <input type="text" id="cidade" name="cidade" value="{{ old('cidade', 'Seabra') }}" placeholder="Ex: Seabra" required>
                        </div>
                    </div>

                    <div class="campo">
                        <label for="estado">UF:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-flag icon-prefix"></i>
                            <input type="text" id="estado" name="estado" value="{{ old('estado', 'BA') }}" placeholder="BA" maxlength="2" style="text-transform: uppercase;" required>
                        </div>
                    </div>
                </div>

                <!-- Senha e Confirmação de Senha -->
                <div class="grid-2">
                    <div class="campo">
                        <label for="password">Senha:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock icon-prefix"></i>
                            <input type="password" id="password" name="password" placeholder="Digite sua senha" required>
                        </div>
                    </div>

                    <div class="campo">
                        <label for="password_confirmation">Confirmação da Senha:*</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-lock icon-prefix"></i>
                            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Digite sua senha novamente" required>
                        </div>
                    </div>
                </div>

                <!-- Botão Cadastrar -->
                <button type="submit" class="btn-cadastrar">
                    <span>Cadastrar</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="login-divider" style="margin: 18px 0;">
                <span>ou cadastre-se com</span>
            </div>

            {{-- Cadastro com Google --}}
            <a href="{{ route('auth.google') }}" class="btn-google" id="btn-google-register">
                <svg class="google-icon" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
                <span>Cadastrar com Google</span>
            </a>

            <div class="login-footer-links" style="margin-top: 20px; text-align: center;">
                <p>Já possui conta? <a href="{{ route('login') }}" style="color: #0284c7; font-weight: 600;">Faça login</a></p>
            </div>
        </div>

    </div>

    <script>
        function alternarTipoRegistro() {
            const isFisica = document.getElementById('radioFisica').checked;
            const secaoFisica = document.getElementById('secaoPessoaFisica');
            const secaoJuridica = document.getElementById('secaoPessoaJuridica');
            const inputNome = document.getElementById('nome');
            const inputCpf = document.getElementById('cpf');
            const inputRazao = document.getElementById('razao_social');
            const inputCnpj = document.getElementById('cnpj');

            if (isFisica) {
                secaoFisica.style.display = 'block';
                secaoJuridica.style.display = 'none';
                inputNome.setAttribute('required', 'required');
                inputCpf.setAttribute('required', 'required');
                inputRazao.removeAttribute('required');
                inputCnpj.removeAttribute('required');
            } else {
                secaoFisica.style.display = 'none';
                secaoJuridica.style.display = 'block';
                inputNome.removeAttribute('required');
                inputCpf.removeAttribute('required');
                inputRazao.setAttribute('required', 'required');
                inputCnpj.setAttribute('required', 'required');
            }
        }

        function mascaraCPF(i) {
            let v = i.value.replace(/\D/g, "");
            v = v.replace(/(\d{3})(\d)/, "$1.$2");
            v = v.replace(/(\d{3})(\d)/, "$1.$2");
            v = v.replace(/(\d{3})(\d{1,2})$/, "$1-$2");
            i.value = v;
        }

        function mascaraCNPJ(i) {
            let v = i.value.toUpperCase().replace(/[^A-Z0-9]/g, "").slice(0, 14);
            v = v.slice(0, 12) + v.slice(12).replace(/\D/g, "").slice(0, 2);
            i.value = v.slice(0, 2)
                + (v.length > 2 ? "." + v.slice(2, 5) : "")
                + (v.length > 5 ? "." + v.slice(5, 8) : "")
                + (v.length > 8 ? "/" + v.slice(8, 12) : "")
                + (v.length > 12 ? "-" + v.slice(12, 14) : "");
        }

        function mascaraCEP(i) {
            let v = i.value.replace(/\D/g, "");
            v = v.replace(/^(\d{5})(\d)/, "$1-$2");
            i.value = v;
        }

        // Inicializa o formulário na carga
        document.addEventListener('DOMContentLoaded', alternarTipoRegistro);
    </script>
</body>

</html>
