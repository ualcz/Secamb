<header class="site-header mobile-header">
    <div class="header-inner">

        {{-- Logotipo SECAMB Mobile --}}
        <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : (auth()->user()->isServidor() ? route('servidor.dashboard') : route('requerimentos.cidadao.meusRequerimentos'))) : url('/') }}" class="header-brand">
            <img src="{{ asset('img/logo_prefeitura_seabra.png') }}" alt="Logo Prefeitura Seabra" class="header-logo">
            <div class="header-brand-text">
                <span class="header-brand-title">SECAMB</span>
                <span class="header-brand-subtitle">Seabra - BA</span>
            </div>
        </a>

        {{-- Botão Hamburger para abrir gaveta --}}
        <button type="button" class="hamburger-btn" id="hamburgerBtn" aria-label="Abrir menu">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>

        {{-- Overlay Escuro --}}
        <div class="mobile-overlay" id="mobileOverlay"></div>

        {{-- Gaveta / Drawer --}}
        <div class="header-menu-container" id="headerMenuContainer">

            {{-- Topo da Gaveta: Logo e Botão Fechar --}}
            <div class="mobile-drawer-header">
                <div class="drawer-header-brand">
                    <img src="{{ asset('img/logo_prefeitura_seabra.png') }}" alt="Logo SECAMB" class="drawer-logo">
                    <div>
                        <span class="drawer-title">SECAMB</span>
                        <span class="drawer-subtitle">Licenciamento Ambiental</span>
                    </div>
                </div>
                <button type="button" class="mobile-close-btn" id="closeMenuBtn" aria-label="Fechar menu">
                    <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            @auth
                @php
                    $usuario = auth()->user();
                    $nomeCompleto = $usuario->nome ?? 'Usuário';
                    $nomes = array_values(array_filter(explode(' ', trim($nomeCompleto))));
                    $primeiroNome = $nomes[0] ?? 'Usuário';
                    $sobrenome = count($nomes) > 1 ? end($nomes) : '';
                    $iniciais = mb_strtoupper(mb_substr($primeiroNome, 0, 1) . ($sobrenome ? mb_substr($sobrenome, 0, 1) : ''));
                    $documento = $usuario->cpf ?? $usuario->cnpj ?? '';
                @endphp

                {{-- Card de Perfil clicável --}}
                <a href="{{ route('perfil.index') }}" class="mobile-user-card" style="text-decoration: none; cursor: pointer;">
                    <div class="user-avatar-badge">{{ $iniciais }}</div>
                    <div class="user-info">
                        <div class="user-name" title="{{ $nomeCompleto }}">{{ $nomeCompleto }}</div>
                        @if(!empty($documento))
                            <div class="user-documento">{{ $documento }}</div>
                        @endif
                    </div>
                    <svg style="margin-left: auto; color: #94a3b8; flex-shrink: 0;" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <div class="menu-divider"></div>

                {{-- Seção de Navegação Principal --}}
                <div class="menu-section-label">Menu Principal</div>
                <nav class="header-nav">
                    @if($usuario->isAdmin() || $usuario->isServidor())
                        <a href="{{ $usuario->isAdmin() ? route('admin.dashboard') : route('servidor.dashboard') }}"
                           class="nav-link {{ request()->routeIs('admin.dashboard', 'servidor.dashboard') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                </svg>
                            </div>
                            <span>Dashboard</span>
                        </a>

                        <a href="{{ route('admin.consultar-requerimentos') }}"
                           class="nav-link {{ request()->routeIs('admin.consultar-requerimentos') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </div>
                            <span>Consultar Requerimentos</span>
                        </a>
                    @else
                        <a href="{{ route('home') }}"
                           class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                            </div>
                            <span>Home</span>
                        </a>

                        <a href="{{ route('empreendimentos.index') }}"
                           class="nav-link {{ request()->routeIs('empreendimentos.*') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21V6.5A2.5 2.5 0 015.5 4H18a2 2 0 012 2v15M3 21h18M8 8h3m-3 4h3m5-4h2m-2 4h2"/>
                                </svg>
                            </div>
                            <span>Empreendimentos</span>
                        </a>

                        <a href="{{ route('requerimentos.cidadao.novo') }}"
                           class="nav-link {{ request()->routeIs('requerimentos.cidadao.novo') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                            </div>
                            <span>Novo Requerimento</span>
                        </a>

                        <a href="{{ route('requerimentos.cidadao.meusRequerimentos') }}"
                           class="nav-link {{ request()->routeIs('requerimentos.cidadao.meusRequerimentos', 'requerimentos.cidadao.visualizar') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <span>Meus Requerimentos</span>
                        </a>

                        @php
                            $qtdAlertasMobile = \App\Models\NotificacaoCidadao::where('usuario_id', $usuario->id)->naoLidas()->count();
                        @endphp
                        <a href="{{ route('cidadao.alertas.index') }}"
                           class="nav-link {{ request()->routeIs('cidadao.alertas.*') ? 'active' : '' }}">
                            <div class="nav-icon">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                            </div>
                            <span>Alertas @if($qtdAlertasMobile > 0) ({{ $qtdAlertasMobile }}) @endif</span>
                        </a>
                    @endif

                    {{-- Setores / Gestão do Setor --}}
                    @if($usuario->ehResponsavel() && $usuario->setoresSobResponsabilidade->count() > 0)
                        @php
                            $setorAtivo = $usuario->setoresSobResponsabilidade->first(function($setor) {
                                return request()->is("setor/{$setor->id}*");
                            });
                        @endphp
                        <div class="dropdown-setores">
                            <button type="button" class="dropdown-toggle-btn {{ $setorAtivo ? 'active' : '' }}" onclick="toggleDropdownSetores(event)">
                                <div class="nav-icon">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                </div>
                                <span>{{ $setorAtivo ? ($setorAtivo->setor_sigla ?? $setorAtivo->nome) : 'Seus Setores' }}</span>
                                <svg class="dropdown-arrow {{ $setorAtivo ? 'rotated' : '' }}" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div class="dropdown-menu-setores" id="menuSetores">
                                @foreach($usuario->setoresSobResponsabilidade as $setor)
                                    <a href="{{ route('setor.responsavel.dashboard', $setor->id) }}" class="dropdown-item {{ request()->is("setor/{$setor->id}*") ? 'active' : '' }}">
                                        <span>{{ $setor->setor_sigla ?? $setor->nome }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif


                    {{-- Administração do Sistema (Sanfona Configurações) --}}
                    @php
                        $podeSetoresMobile = $usuario->isAdmin() || $usuario->ehResponsavel();
                        $podeCargosMobile = $usuario->isAdmin() || ($usuario->cargo_id !== null && $usuario->temPermissao('cargos.gerenciar'));
                        $podeAlertasMobile = $usuario->isAdmin() || ($usuario->cargo_id !== null && ($usuario->temPermissao('alerta.enviar') || $usuario->temPermissao('cargos.gerenciar')));
                        $podeUsuariosMobile = $usuario->isAdmin() || ($usuario->cargo_id !== null && $usuario->temPermissao('usuarios.gerenciar'));
                        $podeAuditoriaMobile = $usuario->isAdmin() || ($usuario->cargo_id !== null && $usuario->temPermissao('auditoria.ver'));
                        $mostrarConfigMobile = $podeSetoresMobile || $podeCargosMobile || $podeAlertasMobile || $podeUsuariosMobile || $podeAuditoriaMobile;
                        $configAtivaMobile = request()->routeIs('admin.setores.*', 'admin.modelos.*', 'admin.prazos.*', 'admin.cargos.*', 'admin.alertas.*', 'admin.users.*', 'admin.auditoria.*');
                    @endphp
                    @if($mostrarConfigMobile)
                        <div class="menu-divider" style="margin: 8px 0;"></div>
                        <div class="menu-section-label">Administração</div>

                        <div class="dropdown-setores">
                            <button type="button" class="dropdown-toggle-btn {{ $configAtivaMobile ? 'active' : '' }}" onclick="toggleDropdownConfiguracoes(event)">
                                <div class="nav-icon">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <span>Configurações</span>
                                <svg class="dropdown-arrow {{ $configAtivaMobile ? 'rotated' : '' }}" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div class="dropdown-menu-setores {{ $configAtivaMobile ? 'show' : '' }}" id="menuConfiguracoesMobile">
                                @if($podeSetoresMobile)
                                    <a href="{{ route('admin.setores.index') }}" class="dropdown-item {{ request()->routeIs('admin.setores.*', 'admin.modelos.*') ? 'active' : '' }}">
                                        <span>Editar setores</span>
                                    </a>
                                @endif
                                @if($podeCargosMobile)
                                    <a href="{{ route('admin.prazos.index') }}" class="dropdown-item {{ request()->routeIs('admin.prazos.*') ? 'active' : '' }}">
                                        <span>Prazos e estrutura</span>
                                    </a>
                                    <a href="{{ route('admin.cargos.index') }}" class="dropdown-item {{ request()->routeIs('admin.cargos.*') ? 'active' : '' }}">
                                        <span>Cargos e permissões</span>
                                    </a>
                                @endif
                                @if($podeAlertasMobile)
                                    <a href="{{ route('admin.alertas.index') }}" class="dropdown-item {{ request()->routeIs('admin.alertas.*') ? 'active' : '' }}">
                                        <span>Alertas</span>
                                    </a>
                                @endif
                                @if($podeUsuariosMobile)
                                    <a href="{{ route('admin.users.index') }}" class="dropdown-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                        <span>Usuários</span>
                                    </a>
                                @endif
                                @if($podeAuditoriaMobile)
                                    <a href="{{ route('admin.auditoria.index') }}" class="dropdown-item {{ request()->routeIs('admin.auditoria.*') ? 'active' : '' }}">
                                        <span>Auditoria</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </nav>

                {{-- Rodapé do Drawer: Botão de Sair --}}
                <div class="mobile-drawer-footer">
                    <form action="{{ route('logout') }}" method="POST" style="width: 100%; margin: 0;">
                        @csrf
                        <button type="submit" class="btn-logout-modern">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>Sair da Conta</span>
                        </button>
                    </form>
                </div>
            @endauth

            @guest
                <div class="menu-section-label">Navegação</div>
                <ul class="guest-mobile-links">
                    <li>
                        <a href="{{ route('home') }}#inicio" class="nav-link scroll-link">
                            <div class="nav-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg></div>
                            <span>Início</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#servicos" class="nav-link scroll-link">
                            <div class="nav-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h16M4 12h16M4 19h16"/></svg></div>
                            <span>Serviços</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#como-funciona" class="nav-link scroll-link">
                            <div class="nav-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/></svg></div>
                            <span>Como funciona</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('consulta-publica.index') }}" class="nav-link">
                            <div class="nav-icon"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg></div>
                            <span>Consulta Pública</span>
                        </a>
                    </li>
                </ul>
                <div class="mobile-drawer-footer">
                    <a class="btn-login-modern" href="{{ route('login') }}" style="margin-bottom: 8px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                        </svg>
                        <span>Acessar o Sistema</span>
                    </a>
                    <a class="btn-login-modern" href="{{ route('register') }}" style="background:#0284c7;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                        <span>Criar Conta</span>
                    </a>
                </div>
            @endguest

        </div>

    </div>
</header>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const closeMenuBtn = document.getElementById('closeMenuBtn');
        const menuContainer = document.getElementById('headerMenuContainer');
        const overlay = document.getElementById('mobileOverlay');

        function toggleMenu() {
            if (menuContainer && overlay) {
                menuContainer.classList.toggle('is-open');
                overlay.classList.toggle('is-open');
            }
        }

        if (hamburgerBtn) hamburgerBtn.addEventListener('click', toggleMenu);
        if (closeMenuBtn) closeMenuBtn.addEventListener('click', toggleMenu);
        if (overlay) overlay.addEventListener('click', toggleMenu);

        document.querySelectorAll('.scroll-link').forEach(link => {
            link.addEventListener('click', () => {
                if (menuContainer && overlay) {
                    menuContainer.classList.remove('is-open');
                    overlay.classList.remove('is-open');
                }
            });
        });
    });
</script>
