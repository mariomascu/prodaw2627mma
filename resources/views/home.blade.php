{{--
    PORTADA (ruta «home», HomeController@index)

    Inspirada en la web real del centro (www.yoguifit.com), con el mismo orden de secciones:
      1. Hero con slider ......... datos en HomeController ($diapositivas), JS en resources/js/hero-slider.js
      2. Accesos rápidos
      3. Tipos de masajes ........ los 3 primeros masajes de la base de datos ($masajes)
      4. «Ama tu cuerpo»
      5. Bienvenidos a YoguiFit .. horario flexible e indicaciones
      5b. Niveles de fidelidad ... escala Bronze/Silver/Gold (partials/escala-niveles) y nivel del cliente
      6. Cursos (#cursos) ........ AVISO: admisión por la administradora y grupo mínimo
      7. Opiniones de clientes
      8. Haz un regalo / ¿Alguna duda?
    Fotos: public/img/ (las de public/img/home/ vienen de la web real, convertidas a WebP).
--}}
@extends('layouts.yoguifit')
@section('title', 'YoguiFit — ' . __('Inicio'))

@push('styles')
<style>
    /* ═══════════════ 1. HERO CON SLIDER ═══════════════ */
    .hero-slider {
        position: relative;
        height: clamp(520px, 86vh, 780px);
        overflow: hidden;
        background: var(--primary-dark);
        color: #fff;
        isolation: isolate;
    }
    .slide {
        position: absolute; inset: 0;
        opacity: 0; visibility: hidden;
        transition: opacity 1.1s ease, visibility 0s linear 1.1s;
    }
    .slide.is-active { opacity: 1; visibility: visible; transition: opacity 1.1s ease; z-index: 1; }
    .slide img {
        position: absolute; inset: 0; width: 100%; height: 100%;
        object-fit: cover; object-position: var(--foco, center);
        transform: scale(1.12); /* = final del zoom: al salir la diapositiva no da un salto */
    }
    /* Zoom muy lento de la foto activa (efecto «Ken Burns»).
       Es una ANIMACIÓN y no una transición: así también se ejecuta en la primera diapositiva
       al cargar la página (una transición solo arranca cuando la clase cambia). */
    .slide.is-active img { animation: ken-burns 8s ease-out both; }
    @keyframes ken-burns { from { transform: scale(1.02); } to { transform: scale(1.12); } }
    /* Velo de color para que el texto se lea siempre (contraste AA) */
    .slide::after {
        content: ''; position: absolute; inset: 0;
        background:
            linear-gradient(90deg, rgba(18,52,55,.92) 0%, rgba(18,52,55,.72) 38%, rgba(18,52,55,.15) 72%, rgba(18,52,55,0) 100%),
            linear-gradient(0deg, rgba(18,52,55,.55) 0%, rgba(18,52,55,0) 35%);
    }
    .slide-contenido {
        position: relative; z-index: 2; height: 100%;
        max-width: 1180px; margin: 0 auto; padding: var(--alto-nav, 66px) 1.5rem 6.5rem; /* arriba: hueco del menú transparente */
        display: flex; flex-direction: column; justify-content: center;
    }
    .slide-contenido > * { max-width: 34rem; }
    .slide-antetitulo {
        display: inline-flex; align-items: center; gap: .6rem;
        font-size: .8rem; font-weight: 500; letter-spacing: .22em; text-transform: uppercase;
        color: var(--secondary);
    }
    .slide-antetitulo::before { content: ''; width: 2.2rem; height: 1px; background: currentColor; }
    .slide-titulo {
        font-size: clamp(2.3rem, 5.2vw, 4rem); font-weight: 300; line-height: 1.05;
        letter-spacing: -.01em; margin: 1rem 0 1.1rem;
    }
    .slide-texto { font-size: clamp(1rem, 1.4vw, 1.15rem); line-height: 1.65; color: rgba(255,255,255,.9); font-weight: 300; }
    .slide-acciones { display: flex; flex-wrap: wrap; gap: .8rem; margin-top: 2rem; }
    /* Entrada escalonada del texto de la diapositiva activa (animación: funciona también al cargar) */
    .slide.is-active .slide-contenido > * { animation: texto-entra .8s cubic-bezier(.2,.7,.2,1) .25s both; }
    .slide.is-active .slide-contenido > :nth-child(2) { animation-delay: .37s; }
    .slide.is-active .slide-contenido > :nth-child(3) { animation-delay: .49s; }
    .slide.is-active .slide-contenido > :nth-child(4) { animation-delay: .61s; }
    @keyframes texto-entra { from { opacity: 0; transform: translateY(14px); } }

    .btn-hero {
        display: inline-flex; align-items: center; gap: .55rem;
        padding: .95rem 1.9rem; border-radius: 999px; text-decoration: none;
        font-size: .88rem; font-weight: 500; letter-spacing: .08em; text-transform: uppercase;
        transition: background .2s, color .2s, transform .2s;
    }
    .btn-hero-principal { background: var(--salmon); color: var(--primary-dark); border: 1px solid transparent; } /* mismo alto que el secundario */
    .btn-hero-principal:hover { background: #fff; color: var(--primary-dark); transform: translateY(-2px); }
    .btn-hero-secundario { color: #fff; border: 1px solid rgba(255,255,255,.6); }
    .btn-hero-secundario:hover { background: rgba(255,255,255,.14); color: #fff; }

    /* Controles: solo se ven si el JavaScript está activo (clase .is-listo) */
    .slider-controles {
        position: absolute; z-index: 3; left: 0; right: 0; bottom: 4rem; /* por encima de la tarjeta de accesos rápidos */
        max-width: 1180px; margin: 0 auto; padding: 0 1.5rem;
        display: none; align-items: center; gap: .4rem;
    }
    .hero-slider.is-listo .slider-controles { display: flex; }
    .slider-puntos { display: flex; gap: .55rem; list-style: none; }
    .slider-punto {
        position: relative; width: 2.6rem; height: 24px; padding: 0; border: 0; background: none; cursor: pointer;
    }
    .slider-punto::before, .slider-punto::after {
        content: ''; position: absolute; left: 0; top: 50%; height: 3px; margin-top: -1.5px; border-radius: 3px;
    }
    .slider-punto::before { right: 0; background: rgba(255,255,255,.38); }
    .slider-punto::after { width: 0; background: #fff; }
    .slider-punto[aria-current="true"]::after { width: 100%; }
    .hero-slider.is-animando .slider-punto[aria-current="true"]::after { animation: progreso var(--intervalo, 6s) linear forwards; }
    @keyframes progreso { from { width: 0; } to { width: 100%; } }

    /* Botón de pausa discreto, junto a las rayas (obligatorio por accesibilidad: WCAG 2.2.2) */
    .slider-pausa {
        width: 32px; height: 32px; margin-left: .35rem; border-radius: 50%; cursor: pointer;
        display: grid; place-items: center; font-size: 1rem;
        background: none; border: 0; color: rgba(255,255,255,.6);
        transition: color .2s, background .2s;
    }
    .slider-pausa:hover { color: #fff; background: rgba(255,255,255,.12); }

    /* ═══════════════ 2. ACCESOS RÁPIDOS ═══════════════ */
    .accesos { position: relative; z-index: 5; margin-top: -2.5rem; }
    .accesos-grid {
        display: grid; grid-template-columns: repeat(3, 1fr);
        background: #fff; border-radius: 18px; overflow: hidden;
        box-shadow: 0 18px 50px rgba(18,52,55,.16);
    }
    .acceso {
        display: flex; align-items: center; gap: 1rem; padding: 1.5rem 1.6rem;
        text-decoration: none; color: var(--primary-dark);
        transition: background .2s;
    }
    .acceso + .acceso { border-left: 1px solid var(--selected-bg); }
    .acceso:hover { background: #f3f8f7; }
    .acceso i { font-size: 1.6rem; color: var(--primary); width: 3rem; height: 3rem; display: grid; place-items: center; background: var(--selected-bg); border-radius: 50%; flex-shrink: 0; }
    .acceso strong { display: block; font-weight: 500; }
    .acceso small { color: #586b6c; font-size: .82rem; }

    /* ═══════════════ TÍTULOS DE SECCIÓN ═══════════════ */
    .seccion { padding: 5.5rem 0; }
    .seccion-cabecera { text-align: center; max-width: 640px; margin: 0 auto 3rem; }
    .seccion-antetitulo {
        display: block; font-size: .78rem; font-weight: 500; letter-spacing: .22em; text-transform: uppercase;
        color: var(--primary); margin-bottom: .6rem;
    }
    .seccion-titulo { font-size: clamp(1.9rem, 3.6vw, 2.6rem); font-weight: 300; color: var(--primary-dark); line-height: 1.15; }
    .seccion-titulo em { font-family: 'Montez', cursive; font-style: normal; color: var(--primary); font-size: 1.25em; }
    .seccion-intro { color: #4d5f60; line-height: 1.75; margin-top: 1rem; }

    /* ═══════════════ 3. TIPOS DE MASAJES ═══════════════ */
    .masajes-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.75rem; }
    .masaje {
        background: #fff; border-radius: 18px; overflow: hidden;
        box-shadow: 0 4px 22px rgba(52,130,137,.1);
        display: flex; flex-direction: column;
        transition: transform .3s, box-shadow .3s;
    }
    .masaje:hover { transform: translateY(-6px); box-shadow: 0 16px 40px rgba(52,130,137,.2); }
    .masaje-foto { aspect-ratio: 4 / 3; overflow: hidden; background: var(--selected-bg); }
    .masaje-foto img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s ease; }
    .masaje:hover .masaje-foto img { transform: scale(1.06); }
    .masaje-cuerpo { padding: 1.5rem 1.6rem 1.7rem; display: flex; flex-direction: column; flex: 1; }
    .masaje-cuerpo h3 { font-size: 1.15rem; font-weight: 500; color: var(--primary-dark); margin-bottom: .55rem; }
    .masaje-cuerpo p { color: #4d5f60; font-size: .92rem; line-height: 1.65; flex: 1; }
    .masaje-pie { display: flex; align-items: center; justify-content: space-between; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--selected-bg); }
    .masaje-precio { font-weight: 600; color: var(--primary-dark); }
    .masaje-precio small { font-weight: 400; color: #586b6c; margin-left: .35rem; }
    .enlace-flecha { color: var(--primary); font-weight: 500; text-decoration: none; display: inline-flex; gap: .35rem; align-items: center; font-size: .9rem; }
    .enlace-flecha:hover { color: var(--primary-dark); }
    .enlace-flecha i { transition: transform .2s; }
    .enlace-flecha:hover i { transform: translateX(3px); }
    .seccion-mas { text-align: center; margin-top: 2.5rem; }

    /* ═══════════════ 4. AMA TU CUERPO ═══════════════ */
    .cita-cuerpo {
        background: #e6f1ef url('{{ asset('img/fondo_mandala_blanco_contraste.webp') }}') repeat center;
        text-align: center; padding: 6rem 1.5rem;
    }
    .cita-cuerpo blockquote { max-width: 820px; margin: 0 auto; }
    .cita-cuerpo blockquote p:first-child {
        font-size: clamp(1.6rem, 3.4vw, 2.4rem); font-weight: 300; line-height: 1.3; color: var(--primary-dark);
    }
    .cita-cuerpo blockquote p:first-child em { font-family: 'Montez', cursive; font-style: normal; color: var(--primary); font-size: 1.2em; }
    .cita-cuerpo .cita-texto { max-width: 640px; margin: 1.5rem auto 2rem; color: #3f5354; line-height: 1.8; }

    /* ═══════════════ 5. BIENVENIDOS ═══════════════ */
    .bienvenida { display: grid; grid-template-columns: 5fr 6fr; gap: 4rem; align-items: center; }
    .bienvenida-foto { position: relative; }
    .bienvenida-foto img { width: 100%; aspect-ratio: 4 / 5; object-fit: cover; border-radius: 200px 200px 18px 18px; display: block; }
    .bienvenida-foto::before {
        content: ''; position: absolute; inset: 1.25rem -1.25rem -1.25rem 1.25rem; z-index: -1;
        border: 1px solid var(--terciario); border-radius: 200px 200px 18px 18px;
    }
    .bienvenida .seccion-cabecera { text-align: left; margin: 0 0 1.5rem; }
    .datos-centro { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin: 2rem 0; }
    .dato-centro { background: #fff; border-radius: 14px; padding: 1.25rem; box-shadow: 0 2px 14px rgba(52,130,137,.08); }
    .dato-centro i { color: var(--primary); font-size: 1.4rem; }
    .dato-centro h3 { font-size: .8rem; letter-spacing: .14em; text-transform: uppercase; color: var(--primary-dark); margin: .5rem 0 .35rem; font-weight: 600; }
    .dato-centro p { font-size: .9rem; color: #4d5f60; line-height: 1.6; }

    /* ═══════════════ 5b. NIVELES DE FIDELIDAD ═══════════════ */
    .fidelidad { border-top: 1px solid var(--selected-bg); }
    .fidelidad .seccion-cabecera { margin-bottom: 3.5rem; }
    .fidelidad-cliente { text-align: center; margin: -1.5rem 0 3rem; color: #3f5354; }
    .fidelidad-cliente p + * { margin-top: .8rem; }
    /* Los dos botones exactamente del mismo tamaño: dos columnas iguales (una sola en móvil) */
    .fidelidad-acciones { display: grid; grid-template-columns: repeat(2, minmax(0, 17rem)); justify-content: center; gap: .8rem; margin-top: 3.5rem; }
    .fidelidad-acciones a { justify-content: center; }
    @media (max-width: 560px) { .fidelidad-acciones { grid-template-columns: minmax(0, 20rem); } }

    /* ═══════════════ 6. CURSOS: AVISO DE ADMISIÓN ═══════════════ */
    .cursos { background: var(--primary-dark); color: #fff; position: relative; overflow: hidden; scroll-margin-top: 80px; }
    /* Fondo verde oscuro y, desde la mitad hacia la derecha, el entramado de mandalas del pie
       que va apareciendo poco a poco:
       1) mismo truco que el pie: los filtros dejan solo las líneas del mandala (fondo negro,
          líneas blancas) y mix-blend-mode: screen las suma al verde sin cambiar su color;
       2) mask-image con un degradado: la máscara decide qué parte de la capa se ve
          (transparente = no se ve, negro = se ve entera). Hasta el 45 % del ancho no se ve
          nada y desde ahí va apareciendo hasta el borde derecho;
       3) opacity: .1 → muy tenue incluso en el borde. */
    .cursos::before {
        content: ''; position: absolute; inset: 0; pointer-events: none;
        background: url('{{ asset('img/background_green_mandala.webp') }}') center top / 330px auto repeat;
        filter: grayscale(1) brightness(.66) contrast(25);
        mix-blend-mode: screen;
        opacity: .1;
        -webkit-mask-image: linear-gradient(90deg, transparent 0%, transparent 45%, #000 100%);
                mask-image: linear-gradient(90deg, transparent 0%, transparent 45%, #000 100%);
    }
    .cursos-grid { position: relative; display: grid; grid-template-columns: 6fr 5fr; gap: 4rem; align-items: center; }
    .cursos .seccion-cabecera { text-align: left; margin: 0 0 1.25rem; }
    .cursos .seccion-antetitulo { color: var(--secondary); }
    .cursos .seccion-titulo { color: #fff; }
    .cursos .seccion-titulo em { color: var(--secondary); }
    .cursos .seccion-intro { color: rgba(255,255,255,.85); }
    .pasos { list-style: none; counter-reset: paso; display: grid; gap: 1.1rem; margin: 2rem 0; }
    .pasos li { counter-increment: paso; display: grid; grid-template-columns: 2.6rem 1fr; gap: 1rem; align-items: start; }
    .pasos li::before {
        content: counter(paso); width: 2.6rem; height: 2.6rem; border-radius: 50%;
        display: grid; place-items: center; font-weight: 600;
        border: 1px solid var(--secondary); color: var(--secondary);
    }
    .pasos strong { display: block; font-weight: 500; margin-bottom: .15rem; }
    .pasos span { color: rgba(255,255,255,.8); font-size: .92rem; line-height: 1.6; }
    /* Foto en forma de CANTO RODADO (como las piedras del logotipo): border-radius con 8 valores
       da una silueta orgánica. Detrás, el mismo contorno en línea y una piedra salmón más pequeña.
       La forma «respira» muy despacio (animación canto); se detiene con «reducir movimiento». */
    .cursos-foto { position: relative; isolation: isolate; padding: 1.5rem; }
    .cursos-foto img {
        width: 100%; aspect-ratio: 4 / 5; object-fit: cover; object-position: center 30%; display: block;
        border-radius: 58% 42% 46% 54% / 44% 50% 50% 56%;
        box-shadow: 0 30px 60px rgba(0,0,0,.35);
        animation: canto 14s ease-in-out infinite alternate;
    }
    .cursos-foto::before {   /* contorno en línea, desplazado */
        content: ''; position: absolute; inset: 0 2.5rem 3rem 0; z-index: -1;
        border: 1px solid rgba(142,212,204,.5);
        border-radius: 46% 54% 58% 42% / 52% 44% 56% 48%;
        animation: canto 18s ease-in-out infinite alternate-reverse;
    }
    .cursos-foto::after {    /* piedra salmón pequeña */
        content: ''; position: absolute; right: .25rem; bottom: 1.75rem; width: 22%; aspect-ratio: 1.25; z-index: 1;
        background: var(--salmon); opacity: .9;
        border-radius: 55% 45% 50% 50% / 60% 55% 45% 40%;
        box-shadow: 0 12px 26px rgba(0,0,0,.3);
    }
    @keyframes canto {
        50%  { border-radius: 48% 52% 55% 45% / 52% 46% 54% 48%; }
        100% { border-radius: 54% 46% 42% 58% / 47% 56% 44% 53%; }
    }

    /* ═══════════════ 7. OPINIONES ═══════════════ */
    .opiniones-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.75rem; }
    .opinion {
        background: #fff; border-radius: 18px; padding: 2rem 1.75rem 1.75rem; position: relative;
        box-shadow: 0 4px 22px rgba(52,130,137,.09); display: flex; flex-direction: column;
    }
    .opinion::before {
        content: '\201C'; position: absolute; top: .4rem; right: 1.25rem;
        font-size: 5rem; line-height: 1; color: var(--selected-bg); font-family: Georgia, serif;
    }
    .estrellas { color: #b7791f; margin-bottom: .9rem; letter-spacing: .1em; }
    .opinion blockquote { color: #3f5354; line-height: 1.75; flex: 1; position: relative; }
    .opinion figcaption { display: flex; align-items: center; gap: .75rem; margin-top: 1.5rem; font-weight: 500; color: var(--primary-dark); }
    .opinion-inicial { width: 2.6rem; height: 2.6rem; border-radius: 50%; background: var(--primary); color: #fff; display: grid; place-items: center; font-weight: 600; }

    /* ═══════════════ 8. REGALO Y DUDAS ═══════════════ */
    .cierre-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.75rem; }
    .cierre-tarjeta { border-radius: 18px; padding: 2.75rem 2.5rem; }
    .cierre-tarjeta h2 { font-size: 1.8rem; font-weight: 300; margin: .4rem 0 .9rem; }
    .cierre-tarjeta h2 em { font-family: 'Montez', cursive; font-style: normal; font-size: 1.3em; }
    .cierre-tarjeta p { line-height: 1.75; margin-bottom: 1.5rem; }
    .cierre-regalo { background: linear-gradient(135deg, #fde3dc 0%, #fbeee9 100%); color: var(--primary-dark);
        position: relative; isolation: isolate; overflow: hidden; }
    /* Entramado de mandalas sobre el rosa, sin cambiar el color (como el pie, pero en fondo claro):
       1) filtros que dejan solo las líneas del dibujo de img/fondo_mandala_blanco_contraste.webp:
          grayscale(1) → gris; brightness(.59) → el fondo queda justo por encima del gris medio y las
          líneas (más oscuras) por debajo; contrast(25) → fondo a blanco y líneas a negro;
       2) mix-blend-mode: multiply → el blanco no altera el rosa y las líneas lo oscurecen un poco;
       3) opacity: .18 → intensidad del dibujo. */
    .cierre-regalo::before {
        content: ''; position: absolute; inset: 0; z-index: -1; pointer-events: none;
        background: url('{{ asset('img/fondo_mandala_blanco_contraste.webp') }}') center top / 330px auto repeat;
        filter: grayscale(1) brightness(.60) contrast(25);
        mix-blend-mode: multiply;
        opacity: .08;
    }
    .cierre-regalo h2 em { color: #b0523e; }
    .cierre-regalo .seccion-antetitulo { color: var(--primary-dark); }
    .cierre-dudas { background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color: #fff; }
    .cierre-dudas .seccion-antetitulo { color: var(--secondary); }
    .cierre-acciones { display: flex; flex-wrap: wrap; gap: .75rem; }
    .btn-claro { display: inline-flex; align-items: center; gap: .45rem; padding: .75rem 1.4rem; border-radius: 999px; background: #fff; color: var(--primary-dark); text-decoration: none; font-weight: 500; font-size: .9rem; }
    .btn-claro:hover { background: var(--selected-bg); color: var(--primary-dark); }
    .btn-borde-claro { display: inline-flex; align-items: center; gap: .45rem; padding: .75rem 1.4rem; border-radius: 999px; border: 1px solid rgba(255,255,255,.7); color: #fff; text-decoration: none; font-size: .9rem; }
    .btn-borde-claro:hover { background: rgba(255,255,255,.14); color: #fff; }
    .btn-oscuro { display: inline-flex; align-items: center; gap: .45rem; padding: .75rem 1.4rem; border-radius: 999px; background: var(--primary-dark); color: #fff; text-decoration: none; font-weight: 500; font-size: .9rem; }
    .btn-oscuro:hover { background: var(--primary); color: #fff; }

    /* Aparición suave de las secciones al hacer scroll (solo con JS y sin «reducir movimiento») */
    .js .aparece { opacity: 0; transform: translateY(24px); transition: opacity .8s ease, transform .8s cubic-bezier(.2,.7,.2,1); }
    .js .aparece.visible { opacity: 1; transform: none; }

    /* ═══════════════ RESPONSIVE ═══════════════ */
    @media (max-width: 900px) {
        .masajes-grid, .opiniones-grid { grid-template-columns: 1fr; max-width: 520px; margin: 0 auto; }
        .bienvenida, .cursos-grid, .cierre-grid { grid-template-columns: 1fr; gap: 2.5rem; }
        .bienvenida-foto { max-width: 420px; margin: 0 auto; }
        .cursos-foto { max-width: 360px; margin: 0 auto; order: -1; }
        .accesos-grid { grid-template-columns: 1fr; }
        .acceso + .acceso { border-left: 0; border-top: 1px solid var(--selected-bg); }
    }
    @media (max-width: 768px) {
        .hero-slider { height: clamp(460px, calc(88vh - 100px), 620px); } /* 100px menos que antes: clamp(560px, 88vh, 720px) */
        .slide::after { background: linear-gradient(0deg, rgba(18,52,55,.95) 0%, rgba(18,52,55,.75) 50%, rgba(18,52,55,.2) 100%); }
        .slide img { object-position: var(--foco-movil, var(--foco, center)); } /* encuadre propio para el móvil */
        .slide-contenido { justify-content: flex-end; padding: 0 1rem 7.5rem; }
        .slider-controles { padding: 0 1rem; bottom: 3.5rem; }
        .slider-contador { display: none; }
        .seccion { padding: 3.75rem 0; }
        .cita-cuerpo { padding: 4rem 1rem; }
        .datos-centro { grid-template-columns: 1fr; }
        .cierre-tarjeta { padding: 2rem 1.5rem; }
    }

    /* Quien pide «reducir movimiento» en su sistema: sin zoom, sin desplazamientos */
    @media (prefers-reduced-motion: reduce) {
        .slide, .slide img, .slide .slide-contenido > *, .masaje, .masaje-foto img, .js .aparece { transition: none !important; }
        .slide img, .slide.is-active img { transform: none; animation: none; }
        .slide.is-active .slide-contenido > * { animation: none; }
        .cursos-foto img, .cursos-foto::before { animation: none; }
        .js .aparece { opacity: 1; transform: none; }
        .hero-slider.is-animando .slider-punto[aria-current="true"]::after { animation: none; }
    }
</style>
@endpush

@section('content')

{{-- ═══════════════ 1. HERO CON SLIDER ═══════════════ --}}
<section class="hero-slider" data-hero-slider
         aria-roledescription="{{ __('carrusel') }}" aria-label="{{ __('Presentación de YoguiFit') }}">

    {{-- Título principal de la página (uno solo, fuera del slider para que no se oculte al cambiar de diapositiva).
         Es invisible en pantalla, pero los lectores de pantalla y los buscadores lo leen. --}}
    <h1 class="sr-only">YoguiFit — {{ __('Especialistas en terapia deportiva y masaje Thai Fusión') }}</h1>

    {{-- Las diapositivas. Sin JavaScript solo se ve la primera (ya trae .is-active). --}}
    <div data-viva aria-live="off">
        @foreach($diapositivas as $i => $d)
        <div class="slide {{ $i === 0 ? 'is-active' : '' }}" data-slide
             role="group" aria-roledescription="{{ __('diapositiva') }}"
             aria-label="{{ __(':actual de :total', ['actual' => $i + 1, 'total' => count($diapositivas)]) }}"
             @if($i > 0) aria-hidden="true" inert @endif
             style="--foco: {{ $d['foco'] }}; --foco-movil: {{ $d['foco_movil'] ?? $d['foco'] }}">
            <img src="{{ asset($d['imagen']) }}" alt="{{ $d['alt'] }}"
                 @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
            <div class="slide-contenido">
                <span class="slide-antetitulo">{{ $d['antetitulo'] }}</span>
                <h2 class="slide-titulo">{{ $d['titulo'] }}</h2>
                <p class="slide-texto">{{ $d['texto'] }}</p>
                <div class="slide-acciones">
                    <a href="{{ $d['enlace'] }}" class="btn-hero btn-hero-principal">
                        {{ $d['boton'] }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                    @if($i === 0)
                    <a href="{{ route('acerca-de') }}" class="btn-hero btn-hero-secundario">{{ __('Conócenos') }}</a>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Controles (los muestra el JavaScript) --}}
    <div class="slider-controles">
        <ul class="slider-puntos">
            @foreach($diapositivas as $i => $d)
            <li>
                <button type="button" class="slider-punto" data-ir="{{ $i }}" @if($i === 0) aria-current="true" @endif
                        aria-label="{{ __('Ir a la diapositiva :numero: :titulo', ['numero' => $i + 1, 'titulo' => $d['titulo']]) }}"></button>
            </li>
            @endforeach
        </ul>
        {{-- Sin flechas: se cambia con las rayas, deslizando en el móvil o con ← → del teclado --}}
        <button type="button" class="slider-pausa" data-pausa aria-pressed="false"
                data-texto-pausar="{{ __('Pausar el carrusel') }}" data-texto-reanudar="{{ __('Reanudar el carrusel') }}"
                aria-label="{{ __('Pausar el carrusel') }}"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>
    </div>
</section>

{{-- ═══════════════ 2. ACCESOS RÁPIDOS ═══════════════ --}}
<nav class="accesos" aria-label="{{ __('Accesos rápidos') }}">
    <div class="container">
        <div class="accesos-grid">
            <a href="{{ route('servicios') }}" class="acceso">
                <i class="bi bi-calendar-check" aria-hidden="true"></i>
                <span><strong>{{ __('Reservar servicio') }}</strong><small>{{ __('Elige día y hora al momento') }}</small></span>
            </a>
            @auth
            <a href="{{ route('citas') }}" class="acceso">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span><strong>{{ __('Mis citas') }}</strong><small>{{ __('Consulta, cambia o paga tus citas') }}</small></span>
            </a>
            @else
            <a href="{{ route('login') }}" class="acceso">
                <i class="bi bi-person-circle" aria-hidden="true"></i>
                <span><strong>{{ __('Ver mis citas') }}</strong><small>{{ __('Inicia sesión con tu cuenta') }}</small></span>
            </a>
            @endauth
            <a href="{{ route('niveles') }}" class="acceso">
                <i class="bi bi-award" aria-hidden="true"></i>
                <span><strong>{{ __('Niveles de fidelidad') }}</strong><small>{{ __('Hasta un 20 % de descuento') }}</small></span>
            </a>
        </div>
    </div>
</nav>

{{-- ═══════════════ 3. TIPOS DE MASAJES ═══════════════ --}}
{{-- Con la marca de agua del logotipo pegada a la izquierda (.con-marca-agua, en el layout) --}}
<section class="seccion con-marca-agua" aria-labelledby="titulo-masajes">
    <div class="container">
        <header class="seccion-cabecera aparece">
            <span class="seccion-antetitulo">{{ __('Especialistas en terapia deportiva y masaje Thai Fusión') }}</span>
            <h2 class="seccion-titulo" id="titulo-masajes">{!! __('Tipos de <em>masajes</em>') !!}</h2>
            <p class="seccion-intro">{{ __('Elige el tipo de masaje que más se ajuste a tus necesidades. Estos son los servicios que ofrecemos:') }}</p>
        </header>

        <div class="masajes-grid">
            @foreach($masajes as $masaje)
            <article class="masaje aparece">
                <div class="masaje-foto">
                    @if($masaje->imagen_url)
                        <img src="{{ $masaje->imagen_url }}" alt="" loading="lazy" decoding="async">
                    @endif
                </div>
                <div class="masaje-cuerpo">
                    <h3>{{ $masaje->t('titulo') }}</h3>
                    <p>{{ Str::limit($masaje->t('descripcion'), 140) }}</p>
                    <div class="masaje-pie">
                        <span class="masaje-precio">{{ $masaje->t('precio') }}<small>· {{ $masaje->t('duracion') }}</small></span>
                        <a href="{{ route('reservar', $masaje) }}" class="enlace-flecha">
                            {{ __('Reservar') }}<span class="sr-only"> {{ $masaje->t('titulo') }}</span> <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>

        <div class="seccion-mas">
            <a href="{{ route('servicios', ['tipo' => 'masajes']) }}" class="btn-outline-yf">{{ __('Ver todos los masajes y precios') }}</a>
        </div>
    </div>
</section>

{{-- ═══════════════ 4. AMA TU CUERPO ═══════════════ --}}
<section class="cita-cuerpo" aria-label="{{ __('Beneficios del masaje') }}">
    <blockquote class="aparece">
        <p>{!! __('Ama tu cuerpo, porque es el <em>lugar</em> que vas a vivir toda tu vida.') !!}</p>
        <p class="cita-texto">{{ __('Los beneficios de un buen masaje son muchos. No se trata solo de relajación, de liberar el estrés y de apaciguar el dolor: el masaje también estimula el sistema inmunológico y hace que nuestro organismo sea más sano y fuerte.') }}</p>
        <a href="{{ route('servicios') }}" class="btn-primary-yf">{{ __('Reserva tu cita') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </blockquote>
</section>

{{-- ═══════════════ 5. BIENVENIDOS A YOGUIFIT ═══════════════ --}}
<section class="seccion" aria-labelledby="titulo-bienvenida">
    <div class="container bienvenida">
        <div class="bienvenida-foto aparece">
            <img src="{{ asset('img/aceite_manos.webp') }}" alt="{{ __('Manos de la terapeuta vertiendo aceite de masaje sobre la palma') }}" loading="lazy" decoding="async">
        </div>
        <div class="aparece">
            <header class="seccion-cabecera">
                <span class="seccion-antetitulo">{{ __('Bienvenidos a YoguiFit') }}</span>
                <h2 class="seccion-titulo" id="titulo-bienvenida">{!! __('Siente la <em>magia</em>') !!}</h2>
                <p class="seccion-intro">{{ __('Un espacio tranquilo en Almayate (Vélez-Málaga) donde unimos la terapia deportiva y el masaje tailandés para cuidar de tu cuerpo y de tu mente.') }}</p>
            </header>
            <div class="datos-centro">
                <div class="dato-centro">
                    <i class="bi bi-calendar-heart" aria-hidden="true"></i>
                    <h3>{{ __('Horario flexible') }}</h3>
                    <p>{{ __('Reserva online el día y la hora que mejor te vengan.') }}</p>
                </div>
                <div class="dato-centro">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <h3>{{ __('Indicaciones') }}</h3>
                    <p>{{ __('Aconsejamos reservar con varios días de antelación para tener más horas disponibles.') }}</p>
                </div>
            </div>
            <a href="{{ route('acerca-de') }}" class="enlace-flecha">{{ __('Conoce nuestra historia') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</section>

{{-- ═══════════════ 5b. NIVELES DE FIDELIDAD ═══════════════
     Descuento permanente por sesiones reservadas (User::NIVELES). Si hay sesión, se marca su nivel. --}}
<section class="seccion fidelidad" aria-labelledby="titulo-fidelidad">
    <div class="container">
        <header class="seccion-cabecera aparece">
            <span class="seccion-antetitulo">{{ __('Niveles de fidelidad') }}</span>
            <h2 class="seccion-titulo" id="titulo-fidelidad">{!! __('Cuanto más vienes, <em>menos pagas</em>') !!}</h2>
            <p class="seccion-intro">{{ __('Cada sesión que reservas suma. Al superar 10, 20 o 30 sesiones subes de nivel y consigues un descuento en todas tus reservas siguientes, sin hacer nada más.') }}</p>
        </header>

        @auth
        <div class="fidelidad-cliente aparece">
            <p>{{ __('Has reservado :numero sesiones.', ['numero' => $sesiones]) }}</p>
            @if($siguiente)
                @include('partials.letrero-nivel', ['siguiente' => $siguiente])
            @endif
        </div>
        @endauth

        <div class="aparece">
            @include('partials.escala-niveles', ['nivelActual' => $nivel['clave'] ?? null])
        </div>

        <div class="fidelidad-acciones aparece">
            <a href="{{ route('niveles') }}" class="btn-outline-yf">{{ __('Cómo funcionan los niveles') }}</a>
            <a href="{{ route('servicios') }}" class="btn-primary-yf">{{ __('Reserva tu cita') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</section>

{{-- ═══════════════ 6. CURSOS: CÓMO SE CONTRATAN ═══════════════
     Nota aclaratoria: un curso no se reserva al momento. El cliente envía una solicitud,
     el curso solo se imparte si se llega al grupo mínimo de alumnos y la administradora
     admite a cada alumno. Solo entonces se paga (botón «Pagar» en Mis citas).
     El mismo aviso aparece en la página de reserva de un curso (reservar/_aviso-cursos). --}}
<section class="seccion cursos" id="cursos" aria-labelledby="titulo-cursos">
    <div class="container cursos-grid">
        <div class="aparece">
            <header class="seccion-cabecera">
                <span class="seccion-antetitulo">{{ __('Formaciones') }}</span>
                <h2 class="seccion-titulo" id="titulo-cursos">{!! __('¿Cómo se <em>contratan</em> los cursos?') !!}</h2>
                <p class="seccion-intro">{{ __('Cursos y talleres para quienes desean aprender y crecer en el sector. Se imparten en grupo, por eso funcionan de una forma distinta a los masajes y las clases de yoga.') }}</p>
            </header>

            @include('reservar._aviso-cursos')

            <ol class="pasos">
                <li><div><strong>{{ __('Envías tu solicitud') }}</strong><span>{{ __('Eliges el curso y nos dejas tus datos. Todavía no pagas nada.') }}</span></div></li>
                <li><div><strong>{{ __('Completamos el grupo') }}</strong><span>{{ __('El curso se confirma cuando se apunta el número mínimo de alumnos.') }}</span></div></li>
                <li><div><strong>{{ __('Te admitimos y pagas') }}</strong><span>{{ __('La administradora acepta tu plaza, te avisamos y pagas desde «Mis citas».') }}</span></div></li>
            </ol>

            <a href="{{ route('servicios', ['tipo' => 'cursos']) }}" class="btn-hero btn-hero-principal">
                {{ $hayCursos ? __('Ver cursos disponibles') : __('Ver formaciones') }} <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="cursos-foto aparece">
            {{-- Foto de la sección de Formaciones (en forma de canto rodado: ver .cursos-foto) --}}
            <img src="{{ asset('img/masaje_linfatico.webp') }}" alt="{{ __('Masajista haciendo un masaje linfático en piernas a paciente') }}" loading="lazy" decoding="async">
        </div>
    </div>
</section>

{{-- ═══════════════ 7. OPINIONES DE CLIENTES ═══════════════
     Opiniones publicadas en la web real del centro; se dejan en su idioma original (atributo lang).
     Los títulos con <em> llevan el énfasis dentro de la propia traducción (son textos nuestros de lang/*.json, no del usuario). --}}
@php
    $opiniones = [
        ['nombre' => 'Susana C.', 'lang' => 'es', 'texto' => 'Masaje de 10, he repetido y lo he recomendado varias veces. Gran profesional, muy amable y precios muy buenos. Muy recomendable.'],
        ['nombre' => 'José Luis A.', 'lang' => 'es', 'texto' => '¡Masaje thai 5 estrellas! Profesional, atenta… exactamente lo que necesitaba. Los dolores corporales que tenía han desaparecido. ¡Repetiré seguro! ¡Gracias!'],
        ['nombre' => 'Nadia L.', 'lang' => 'en', 'texto' => 'Without any doubt this is the best place for body and soul, with the most beautiful woman who takes care of you.'],
    ];
@endphp
<section class="seccion" aria-labelledby="titulo-opiniones" style="background:#fff">
    <div class="container">
        <header class="seccion-cabecera aparece">
            <span class="seccion-antetitulo">{{ __('Bienestar') }}</span>
            <h2 class="seccion-titulo" id="titulo-opiniones">{!! __('Opiniones de nuestros <em>clientes</em>') !!}</h2>
        </header>
        <div class="opiniones-grid">
            @foreach($opiniones as $o)
            <figure class="opinion aparece">
                <div class="estrellas" role="img" aria-label="{{ __('5 de 5 estrellas') }}">
                    @for($e = 0; $e < 5; $e++)<i class="bi bi-star-fill" aria-hidden="true"></i>@endfor
                </div>
                <blockquote lang="{{ $o['lang'] }}"><p>{{ $o['texto'] }}</p></blockquote>
                <figcaption><span class="opinion-inicial" aria-hidden="true">{{ Str::substr($o['nombre'], 0, 1) }}</span>{{ $o['nombre'] }}</figcaption>
            </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ 8. HAZ UN REGALO · ¿ALGUNA DUDA? ═══════════════ --}}
@php
    $telefono = \App\Models\Ajuste::valor('centro_telefono');
    $whatsapp = preg_replace('/\D/', '', $telefono);
@endphp
<section class="seccion" aria-label="{{ __('Regalos y contacto') }}">
    <div class="container cierre-grid">
        <div class="cierre-tarjeta cierre-regalo aparece">
            <span class="seccion-antetitulo">{{ __('Tarjetas regalo disponibles') }}</span>
            <h2>{!! __('Haz un <em>regalo</em>') !!}</h2>
            <p>{{ __('Sorprende a quien quieras con una experiencia que no podrá olvidar. Un verdadero placer para el cuerpo y los sentidos. Regala bienestar, regala YoguiFit.') }}</p>
            <a href="{{ route('contacto') }}" class="btn-oscuro"><i class="bi bi-gift" aria-hidden="true"></i> {{ __('Regala bienestar') }}</a>
        </div>
        <div class="cierre-tarjeta cierre-dudas aparece">
            <span class="seccion-antetitulo">{{ __('Contacto') }}</span>
            <h2>{!! __('¿Alguna <em>duda</em>?') !!}</h2>
            <p>{{ __('Escríbenos por WhatsApp o desde el formulario de contacto y te respondemos lo antes posible.') }}</p>
            <div class="cierre-acciones">
                <a href="https://wa.me/{{ $whatsapp }}" class="btn-claro" target="_blank" rel="noopener">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i> WhatsApp<span class="sr-only"> ({{ __('se abre en una pestaña nueva') }})</span>
                </a>
                {{-- El email no se publica: para escribir está el formulario de la página de contacto --}}
                <a href="{{ route('contacto') }}" class="btn-borde-claro"><i class="bi bi-chat-text" aria-hidden="true"></i> {{ __('Envíanos un mensaje') }}</a>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
    {{-- Slider del hero: resources/js/hero-slider.js (compilado por Vite, sin librerías) --}}
    @vite('resources/js/hero-slider.js')
    <script>
        // Aparición suave de las secciones al entrar en pantalla (IntersectionObserver, nativo del navegador)
        (function () {
            if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            document.documentElement.classList.add('js');
            const observador = new IntersectionObserver(entradas => entradas.forEach(e => {
                if (e.isIntersecting) { e.target.classList.add('visible'); observador.unobserve(e.target); }
            }), { rootMargin: '0px 0px -10% 0px' });
            document.querySelectorAll('.aparece').forEach(el => observador.observe(el));
        })();
    </script>
@endpush
