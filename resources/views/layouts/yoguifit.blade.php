<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Favicon: el logotipo (piedras) sobre un disco blanco. Ficheros en public/ generados desde img/logo_yoguifit.webp --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" href="{{ asset('favicon-32.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>@yield('title', 'YoguiFit') — {{ __('Especialistas en terapia deportiva') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montez&family=Raleway:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            /* #2F7A81 (antes #348289): un punto más oscuro para que el texto blanco
               sobre el verde y el verde sobre blanco cumplan el contraste AA (4,5:1) */
            --primary:         #2F7A81;
            --primary2:        #58999D;
            --primary-dark:    #123437;
            --primary-alt:     #719EA2;
            --terciario:       #92CBC5;
            --secondary:       #8ED4CC;
            --salmon:          #F9A392;
            --selected-bg:     #D7E5E3;
            --alto-nav:        66px;   /* alto real de la barra de menú: lo ajusta el script del final */
            --ancho-max:       1300px; /* ancho máximo del contenido de la barra de menú y del pie */
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Raleway', sans-serif;
            font-variant-numeric: lining-nums; /* Raleway trae números «de estilo antiguo»: así salen todos a la misma altura */
            background: #f5f8f8;
            color: #1a1a1a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ──────── ACCESIBILIDAD ──────── */
        /* Texto solo para lectores de pantalla (oculto a la vista, no al lector) */
        .sr-only {
            position: absolute !important; width: 1px; height: 1px; padding: 0; margin: -1px;
            overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; border: 0;
        }
        /* Enlace «Saltar al contenido»: aparece al pulsar Tab por primera vez */
        .saltar {
            position: absolute; left: 1rem; top: -100px; z-index: 3000;
            background: #fff; color: var(--primary-dark); padding: .7rem 1.1rem; border-radius: 8px;
            font-weight: 600; text-decoration: none; box-shadow: 0 4px 18px rgba(0,0,0,.25);
        }
        .saltar:focus { top: 1rem; }
        /* Foco visible para quien navega con teclado (no aparece al hacer clic con el ratón) */
        :focus-visible { outline: 3px solid var(--salmon); outline-offset: 3px; border-radius: 4px; }
        main:focus { outline: none; }
        /* Respeta la opción «reducir movimiento» del sistema operativo */
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }

        /* ──────── NAVBAR ──────── */
        .navbar {
            background: var(--primary-dark);
            /* El fondo ocupa toda la pantalla, pero el contenido no pasa de --ancho-max:
               el relleno lateral crece lo que haga falta para centrarlo */
            padding: .75rem max(1.5rem, calc((100% - var(--ancho-max)) / 2));
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,.35);
            transition: background .35s ease, box-shadow .35s ease;
        }
        /* Al hacer scroll (clase .nav-scroll, la pone el script del final): verde translúcido con efecto cristal */
        .navbar.nav-scroll {
            background: rgba(18, 52, 55, .72);
            -webkit-backdrop-filter: blur(16px) saturate(160%);
                    backdrop-filter: blur(16px) saturate(160%);
            box-shadow: 0 10px 30px rgba(0, 0, 0, .18);
        }

        /*
         * Barra TRANSPARENTE al inicio de la página.
         * Solo en las páginas que empiezan con una cabecera oscura (slider de la portada o .page-banner)
         * y sin avisos de sesión encima: con un fondo claro, el menú blanco no se leería.
         * El selector :has() («el body que contiene…») lo decide sin tocar cada página.
         * En navegadores sin :has() la barra simplemente se queda verde.
         */
        body:has(> main > :is(.hero-slider, .page-banner):first-child):not(:has(> .avisos-sesion)) .navbar {
            margin-bottom: calc(-1 * var(--alto-nav)); /* la cabecera de la página sube por debajo del menú */
        }
        /* Paso de transparente a cristal PROGRESIVO, según lo que se ha bajado:
           --progreso-nav va de 0 (arriba del todo) a 1 (tras bajar 350 px); lo calcula el script del final.
           Con ese número se mezclan el velo oscuro de arriba, el verde translúcido, el desenfoque y la sombra. */
        body:has(> main > :is(.hero-slider, .page-banner):first-child):not(:has(> .avisos-sesion)) .navbar {
            --p: var(--progreso-nav, 0);
            background-color: rgba(18, 52, 55, calc(.72 * var(--p)));
            background-image: linear-gradient(180deg, rgba(10, 30, 32, calc(.5 * (1 - var(--p)))) 0%, rgba(10, 30, 32, 0) 100%);
            -webkit-backdrop-filter: blur(calc(16px * var(--p))) saturate(calc(100% + 60% * var(--p)));
                    backdrop-filter: blur(calc(16px * var(--p))) saturate(calc(100% + 60% * var(--p)));
            box-shadow: 0 10px 30px rgba(0, 0, 0, calc(.18 * var(--p)));
            transition: none; /* lo marca el propio scroll, sin retraso */
        }
        body:has(> main > :is(.hero-slider, .page-banner):first-child):not(:has(> .avisos-sesion)) .divider-cabecera {
            display: none;
        }
        /* El banner deja hueco arriba para que el título no quede tapado por el menú */
        body:has(> main > .page-banner:first-child):not(:has(> .avisos-sesion)) main > .page-banner:first-child {
            padding-top: calc(3.5rem + var(--alto-nav));
        }
        .navbar-brand {
            font-family: 'Montez', cursive;
            font-size: 2.6rem;
            line-height: 1;
            color: #fff;
            text-decoration: none;
        }
        /* Icono del logo (piedras) en un solo color: toma el color de "background" */
        .logo-icono {
            display: inline-block; flex-shrink: 0;
            width: 1em; height: 1em;
            background: currentColor;
            -webkit-mask: url('{{ asset('img/logo_yoguifit.webp') }}') center / contain no-repeat;
                    mask: url('{{ asset('img/logo_yoguifit.webp') }}') center / contain no-repeat;
        }
        .navbar-brand { display: inline-flex; align-items: center; gap: .45rem; }
        .navbar-brand .logo-icono { font-size: 2.5rem; }

        .nav-links { display: flex; align-items: center; gap: .2rem; }
        .nav-links a {
            color: rgba(255,255,255,.82);
            text-decoration: none;
            padding: .5rem 1rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 400;
            text-transform: uppercase;
            letter-spacing: .14em;
            transition: background .18s, color .18s;
            display: flex; align-items: center;
        }
        .nav-links a:hover, .nav-links a.active {
            background: var(--primary);
            color: #fff;
        }

        .nav-auth { display: flex; align-items: center; gap: .5rem; }
        .nav-auth a, .nav-auth button {
            color: rgba(255,255,255,.82);
            text-decoration: none;
            padding: .4rem .9rem;
            border-radius: 20px;
            font-size: .84rem;
            border: 1px solid transparent;
            cursor: pointer;
            font-family: 'Raleway', sans-serif;
            transition: all .18s;
            background: none;
        }
        .nav-auth .btn-outline { border-color: rgba(255,255,255,.85); color: #fff; }
        .nav-auth .btn-outline:hover { background: #fff; color: var(--primary-dark); }
        .nav-auth .btn-filled { background: var(--salmon); color: var(--primary-dark); font-weight: 500; }
        .nav-auth .btn-filled:hover { background: #e8836f; }
        .nav-auth .btn-user { display: flex; align-items: center; gap: .3rem; }

        /* ──────── BANDERAS ──────── */
        .bandera {
            width: 20px; height: 14px; object-fit: cover; border-radius: 2px; flex-shrink: 0;
            box-shadow: 0 0 0 1px rgba(0,0,0,.12); vertical-align: middle;
        }

        /* ──────── SELECTOR DE IDIOMA (header) ──────── */
        .header-derecha { display: flex; align-items: center; gap: .5rem; }
        .idioma-selector { position: relative; }
        .idioma-selector summary {
            list-style: none; cursor: pointer; color: rgba(255,255,255,.85);
            padding: .4rem .7rem; border-radius: 20px; font-size: .82rem;
            display: flex; align-items: center; gap: .3rem; border: 1px solid rgba(255,255,255,.25);
        }
        .idioma-selector summary::-webkit-details-marker { display: none; }
        .idioma-selector summary:hover { background: rgba(255,255,255,.1); }
        .idioma-lista {
            position: absolute; right: 0; top: calc(100% + .4rem); z-index: 1100;
            background: #fff; border-radius: 10px; box-shadow: 0 6px 24px rgba(0,0,0,.2);
            padding: .35rem; min-width: 190px;
        }
        .idioma-lista a {
            display: flex; align-items: center; gap: .55rem;
            padding: .5rem .75rem; border-radius: 7px; color: var(--primary-dark); text-decoration: none; font-size: .88rem;
        }
        .idioma-lista a:hover { background: var(--selected-bg); }
        .idioma-lista a.activo { font-weight: 600; color: var(--primary); }
        .idioma-lista a .bi-check-lg { margin-left: auto; }

        /* ──────── BOTÓN DEL MENÚ LATERAL ──────── */
        .btn-menu {
            display: flex; align-items: center; gap: .45rem; cursor: pointer;
            background: rgba(255,255,255,.1); color: #fff; border: 1px solid rgba(255,255,255,.25);
            padding: .4rem .85rem; border-radius: 20px; font-family: 'Raleway', sans-serif; font-size: .85rem;
        }
        .btn-menu:hover { background: rgba(255,255,255,.2); }
        .btn-menu i { font-size: 1.15rem; }
        .btn-escaner { text-decoration: none; padding: .45rem .6rem; }
        /* Botón de ayuda: círculo con «?» en escritorio; en el móvil, el texto «Ayuda» */
        .btn-ayuda { width: 2.2rem; height: 2.2rem; padding: 0; justify-content: center; border-radius: 50%; }
        .btn-ayuda .btn-ayuda-texto { display: none; }

        /* ──────── MENÚ LATERAL ──────── */
        .menu-fondo {
            position: fixed; inset: 0; background: rgba(10,30,32,.5); z-index: 1500;
            opacity: 0; visibility: hidden; transition: opacity .25s, visibility .25s;
        }
        .menu-lateral {
            position: fixed; top: 0; right: 0; bottom: 0; z-index: 1600;
            width: 320px; max-width: 88vw; background: #fff;
            display: flex; flex-direction: column;
            transform: translateX(100%); transition: transform .3s ease;
        }
        body.menu-abierto .menu-fondo { opacity: 1; visibility: visible; }
        body.menu-abierto .menu-lateral { transform: none; box-shadow: -6px 0 30px rgba(0,0,0,.25); }
        body.menu-abierto { overflow: hidden; }

        .menu-cabecera {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: #fff; padding: 1.5rem 1.25rem 1.25rem; position: relative;
        }
        .menu-cerrar {
            position: absolute; top: .75rem; right: .75rem; background: none; border: none;
            color: #fff; font-size: 1.4rem; cursor: pointer; opacity: .8;
        }
        .menu-cerrar:hover { opacity: 1; }
        .menu-avatar {
            width: 52px; height: 52px; border-radius: 50%; background: var(--salmon);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; font-weight: 600; margin-bottom: .7rem;
        }
        .menu-nombre { font-weight: 600; font-size: 1.05rem; }
        .menu-email { font-size: .8rem; opacity: .8; word-break: break-all; }
        .menu-rol { display: inline-block; margin-top: .4rem; background: rgba(255,255,255,.2); padding: .15rem .6rem; border-radius: 10px; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; }
        .menu-acceso { display: flex; gap: .5rem; margin-top: .9rem; flex-wrap: wrap; }
        .menu-acceso a { flex: 1; text-align: center; padding: .5rem .75rem; border-radius: 20px; text-decoration: none; font-size: .85rem; white-space: nowrap; }
        .menu-acceso .entrar { border: 1px solid #fff; color: #fff; }
        .menu-acceso .registrarse { background: var(--salmon); color: var(--primary-dark); font-weight: 500; }

        .menu-cuerpo { flex: 1; overflow-y: auto; padding: .75rem 0; }
        .menu-seccion { padding: .75rem 1.25rem .25rem; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: #6b7778; }
        .menu-cuerpo a {
            display: flex; align-items: center; gap: .7rem; padding: .6rem 1.25rem;
            color: var(--primary-dark); text-decoration: none; font-size: .92rem;
        }
        .menu-cuerpo a i { color: var(--primary); font-size: 1.05rem; width: 1.2rem; text-align: center; }
        .menu-cuerpo a:hover { background: var(--selected-bg); }
        .menu-cuerpo a.activo { font-weight: 600; background: #eef5f4; }

        .menu-pie { border-top: 1px solid var(--selected-bg); padding: 1rem 1.25rem; }
        .menu-version { font-size: .78rem; color: #666; display: flex; align-items: center; gap: .35rem; }
        .menu-salir {
            width: 100%; display: flex; align-items: center; justify-content: center; gap: .4rem;
            background: #fff; color: #c33; border: 2px solid #f3c4c4; border-radius: 25px; padding: .6rem;
            font-family: 'Raleway', sans-serif; font-size: .9rem; cursor: pointer; margin-top: .75rem;
        }
        .menu-salir:hover { background: #fde8e8; }

        /* Pantallas medianas: enlaces más juntos para que quepan todos en la barra */
        @media(max-width: 1200px) {
            .nav-links a { padding: .5rem .7rem; letter-spacing: .08em; }
            .nav-auth a { white-space: nowrap; }
        }
        /* Por debajo de 1024 px los enlaces pasan al menú lateral */
        @media(max-width: 1023px) {
            .nav-links, .nav-auth { display: none; }
        }
        .btn-menu .icono-hamburguesa { display: none; }
        .menu-idiomas { display: none; }
        @media(max-width: 768px) {
            .btn-menu .btn-menu-texto { display: none; }
            .btn-menu { padding: .45rem .6rem; }
            /* En el móvil el botón es siempre la hamburguesa (con sesión, en escritorio, se ve el usuario) */
            .btn-menu .icono-usuario { display: none; }
            .btn-menu .icono-hamburguesa { display: inline-block; }
            .btn-ayuda { width: auto; height: auto; padding: .45rem .8rem; border-radius: 20px; }
            .btn-ayuda i { display: none; }
            .btn-ayuda .btn-ayuda-texto { display: inline; }
            /* El selector de idioma sale de la barra y pasa al menú lateral */
            .header-derecha > .idioma-selector { display: none; }
            .menu-idiomas { display: block; }
        }
        .menu-idiomas .bandera { width: 1.2rem; height: auto; border-radius: 2px; }
        .menu-idiomas-desplegable summary {
            list-style: none; cursor: pointer; display: flex; align-items: center; gap: .7rem;
            margin: .25rem 1.25rem; padding: .55rem .85rem; border: 1px solid var(--selected-bg); border-radius: 10px;
            color: var(--primary-dark); font-size: .92rem;
        }
        .menu-idiomas-desplegable summary::-webkit-details-marker { display: none; }
        .menu-idiomas-desplegable summary:hover { background: var(--selected-bg); }
        .menu-idiomas-desplegable .flecha { margin-left: auto; color: var(--primary); transition: transform .2s; }
        .menu-idiomas-desplegable[open] .flecha { transform: rotate(180deg); }
        .menu-idiomas-desplegable[open] summary { border-color: var(--primary-alt); }
        .menu-cuerpo .menu-idiomas-desplegable a { padding-left: 2.1rem; }
        .menu-cuerpo .menu-idiomas a.activo i { margin-left: auto; width: auto; }

        /* ──────── DIVIDER ──────── */
        .divider-teal {
            height: 5px;
            background: linear-gradient(90deg, var(--primary-dark), var(--primary), var(--secondary), var(--primary), var(--primary-dark));
        }

        /* ──────── MAIN ──────── */
        main { flex: 1; }

        /* ──────── PAGE BANNER ──────── */
        /* Título a la izquierda, alineado con el logotipo del menú (mismo margen lateral que .navbar) */
        /* Fondo del banner sin foto: el degradado verde MULTIPLICADO sobre el mosaico de mandalas
           (img/background_green_mandala.webp). background-blend-mode: multiply mezcla las dos capas
           como en Photoshop: el mandala se ve teñido por los colores del degradado. */
        .page-banner {
            background-image:
                linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 55%, var(--secondary) 100%),
                url('{{ asset('img/background_green_mandala.webp') }}');
            background-size: cover, 330px auto;
            background-repeat: no-repeat, repeat;
            background-position: center, center top;
            background-blend-mode: multiply;
            color: #fff;
            padding: 3.5rem max(1.5rem, calc((100% - var(--ancho-max)) / 2)) 3.25rem;
            text-align: left;
            position: relative;
            overflow: hidden;
        }
        /* (Antes: trama de cruces en .page-banner::before; ahora el dibujo lo da el mandala) */
        /* Título en mayúsculas (Raleway) y, debajo, el adorno img/component_light.png que lo separa del subtítulo */
        .page-banner h1 {
            font-family: 'Raleway', sans-serif;
            font-weight: 300;
            font-size: clamp(1.8rem, 4vw, 3rem);
            line-height: 1.15;
            text-transform: uppercase;
            letter-spacing: .14em;
            position: relative;
        }
        .page-banner h1::after {
            content: ''; display: block;
            width: 280px; max-width: 70vw; height: 21px; margin: 1.1rem 0 1rem;
            background: url('{{ asset('img/component_light.png') }}') left center / contain no-repeat;
        }
        .page-banner p { font-size: 1.05rem; opacity: .9; position: relative; max-width: 40rem; }
        /* Banner con foto de fondo: <div class="page-banner con-foto" style="--foto: url(...)">
           El degradado verde va encima de la foto para que el texto blanco se lea (contraste AA) */
        .page-banner.con-foto {
            background: var(--primary-dark); /* mientras carga la foto */
            isolation: isolate; /* las capas ::before y ::after (z-index negativo) quedan dentro del banner, bajo el texto */
            /* Más alto que el banner normal para que se vea la foto; el título queda centrado en vertical */
            min-height: clamp(360px, 52vh, 520px);
            display: flex; flex-direction: column; justify-content: center; align-items: flex-start;
            padding-bottom: 3.5rem;
        }
        /* Capa de la foto, con efecto Ken Burns (zoom lento de ida y vuelta) y parallax:
           al bajar, el script del final le da --parallax y la foto se desplaza más despacio que la página.
           Sobra un 12 % por arriba y por abajo para que al moverse nunca se vea el borde. */
        .page-banner.con-foto::before {
            content: ''; position: absolute; inset: -12% 0; z-index: -2;
            background: var(--foto) center / cover no-repeat;
            translate: 0 var(--parallax, 0px);
            animation: banner-ken-burns 22s ease-in-out infinite alternate;
            will-change: transform, translate;
        }
        /* Degradado verde sobre la foto para que el texto blanco se lea (contraste AA) */
        .page-banner.con-foto::after {
            content: ''; position: absolute; inset: 0; z-index: -1;
            background: linear-gradient(135deg, rgba(18,52,55,.82) 0%, rgba(18,52,55,.6) 50%, rgba(47,122,129,.4) 100%);
        }
        @keyframes banner-ken-burns { from { scale: 1.02; } to { scale: 1.14; } }

        /* ──────── MARCA DE AGUA DEL LOGOTIPO ────────
           public/img/fondo_dialog.webp: las piedras del logo cortadas por la mitad, pegadas al borde izquierdo
           y centradas en vertical en el bloque que lleva la clase (se desplaza con él, no va fija).
           Se usa en Servicios (zona de las tarjetas) y en «Tipos de masajes» de la portada. */
        .con-marca-agua {
            background-image: url('{{ asset('img/fondo_dialog.webp') }}');
            background-repeat: no-repeat;
            background-position: left center;
            background-size: auto min(90%, 820px);
        }
        @media (max-width: 900px) {
            .con-marca-agua { background-size: auto min(70%, 460px); }
        }

        /* ──────── CONTENEDOR ──────── */
        .container { max-width: 1100px; margin: 0 auto; padding: 0 1.25rem; }
        .section { padding-top: 3rem; padding-bottom: 3rem; }

        /* ──────── BOTONES ──────── */
        .btn-primary-yf {
            display: inline-flex; align-items: center; gap: .4rem;
            background: var(--primary); color: #fff;
            padding: .65rem 1.6rem; border-radius: 25px;
            text-decoration: none; font-size: .9rem;
            font-family: 'Raleway', sans-serif; border: 2px solid transparent; cursor: pointer; /* mismo grosor que el borde de .btn-outline-yf: misma altura */
            transition: background .18s, transform .1s;
        }
        .btn-primary-yf:hover { background: var(--primary-dark); color: #fff; transform: translateY(-1px); }

        .btn-outline-yf {
            display: inline-flex; align-items: center; gap: .4rem;
            background: transparent; color: var(--primary);
            padding: .65rem 1.6rem; border-radius: 25px;
            text-decoration: none; font-size: .9rem;
            font-family: 'Raleway', sans-serif; border: 2px solid var(--primary); cursor: pointer;
            transition: all .18s;
        }
        .btn-outline-yf:hover { background: var(--primary); color: #fff; }

        .btn-salmon {
            display: inline-flex; align-items: center; gap: .4rem;
            background: var(--salmon); color: var(--primary-dark); font-weight: 500;
            padding: .65rem 1.6rem; border-radius: 25px;
            text-decoration: none; font-size: .9rem;
            font-family: 'Raleway', sans-serif; border: 2px solid transparent; cursor: pointer;
            transition: background .18s;
        }
        .btn-salmon:hover { background: #e8836f; color: var(--primary-dark); }


        /* ──────── ALERTS ──────── */
        .alert { display: flex; gap: .6rem; align-items: baseline; padding: .85rem 1.2rem; border-radius: 12px; margin-bottom: 1rem; }
        .alert-success { background: var(--selected-bg); color: var(--primary-dark); }
        .alert-error { background: #fde8e8; color: #700; }

        /* ──────── FOOTER ────────
           Arriba: logotipo, dirección y teléfono a la izquierda; enlaces a la derecha.
           Abajo (subfooter): copyright a la izquierda e idiomas a la derecha. Mismo ancho máximo que el menú. */
        .pie { background: var(--primary-dark); color: rgba(255,255,255,.72); font-size: .9rem; position: relative; isolation: isolate; }
        /* Entramado de mandalas sobre el verde sólido, sin cambiar el color:
           1) los filtros dejan solo las líneas del dibujo (fondo negro puro, líneas blancas):
              grayscale(1) → gris; brightness(.66) → el fondo queda justo por debajo del gris medio;
              contrast(25) → fondo a negro y líneas a blanco;
           2) mix-blend-mode: screen → el negro no altera el verde y las líneas lo aclaran un poco;
           3) opacity: .08 → intensidad del dibujo (subir para que se note más). */
        .pie::before {
            content: ''; position: absolute; inset: 0; z-index: -1; pointer-events: none;
            background: url('{{ asset('img/background_green_mandala.webp') }}') center top / 330px auto repeat;
            filter: grayscale(1) brightness(.66) contrast(25);
            mix-blend-mode: screen;
            opacity: .08;
        }
        .pie a { color: rgba(255,255,255,.85); text-decoration: none; transition: color .18s; }
        .pie a:hover { color: var(--secondary); }
        .pie-interior { max-width: calc(var(--ancho-max) + 3rem); margin: 0 auto; padding-inline: 1.5rem; } /* contenido de 1300 px, alineado con el menú */

        .pie-principal { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 3rem; padding-block: 4rem 3.5rem; }
        .pie-logo { display: inline-flex; align-items: center; gap: .6rem; font-family: 'Montez', cursive; font-size: 3.2rem; line-height: 1; color: #fff !important; }
        .pie-logo .logo-icono { font-size: 3rem; }
        .pie-lema { margin: 1rem 0 1.75rem; line-height: 1.6; }
        /* La dirección es larga: se limita el ancho para que se parta en dos líneas */
        .pie-contacto { list-style: none; display: grid; gap: .75rem; max-width: 21rem; }
        .pie-contacto li { display: flex; gap: .7rem; align-items: flex-start; line-height: 1.5; }
        .pie-contacto i { color: var(--secondary); font-size: 1.05rem; margin-top: .1rem; }

        .pie-enlaces { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 2rem; }
        .pie-enlaces h2 {
            font-size: .75rem; font-weight: 500; letter-spacing: .2em; text-transform: uppercase;
            color: var(--secondary); margin-bottom: 1.1rem;
        }
        .pie-enlaces ul { list-style: none; display: grid; gap: .7rem; }

        .pie-sub { border-top: 1px solid rgba(255,255,255,.1); }
        .pie-sub .pie-interior { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding-block: 1.25rem; font-size: .8rem; }
        .pie-pago { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; letter-spacing: .04em;
            color: rgba(255,255,255,.6) !important; padding: .3rem .8rem; border: 1px solid rgba(255,255,255,.14); border-radius: 999px; }
        .pie-pago:hover { color: #fff !important; border-color: rgba(255,255,255,.35); }
        .pie-pago-stripe { font-size: .95rem; }
        .pie-pago-marca { font-weight: 600; letter-spacing: .02em; }
        .footer-idiomas { display: flex; align-items: center; gap: .3rem .6rem; flex-wrap: wrap; }
        .footer-idiomas a { display: inline-flex; align-items: center; padding: .2rem; border-radius: 5px; border: 2px solid transparent; opacity: .75; }
        .footer-idiomas a:hover { opacity: 1; }
        .footer-idiomas a.activo { border-color: var(--terciario); opacity: 1; }
        .footer-idiomas .bandera { width: 26px; height: 18px; }

        @media (max-width: 900px) {
            .pie-principal { grid-template-columns: minmax(0, 1fr); gap: 2.5rem; padding-block: 3rem 2.5rem; }
        }
        @media (max-width: 560px) {
            .pie-interior { padding-inline: 1rem; }
            .pie-enlaces { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .pie-sub .pie-interior { flex-direction: column; text-align: center; }
        }

        /* ──────── PÁGINAS DE TEXTO (aviso legal, privacidad, términos) ────────
           Columna de lectura sobre el fondo de la página, sin tarjeta blanca:
           títulos ligeros y una línea fina antes de cada apartado */
        .texto-largo { max-width: 760px; margin: 0 auto; padding: 4rem 1.5rem 5rem; }
        .texto-largo h2 { font-size: clamp(1.7rem, 3vw, 2.2rem); font-weight: 300; line-height: 1.2; color: var(--primary-dark); margin-bottom: 1.25rem; }
        .texto-largo h3 {
            font-size: .8rem; font-weight: 500; letter-spacing: .2em; text-transform: uppercase; color: var(--primary);
            margin: 2.75rem 0 .9rem; padding-top: 2rem; border-top: 1px solid var(--selected-bg);
        }
        .texto-largo p, .texto-largo li { color: #3f5354; line-height: 1.85; }
        .texto-largo p + p { margin-top: 1rem; }
        .texto-largo ul { margin: .75rem 0 0 1.25rem; }
        .texto-largo li + li { margin-top: .35rem; }
        .texto-largo strong { color: var(--primary-dark); font-weight: 600; }
        .texto-largo .nota-traduccion { font-size: .8rem; color: #586b6c; text-align: center; margin-top: 3rem; }

        /* ──────── RESPONSIVE ──────── */
        @media (max-width: 768px) {
            .navbar { padding: .6rem 1rem; }
            .navbar-brand { font-size: 2.2rem; }
            .navbar-brand .logo-icono { font-size: 2.1rem; }
            .page-banner { padding: 2.25rem 1rem 2rem; }
            .page-banner h1 { letter-spacing: .1em; }
            body:has(> main > .page-banner:first-child):not(:has(> .avisos-sesion)) main > .page-banner:first-child {
                padding-top: calc(2.25rem + var(--alto-nav));
            }
            .page-banner p { font-size: .95rem; }
            /* Banner con foto: 100px menos que en escritorio (y menos margen abajo para que quepa) */
            .page-banner.con-foto { min-height: clamp(260px, calc(52vh - 100px), 420px); padding-bottom: 1.75rem; }
            .container { padding: 0 1rem; }
            .section { padding-top: 2rem; padding-bottom: 2rem; }
            .texto-largo { padding: 2.5rem 1.25rem 3.5rem; }
        }
    </style>
    @stack('styles')
</head>
<body>

{{-- Accesibilidad: primer elemento al pulsar Tab, salta el menú y va al contenido --}}
<a href="#contenido" class="saltar">{{ __('Saltar al contenido') }}</a>

<nav class="navbar" aria-label="{{ __('Menú principal') }}">
    <a href="{{ route('home') }}" class="navbar-brand"><span class="logo-icono" aria-hidden="true"></span>YoguiFit</a>

    <div class="nav-links">
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}" @if(request()->routeIs('home')) aria-current="page" @endif>{{ __('Inicio') }}</a>
        <a href="{{ route('servicios') }}" class="{{ request()->routeIs('servicios') ? 'active' : '' }}" @if(request()->routeIs('servicios')) aria-current="page" @endif>{{ __('Servicios') }}</a>
        <a href="{{ route('nosotros') }}" class="{{ request()->routeIs('nosotros') ? 'active' : '' }}" @if(request()->routeIs('nosotros')) aria-current="page" @endif>{{ __('Nosotros') }}</a>
        @auth
        <a href="{{ route('citas') }}" class="{{ request()->routeIs('citas') ? 'active' : '' }}" @if(request()->routeIs('citas')) aria-current="page" @endif>{{ __('Mis citas') }}</a>
        @if(Auth::user()->is_admin)
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.*') ? 'active' : '' }}" @if(request()->routeIs('admin.*')) aria-current="page" @endif>{{ __('Panel') }}</a>
        @endif
        @endauth
        <a href="{{ route('contacto') }}" class="{{ request()->routeIs('contacto') ? 'active' : '' }}" @if(request()->routeIs('contacto')) aria-current="page" @endif>{{ __('Contacto') }}</a>
    </div>

    <div class="header-derecha">
        @guest
        <div class="nav-auth">
            <a href="{{ route('login') }}" class="btn-outline">{{ __('Iniciar sesión') }}</a>
            <a href="{{ route('register') }}" class="btn-filled">{{ __('Registrarse') }}</a>
        </div>
        @endguest

        {{-- Selector de idioma --}}
        @include('layouts._selector-idioma')

        {{-- Lector de QR para validar citas (solo administrador) --}}
        @auth
            @if(Auth::user()->is_admin)
                <a href="{{ route('admin.escaner') }}" class="btn-menu btn-escaner" title="{{ __('Lector de QR') }}" aria-label="{{ __('Lector de QR') }}">
                    <i class="bi bi-qr-code-scan"></i>
                </a>
            @endif
        @endauth

        {{-- Ayuda: «?» en escritorio y el texto «Ayuda» en el móvil. Abre el popup de partials/ayuda --}}
        <button type="button" class="btn-menu btn-ayuda" id="abrirAyuda" title="{{ __('Ayuda') }}" aria-haspopup="dialog" aria-controls="yfAyuda">
            <i class="bi bi-question-lg" aria-hidden="true"></i>
            <span class="btn-ayuda-texto">{{ __('Ayuda') }}</span>
        </button>

        {{-- Botón que abre el menú lateral --}}
        <button type="button" class="btn-menu" id="abrirMenu" aria-label="{{ __('Abrir menú') }}" aria-controls="menuLateral" aria-expanded="false">
            @auth
                <i class="bi bi-person-circle icono-usuario"></i>
                <i class="bi bi-list icono-hamburguesa"></i>
                <span class="btn-menu-texto">{{ Str::limit(Auth::user()->name, 18) }}</span>
            @else
                <i class="bi bi-list"></i>
            @endauth
        </button>
    </div>
</nav>

{{-- ──────── MENÚ LATERAL ──────── --}}
<div class="menu-fondo" id="menuFondo"></div>
{{-- Cerrado lleva «inert»: ni el tabulador ni el lector de pantalla entran en él --}}
<aside class="menu-lateral" id="menuLateral" aria-label="{{ __('Menú') }}" inert>
    <div class="menu-cabecera">
        <button type="button" class="menu-cerrar" id="cerrarMenu" aria-label="{{ __('Cerrar menú') }}"><i class="bi bi-x-lg"></i></button>
        @auth
            <div class="menu-avatar">{{ Str::upper(Str::substr(Auth::user()->name, 0, 1)) }}</div>
            <div class="menu-nombre">{{ Auth::user()->name }}</div>
            <div class="menu-email">{{ Auth::user()->email }}</div>
            <span class="menu-rol">{{ Auth::user()->is_admin ? __('Administrador') : __('Cliente') }}</span>
        @else
            <div class="menu-avatar"><i class="bi bi-person"></i></div>
            <div class="menu-nombre">{{ __('¡Hola!') }}</div>
            <div class="menu-email">{{ __('Inicia sesión para reservar y ver tus citas.') }}</div>
            <div class="menu-acceso">
                <a href="{{ route('login') }}" class="entrar">{{ __('Iniciar sesión') }}</a>
                <a href="{{ route('register') }}" class="registrarse">{{ __('Registrarse') }}</a>
            </div>
        @endauth
    </div>

    <nav class="menu-cuerpo">
        <div class="menu-seccion">{{ __('Navegación') }}</div>
        <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'activo' : '' }}"><i class="bi bi-house-door"></i> {{ __('Inicio') }}</a>
        <a href="{{ route('servicios') }}" class="{{ request()->routeIs('servicios') ? 'activo' : '' }}"><i class="bi bi-grid-3x3-gap"></i> {{ __('Servicios') }}</a>

        @auth
            <div class="menu-seccion">{{ __('Mi cuenta') }}</div>
            <a href="{{ route('citas') }}" class="{{ request()->routeIs('citas') ? 'activo' : '' }}"><i class="bi bi-clock-history"></i> {{ __('Mis citas') }}</a>
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'activo' : '' }}"><i class="bi bi-person-gear"></i> {{ __('Mi perfil') }}</a>
            @if(Auth::user()->is_admin)
                <div class="menu-seccion">{{ __('Administración') }}</div>
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard', 'admin.clientes.*', 'admin.servicios.*') ? 'activo' : '' }}"><i class="bi bi-speedometer2"></i> {{ __('Panel de administración') }}</a>
                <a href="{{ route('admin.configuracion') }}" class="{{ request()->routeIs('admin.configuracion') ? 'activo' : '' }}"><i class="bi bi-gear"></i> {{ __('Configuración') }}</a>
            @endif
        @endauth


        <div class="menu-seccion">{{ __('Información') }}</div>
        <a href="{{ route('contacto') }}"><i class="bi bi-telephone"></i> {{ __('Contacto') }}</a>
        <a href="{{ route('donde-estamos') }}"><i class="bi bi-geo-alt"></i> {{ __('Dónde estamos') }}</a>
        <a href="{{ route('nosotros') }}" class="{{ request()->routeIs('nosotros') ? 'activo' : '' }}"><i class="bi bi-people"></i> {{ __('Nosotros') }}</a>
        <a href="{{ route('acerca-de') }}" class="{{ request()->routeIs('acerca-de') ? 'activo' : '' }}"><i class="bi bi-info-circle"></i> {{ __('Acerca de') }}</a>

        {{-- Idioma: solo en el móvil (en pantallas grandes está en la barra) --}}
        @php $idiomasMenu = \App\Models\Ajuste::idiomasActivos(); @endphp
        @if(count($idiomasMenu) > 1)
            <div class="menu-idiomas">
                <div class="menu-seccion">{{ __('Idioma') }}</div>
                {{-- Desplegable sin JavaScript: cerrado muestra el idioma actual --}}
                <details class="menu-idiomas-desplegable">
                    <summary>
                        <img src="{{ \App\Models\Ajuste::bandera(app()->getLocale()) }}" alt="" class="bandera">
                        {{ $idiomasMenu[app()->getLocale()] ?? Str::upper(app()->getLocale()) }}
                        <i class="bi bi-chevron-down flecha" aria-hidden="true"></i>
                    </summary>
                    @foreach($idiomasMenu as $codigo => $nombre)
                        <a href="{{ route('idioma', $codigo) }}" class="{{ app()->getLocale() === $codigo ? 'activo' : '' }}" @if(app()->getLocale() === $codigo) aria-current="true" @endif>
                            <img src="{{ \App\Models\Ajuste::bandera($codigo) }}" alt="" class="bandera"> {{ $nombre }}
                            @if(app()->getLocale() === $codigo) <i class="bi bi-check-lg"></i> @endif
                        </a>
                    @endforeach
                </details>
            </div>
        @endif
    </nav>

    <div class="menu-pie">
        <div class="menu-version"><i class="bi bi-git"></i> {{ __('Versión') }} {{ $versionApp ?? '—' }}</div>
        @auth
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="menu-salir"><i class="bi bi-box-arrow-right"></i> {{ __('Cerrar sesión') }}</button>
            </form>
        @endauth
    </div>
</aside>

<div class="divider-teal divider-cabecera"></div>

@if(session('success'))
    <div class="container avisos-sesion" style="padding-top:1rem">
        <div class="alert alert-success" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i> {{ session('success') }}</div>
    </div>
@endif
@error('inicio')
    <div class="container avisos-sesion" style="padding-top:1rem">
        <div class="alert alert-error" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> {{ $message }}</div>
    </div>
@enderror
@if(session('error'))
    <div class="container avisos-sesion" style="padding-top:1rem">
        <div class="alert alert-error" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> {{ session('error') }}</div>
    </div>
@endif

<main id="contenido" tabindex="-1">
    @yield('content')
</main>

<div class="divider-teal"></div>

<footer class="pie">
    @php
        $telefono = \App\Models\Ajuste::valor('centro_telefono');
    @endphp
    <div class="pie-interior pie-principal">
        {{-- Izquierda: logotipo, lema, dirección y teléfono (Panel › Configuración › Datos del centro).
             El email no se publica: para escribir está el formulario de Contacto (enlace a la derecha). --}}
        <div class="pie-marca">
            <a href="{{ route('home') }}" class="pie-logo"><span class="logo-icono" aria-hidden="true"></span>YoguiFit</a>
            <p class="pie-lema">{{ __('Especialistas en terapia deportiva y masaje Thai Fusión') }}</p>
            <ul class="pie-contacto">
                <li><i class="bi bi-geo-alt" aria-hidden="true"></i> <span>{{ \App\Models\Ajuste::valor('centro_direccion') }}</span></li>
                <li><i class="bi bi-telephone" aria-hidden="true"></i> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $telefono) }}">{{ $telefono }}</a></li>
            </ul>
        </div>

        {{-- Derecha: enlaces en tres columnas --}}
        <nav class="pie-enlaces" aria-label="{{ __('Enlaces del pie de página') }}">
            <div>
                <h2>{{ __('Explora') }}</h2>
                <ul>
                    <li><a href="{{ route('home') }}">{{ __('Inicio') }}</a></li>
                    <li><a href="{{ route('servicios') }}">{{ __('Servicios') }}</a></li>
                    <li><a href="{{ route('niveles') }}">{{ __('Niveles de fidelidad') }}</a></li>
                </ul>
            </div>
            <div>
                <h2>{{ __('Información') }}</h2>
                <ul>
                    <li><a href="{{ route('nosotros') }}">{{ __('Nosotros') }}</a></li>
                    <li><a href="{{ route('acerca-de') }}">{{ __('Acerca de') }}</a></li>
                    <li><a href="{{ route('contacto') }}">{{ __('Contacto') }}</a></li>
                    <li><a href="{{ route('donde-estamos') }}">{{ __('Dónde estamos') }}</a></li>
                </ul>
            </div>
            <div>
                <h2>{{ __('Legal') }}</h2>
                <ul>
                    <li><a href="{{ route('aviso-legal') }}">{{ __('Aviso legal') }}</a></li>
                    <li><a href="{{ route('politica-privacidad') }}">{{ __('Política de privacidad') }}</a></li>
                    <li><a href="{{ route('terminos-condiciones') }}">{{ __('Términos y condiciones') }}</a></li>
                </ul>
            </div>
        </nav>
    </div>

    {{-- Subfooter: copyright a la izquierda e idiomas a la derecha --}}
    <div class="pie-sub">
        <div class="pie-interior">
            <p>© {{ date('Y') }} YoguiFit · {{ __('Versión') }} {{ $versionApp ?? '—' }}</p>
            {{-- Sello discreto de pago seguro: enlaza al punto «Pagos» de los términos y condiciones --}}
            <a href="{{ route('terminos-condiciones') }}" class="pie-pago">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span>{{ __('Pago seguro con') }}</span>
                <i class="bi bi-stripe pie-pago-stripe" aria-hidden="true"></i><span class="pie-pago-marca">Stripe</span>
            </a>
            @if(count(\App\Models\Ajuste::idiomasActivos()) > 1)
            <div class="footer-idiomas" role="group" aria-label="{{ __('Idioma') }}">
                @foreach(\App\Models\Ajuste::idiomasActivos() as $codigo => $nombre)
                    <a href="{{ route('idioma', $codigo) }}" class="{{ app()->getLocale() === $codigo ? 'activo' : '' }}" title="{{ $nombre }}" aria-label="{{ $nombre }}" @if(app()->getLocale() === $codigo) aria-current="true" @endif><img src="{{ \App\Models\Ajuste::bandera($codigo) }}" alt="" class="bandera"></a>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</footer>

<script>
    // Barra de menú: transparente arriba y con efecto cristal al hacer scroll.
    // - Clase .nav-scroll: en cuanto se baja un poco (páginas con fondo claro arriba).
    // - Variable --progreso-nav (0 → 1 en los primeros 350 px): en las páginas con cabecera oscura
    //   la barra se va volviendo translúcida poco a poco, al ritmo del scroll.
    const barra = document.querySelector('.navbar');
    const RECORRIDO_BARRA = 350;
    let pendienteBarra = false;
    function actualizarBarra() {
        pendienteBarra = false;
        const progreso = Math.min(window.scrollY / RECORRIDO_BARRA, 1);
        barra.style.setProperty('--progreso-nav', progreso.toFixed(3));
        barra.classList.toggle('nav-scroll', window.scrollY > 8);
    }
    function alHacerScroll() {
        // Se calcula una sola vez por fotograma (requestAnimationFrame), aunque lleguen muchos eventos
        if (!pendienteBarra) { pendienteBarra = true; requestAnimationFrame(actualizarBarra); }
    }
    // Alto real de la barra (variable CSS --alto-nav), para que la cabecera de la página encaje debajo.
    // ResizeObserver lo vuelve a medir si cambia (al cargar las fuentes, al girar el móvil…)
    function medirBarra() {
        document.documentElement.style.setProperty('--alto-nav', barra.offsetHeight + 'px');
    }
    window.addEventListener('scroll', alHacerScroll, { passive: true });
    if ('ResizeObserver' in window) new ResizeObserver(medirBarra).observe(barra);
    actualizarBarra();
    medirBarra();

    // Parallax de los banners con foto: la foto baja a un 35 % de la velocidad del scroll.
    // Solo mientras el banner se ve, y nunca si el sistema pide «reducir movimiento».
    const bannerFoto = document.querySelector('.page-banner.con-foto');
    if (bannerFoto && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        let pendienteParallax = false;
        const moverFoto = () => {
            pendienteParallax = false;
            const caja = bannerFoto.getBoundingClientRect();
            if (caja.bottom < 0 || caja.top > innerHeight) return;
            bannerFoto.style.setProperty('--parallax', (Math.max(-caja.top, 0) * 0.35).toFixed(1) + 'px');
        };
        window.addEventListener('scroll', () => {
            if (!pendienteParallax) { pendienteParallax = true; requestAnimationFrame(moverFoto); }
        }, { passive: true });
        moverFoto();
    }

    // Abrir y cerrar el menú lateral
    const botonMenu = document.getElementById('abrirMenu');

    const menuLateral = document.getElementById('menuLateral');

    // Al abrir, el foco pasa al menú; al cerrar, vuelve al botón (navegación con teclado)
    function abrirMenu() {
        document.body.classList.add('menu-abierto');
        botonMenu.setAttribute('aria-expanded', 'true');
        menuLateral.inert = false;
        document.getElementById('cerrarMenu').focus();
    }
    function cerrarMenu() {
        if (!document.body.classList.contains('menu-abierto')) return;
        document.body.classList.remove('menu-abierto');
        botonMenu.setAttribute('aria-expanded', 'false');
        menuLateral.inert = true;
        botonMenu.focus();
    }

    botonMenu.addEventListener('click', abrirMenu);
    document.getElementById('cerrarMenu').addEventListener('click', cerrarMenu);
    document.getElementById('menuFondo').addEventListener('click', cerrarMenu);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarMenu(); });

    // El desplegable de idioma del header se cierra al pulsar fuera de él (o con Escape)
    document.addEventListener('click', e => {
        document.querySelectorAll('details.idioma-selector[open]').forEach(d => {
            if (!d.contains(e.target)) d.removeAttribute('open');
        });
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') document.querySelectorAll('details.idioma-selector[open]').forEach(d => d.removeAttribute('open'));
    });
</script>
@include('partials.mostrar-contrasena')
@include('partials.confirmar')
@include('partials.ayuda')
@stack('scripts')
</body>
</html>
