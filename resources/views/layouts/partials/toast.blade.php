@php
    $toastsSistema = [];

    $msgSucesso = session('success') ?? session('sucesso') ?? session('status');
    if (!empty($msgSucesso)) {
        $toastsSistema[] = ['tipo' => 'sucesso', 'mensagens' => [(string) $msgSucesso]];
    }

    $msgAviso = session('warning');
    if (!empty($msgAviso)) {
        $toastsSistema[] = ['tipo' => 'aviso', 'mensagens' => [(string) $msgAviso]];
    }

    $mensagensErro = [];
    if (session('error')) {
        $mensagensErro[] = (string) session('error');
    }
    if (session('erro')) {
        $mensagensErro[] = (string) session('erro');
    }
    if (isset($errors) && is_object($errors) && method_exists($errors, 'any') && $errors->any()) {
        foreach ($errors->all() as $erroItem) {
            $mensagensErro[] = (string) $erroItem;
        }
    }
    $mensagensErro = array_values(array_unique(array_filter($mensagensErro)));
    if (!empty($mensagensErro)) {
        $toastsSistema[] = ['tipo' => 'erro', 'mensagens' => $mensagensErro];
    }
@endphp

@if(!empty($toastsSistema))
    <div id="secamb-toast-container" aria-live="polite" style="position: fixed; top: 18px; left: 50%; transform: translateX(-50%); z-index: 9999; width: min(560px, calc(100vw - 24px)); display: grid; gap: 10px; pointer-events: none;">
        @foreach($toastsSistema as $toast)
            @php
                $estilo = match ($toast['tipo']) {
                    'erro' => ['bg' => '#fef2f2', 'accent' => '#dc2626', 'color' => '#991b1b'],
                    'aviso' => ['bg' => '#fffbeb', 'accent' => '#d97706', 'color' => '#92400e'],
                    default => ['bg' => '#ecfdf5', 'accent' => '#059669', 'color' => '#065f46'],
                };
            @endphp
            <div
                class="secamb-toast-item"
                role="alert"
                style="pointer-events: auto; background: {{ $estilo['bg'] }}; color: {{ $estilo['color'] }}; border-radius: 10px; padding: 12px 14px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14); display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: start; transition: opacity 0.35s ease, transform 0.35s ease;"
            >
                <div style="font-size: 0.9rem; font-weight: 500; line-height: 1.4;">
                    @if(count($toast['mensagens']) === 1)
                        {{ $toast['mensagens'][0] }}
                    @else
                        <ul style="margin: 0; padding-left: 18px;">
                            @foreach($toast['mensagens'] as $m)
                                <li>{{ $m }}</li>
                            @endforeach
                        </ul>
                    @endif

<script>
window.mostrarToast = function (mensagem, tipo = 'erro') {
    let container = document.getElementById('secamb-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'secamb-toast-container';
        container.setAttribute('aria-live', 'polite');
        container.style.cssText = 'position: fixed; top: 18px; left: 50%; transform: translateX(-50%); z-index: 9999; width: min(560px, calc(100vw - 24px)); display: grid; gap: 10px; pointer-events: none;';
        document.body.appendChild(container);
    }

    const estilos = {
        erro: { bg: '#fef2f2', color: '#991b1b' },
        aviso: { bg: '#fffbeb', color: '#92400e' },
        sucesso: { bg: '#ecfdf5', color: '#065f46' },
    };
    const estilo = estilos[tipo] || estilos.erro;

    const item = document.createElement('div');
    item.className = 'secamb-toast-item';
    item.setAttribute('role', 'alert');
    item.style.cssText = `pointer-events: auto; background: ${estilo.bg}; color: ${estilo.color}; border-radius: 10px; padding: 12px 14px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14); display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: start; transition: opacity 0.35s ease, transform 0.35s ease;`;
    item.innerHTML = `<div style="font-size: 0.9rem; font-weight: 500; line-height: 1.4;"></div><button type="button" aria-label="Fechar aviso" style="background: none; border: none; color: ${estilo.color}; font-size: 1.1rem; line-height: 1; cursor: pointer; padding: 0 4px; opacity: 0.75;">&times;</button>`;
    item.firstElementChild.textContent = mensagem;
    item.lastElementChild.addEventListener('click', () => item.remove());

    container.appendChild(item);

    setTimeout(() => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(-8px)';
        setTimeout(() => item.remove(), 350);
    }, 3000);
};
</script>
                </div>
                <button
                    type="button"
                    aria-label="Fechar aviso"
                    onclick="this.closest('.secamb-toast-item').remove()"
                    style="background: none; border: none; color: {{ $estilo['color'] }}; font-size: 1.1rem; line-height: 1; cursor: pointer; padding: 0 4px; opacity: 0.75;"
                >
                    &times;
                </button>
            </div>
        @endforeach
    </div>

    <script>
    (function () {
        const container = document.getElementById('secamb-toast-container');
        if (!container) return;

        setTimeout(() => {
            container.querySelectorAll('.secamb-toast-item').forEach((el) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(-8px)';
                setTimeout(() => el.remove(), 350);
            });
        }, 3000);
    })();
    </script>
@endif

<script>
window.mostrarToast = function (mensagem, tipo = 'erro') {
    let container = document.getElementById('secamb-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'secamb-toast-container';
        container.setAttribute('aria-live', 'polite');
        container.style.cssText = 'position: fixed; top: 18px; left: 50%; transform: translateX(-50%); z-index: 9999; width: min(560px, calc(100vw - 24px)); display: grid; gap: 10px; pointer-events: none;';
        document.body.appendChild(container);
    }

    const estilos = {
        erro: { bg: '#fef2f2', color: '#991b1b' },
        aviso: { bg: '#fffbeb', color: '#92400e' },
        sucesso: { bg: '#ecfdf5', color: '#065f46' },
    };
    const estilo = estilos[tipo] || estilos.erro;

    const item = document.createElement('div');
    item.className = 'secamb-toast-item';
    item.setAttribute('role', 'alert');
    item.style.cssText = `pointer-events: auto; background: ${estilo.bg}; color: ${estilo.color}; border-radius: 10px; padding: 12px 14px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.14); display: grid; grid-template-columns: 1fr auto; gap: 10px; align-items: start; transition: opacity 0.35s ease, transform 0.35s ease;`;
    item.innerHTML = `<div style="font-size: 0.9rem; font-weight: 500; line-height: 1.4;"></div><button type="button" aria-label="Fechar aviso" style="background: none; border: none; color: ${estilo.color}; font-size: 1.1rem; line-height: 1; cursor: pointer; padding: 0 4px; opacity: 0.75;">&times;</button>`;
    item.firstElementChild.textContent = mensagem;
    item.lastElementChild.addEventListener('click', () => item.remove());

    container.appendChild(item);

    setTimeout(() => {
        item.style.opacity = '0';
        item.style.transform = 'translateY(-8px)';
        setTimeout(() => item.remove(), 350);
    }, 3000);
};
</script>
