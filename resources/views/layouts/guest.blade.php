<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Favicon: el logotipo (piedras) sobre un disco blanco. Ficheros en public/ generados desde img/logo_yoguifit.webp --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>YoguiFit</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montez&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary: #2F7A81; --primary2: #58999D; --primary-dark: #123437;
            --terciario: #92CBC5; --secondary: #8ED4CC; --salmon: #F9A392; --selected-bg: #D7E5E3;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Raleway', sans-serif;
            font-variant-numeric: lining-nums;
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 55%, var(--secondary) 100%);
            min-height: 100vh;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 2rem 1rem;
        }
        .auth-logo {
            font-family: 'Montez', cursive; font-size: 3rem; color: #fff;
            margin-bottom: 1.5rem; text-align: center;
        }
        .auth-logo { display: inline-flex; align-items: center; gap: .5rem; text-decoration: none; }
        .logo-icono {
            display: inline-block; width: 1em; height: 1em; background: currentColor;
            -webkit-mask: url('{{ asset('img/logo_yoguifit.webp') }}') center / contain no-repeat;
                    mask: url('{{ asset('img/logo_yoguifit.webp') }}') center / contain no-repeat;
        }
        .auth-logo .logo-icono { font-size: 2.6rem; }
        .auth-card {
            background: #fff; border-radius: 18px;
            padding: 2.5rem 2rem; width: 100%; max-width: 420px;
            box-shadow: 0 8px 40px rgba(0,0,0,.25);
        }
        .auth-card h2 {
            font-size: 1.1rem; font-weight: 600;
            color: var(--primary-dark); margin-bottom: 1.5rem; text-align: center;
        }
        .form-group { margin-bottom: 1.1rem; }
        .form-group label { display: block; font-size: .83rem; font-weight: 500; color: var(--primary-dark); margin-bottom: .35rem; }
        .form-group input[type=text],
        .form-group input[type=email],
        .form-group input[type=password] {
            width: 100%; padding: .7rem 1rem; border: 2px solid var(--selected-bg);
            border-radius: 10px; font-family: 'Raleway', sans-serif; font-size: .9rem; outline: none;
            transition: border-color .2s; color: #333;
        }
        .form-group input:focus { border-color: var(--primary); }
        .form-errors { font-size: .78rem; color: #d44; margin-top: .25rem; }
        .btn-auth {
            width: 100%; padding: .75rem; border-radius: 25px;
            background: var(--primary); color: #fff; border: none;
            font-family: 'Raleway', sans-serif; font-size: .95rem; font-weight: 600;
            cursor: pointer; transition: background .18s; margin-top: .5rem;
        }
        .btn-auth:hover { background: var(--primary2); }
        .auth-links { text-align: center; margin-top: 1.25rem; font-size: .85rem; }
        .auth-links a { color: var(--primary); text-decoration: none; }
        .auth-links a:hover { color: var(--primary2); }
        .auth-divider { border: none; border-top: 1px solid var(--selected-bg); margin: 1.2rem 0; }
        .session-status { background: var(--selected-bg); border-radius: 8px; padding: .65rem 1rem; font-size: .85rem; color: var(--primary-dark); margin-bottom: 1rem; }
        .error-msg { background: #fde8e8; border-radius: 8px; padding: .65rem 1rem; font-size: .82rem; color: #700; margin-bottom: 1rem; }
        .checkbox-group { display: flex; align-items: center; gap: .5rem; margin: .5rem 0; }
        .checkbox-group input { width: auto; accent-color: var(--primary); }
        .checkbox-group label { font-size: .85rem; color: #666; cursor: pointer; }

        /* ──────── MÓVIL: teclado ──────── */
        /* Al subir la pantalla, el campo queda con un poco de aire por encima (para ver su etiqueta) */
        .auth-card input, .auth-card .form-group { scroll-margin-top: 1rem; }
        @media (max-width: 768px) {
            /* En el móvil el formulario empieza arriba (centrado, saltaría al abrirse el teclado) */
            body { justify-content: flex-start; padding-top: 1.5rem; }
            .auth-logo { margin-bottom: 1rem; }
            .auth-card { padding: 1.75rem 1.25rem; }
            /* Mientras el teclado está abierto se añade hueco debajo para poder subir el campo arriba */
            body.teclado-abierto { padding-bottom: 60vh; }
        }
    </style>
</head>
<body>
    <a href="/" class="auth-logo"><span class="logo-icono" aria-hidden="true"></span>YoguiFit</a>
    <div class="auth-card">
        {{ $slot }}
    </div>
    <div style="color:rgba(255,255,255,.6);font-size:.78rem;margin-top:1.5rem">
        © {{ date('Y') }} YoguiFit · {{ __('Especialistas en terapia deportiva') }}
    </div>
@include('partials.mostrar-contrasena')

<script>
// En el móvil, al tocar un campo se abre el teclado y tapa media pantalla.
// Se sube la página para dejar ese campo arriba, con su etiqueta, y el siguiente campo a la vista.
(function () {
    if (!window.matchMedia('(max-width: 768px)').matches) return;

    const selector = '.auth-card input:not([type=checkbox]):not([type=hidden]), .auth-card textarea';
    let campoActivo = null;

    function subirCampo() {
        if (!campoActivo) return;
        // Se sube el bloque completo (etiqueta + campo); en los formularios de Breeze, su <div>
        const bloque = campoActivo.closest('.form-group') || campoActivo.parentElement;
        bloque.scrollIntoView({ block: 'start', behavior: 'smooth' });
    }

    document.addEventListener('focusin', e => {
        if (!e.target.matches(selector)) return;
        campoActivo = e.target;
        document.body.classList.add('teclado-abierto');
        setTimeout(subirCampo, 300); // se espera a que termine de aparecer el teclado
    });

    document.addEventListener('focusout', () => {
        // Si el foco pasa a otro campo del formulario, el hueco se mantiene
        setTimeout(() => {
            if (!document.activeElement || !document.activeElement.matches(selector)) {
                campoActivo = null;
                document.body.classList.remove('teclado-abierto');
            }
        }, 150);
    });

    // Cuando el teclado termina de abrirse (o cambia de tamaño) se vuelve a colocar el campo
    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', () => setTimeout(subirCampo, 50));
    }
})();
</script>
</body>
</html>
