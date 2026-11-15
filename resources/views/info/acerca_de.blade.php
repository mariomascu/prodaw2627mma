{{--
    ACERCA DE (ruta «acerca-de», HomeController@acercaDe)

    Diseño editorial, sin tarjeta blanca:
      1. Cabecera: título de la página + foto de Vanessa en arco
         con tres «sellos» de su trayectoria, y a su lado el texto «Quién soy» firmado por ella.
      2. Cita a todo el ancho, a mitad de página, sobre fondo verde oscuro.
      3. El estudio, en dos columnas, con el Campus para masajistas destacado y botones de acción.

    Los TEXTOS están en resources/views/info/textos/<idioma>/acerca_de.blade.php, en tres bloques:
    section.acerca-quien, blockquote.acerca-cita y section.acerca-estudio. Esta plantilla los coloca
    con CSS Grid (grid-template-areas), por eso aquí no se repite ningún texto.
--}}
@extends('layouts.yoguifit')
@section('title', __('Acerca de') . ' — YoguiFit')

@push('styles')
<style>
    .acerca-pagina {
        overflow-x: clip; /* la cita ocupa todo el ancho de la ventana sin crear scroll horizontal */
        background:
            radial-gradient(60rem 40rem at 100% 0%, rgba(142,212,204,.28), transparent 60%),
            radial-gradient(40rem 30rem at 0% 30%, rgba(249,163,146,.14), transparent 60%),
            #f5f8f8;
    }

    /* Rejilla de la página: la foto y «Quién soy» arriba, la cita en medio y el estudio abajo */
    .acerca {
        max-width: 1160px; margin: 0 auto; padding: 4rem 1.5rem 5rem;
        display: grid;
        grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
        grid-template-areas:
            "foto    cabecera"
            "foto    quien"
            "cita    cita"
            "estudio estudio"
            "acciones acciones";
        column-gap: 5rem;
    }
    .acerca-cabecera { grid-area: cabecera; }
    .acerca-foto     { grid-area: foto; }
    .acerca-quien    { grid-area: quien; }
    .acerca-cita     { grid-area: cita; }
    .acerca-estudio  { grid-area: estudio; }
    .acerca-acciones { grid-area: acciones; }

    /* ── Cabecera ── */
    .acerca-cabecera h1 {
        display: inline-flex; align-items: center; gap: .7rem;
        font-size: .8rem; font-weight: 500; letter-spacing: .24em; text-transform: uppercase;
        color: var(--primary);
    }
    .acerca-cabecera h1::before { content: ''; width: 2.5rem; height: 1px; background: currentColor; }
    .acerca-cabecera p { color: #4d5f60; margin-top: .5rem; font-size: .95rem; }

    /* ── Foto en arco ── */
    .acerca-foto { position: relative; align-self: start; }
    .acerca-foto-marco { position: relative; isolation: isolate; }
    .acerca-foto-marco img {
        display: block; width: 100%; aspect-ratio: 4 / 5.2; object-fit: cover; object-position: center 18%;
        border-radius: 999px 999px 24px 24px;
        box-shadow: 0 30px 60px -20px rgba(18,52,55,.35);
    }
    /* Arco de línea desplazado detrás de la foto */
    .acerca-foto-marco::before {
        content: ''; position: absolute; inset: -1rem 1.25rem 1.25rem -1rem; z-index: -1;
        border: 1px solid var(--primary); border-radius: 999px 999px 24px 24px; opacity: .45;
    }
    /* Círculo de color detrás */
    .acerca-foto-marco::after {
        content: ''; position: absolute; z-index: -2; width: 55%; aspect-ratio: 1; right: -12%; bottom: 8%;
        border-radius: 50%; background: var(--salmon); opacity: .35; filter: blur(2px);
    }

    /* Sellos de su trayectoria, flotando sobre el borde de la foto */
    .acerca-sellos { list-style: none; position: absolute; inset: 0; pointer-events: none; }
    .acerca-sellos li {
        position: absolute; display: inline-flex; align-items: center; gap: .5rem;
        background: rgba(255,255,255,.92); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
        color: var(--primary-dark); font-size: .82rem; font-weight: 500; white-space: nowrap;
        padding: .55rem .95rem; border-radius: 999px; box-shadow: 0 10px 28px rgba(18,52,55,.16);
        animation: flotar 6s ease-in-out infinite;
    }
    .acerca-sellos i { color: var(--primary); font-size: 1rem; }
    .acerca-sellos li:nth-child(1) { top: 14%; left: -1.75rem; }
    .acerca-sellos li:nth-child(2) { top: 50%; right: -2rem; animation-delay: -2s; }
    .acerca-sellos li:nth-child(3) { bottom: 9%; left: -1rem; animation-delay: -4s; }
    @keyframes flotar { 50% { transform: translateY(-6px); } }

    /* ── Quién soy ── */
    .acerca-quien h2 {
        font-size: clamp(2.6rem, 5.5vw, 4.2rem); font-weight: 300; line-height: 1.02; letter-spacing: -.02em;
        color: var(--primary-dark); margin: 1.25rem 0 1.75rem;
    }
    .acerca-quien p { color: #3f5354; line-height: 1.85; font-size: 1.02rem; }
    .acerca-quien p + p { margin-top: 1.1rem; }
    .acerca-quien .acerca-entradilla {
        font-size: clamp(1.2rem, 2vw, 1.45rem); line-height: 1.6; font-weight: 300; color: var(--primary-dark);
        margin-bottom: 1.75rem;
    }
    .acerca-quien .acerca-entradilla::before {
        content: ''; display: block; width: 3rem; height: 3px; border-radius: 3px; background: var(--salmon); margin-bottom: 1rem;
    }
    .acerca-quien strong { color: var(--primary); font-weight: 600; }
    /* Firma manuscrita al final del texto: centrada y un poco desplazada a la derecha */
    .acerca-quien::after {
        content: 'Vanessa'; display: block; width: fit-content; margin: 1.75rem auto 0; position: relative; left: 25%;
        font-family: 'Montez', cursive; font-size: 3.2rem; line-height: 1; color: var(--primary);
        transform: rotate(-4deg);
    }

    /* ── La cita, a todo el ancho y a mitad de página ── */
    .acerca-cita {
        margin: 6rem calc(50% - 50vw) 5.5rem; /* rompe el contenedor: ocupa todo el ancho de la ventana */
        padding: 6.5rem 1.5rem; position: relative; text-align: center; color: #fff;
        background: var(--primary-dark);
    }
    .acerca-cita::before {
        content: ''; position: absolute; inset: 0; opacity: .08;
        background: url('{{ asset('img/fondo_mandala_blanco.webp') }}') repeat center;
    }
    .acerca-cita p {
        position: relative; max-width: 900px; margin: 0 auto;
        font-size: clamp(1.9rem, 4.4vw, 3.4rem); font-weight: 300; line-height: 1.22; letter-spacing: -.01em;
    }
    /* Comillas gigantes */
    .acerca-cita p::before {
        content: '\201C'; display: block; font-family: Georgia, serif; font-size: 7rem; line-height: .6;
        color: var(--salmon); margin-bottom: 1rem;
    }
    .acerca-cita em { font-family: 'Montez', cursive; font-style: normal; color: var(--secondary); font-size: 1.3em; }

    /* ── El estudio ── */
    .acerca-estudio {
        display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); column-gap: 5rem; align-items: start;
    }
    .acerca-estudio h2 {
        grid-row: 1 / span 2; font-size: clamp(2rem, 3.6vw, 2.8rem); font-weight: 300; line-height: 1.1;
        color: var(--primary-dark); letter-spacing: -.01em;
    }
    .acerca-estudio h2::before {
        content: ''; display: block; width: 3rem; height: 3px; background: var(--salmon); margin-bottom: 1.25rem; border-radius: 3px;
    }
    .acerca-estudio p { grid-column: 2; color: #3f5354; line-height: 1.85; font-size: 1.02rem; }
    .acerca-estudio .acerca-campus {
        margin-top: 1.75rem; padding: 1.5rem 1.6rem 1.5rem 4.4rem; position: relative;
        background: #fff; border-radius: 18px; box-shadow: 0 14px 40px -18px rgba(18,52,55,.3);
    }
    /* Icono de birrete (Bootstrap Icons) */
    .acerca-estudio .acerca-campus::before {
        content: '\F6FD'; font-family: 'bootstrap-icons'; position: absolute; left: 1.4rem; top: 1.45rem;
        width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: 50%;
        background: var(--selected-bg); color: var(--primary); font-size: 1.1rem;
    }
    .acerca-estudio strong { color: var(--primary-dark); }

    .acerca-acciones { display: flex; flex-wrap: wrap; gap: .8rem; justify-content: flex-end; margin-top: 2.5rem; }
    .acerca-acciones a {
        display: inline-flex; align-items: center; gap: .5rem; padding: .9rem 1.7rem; border-radius: 999px;
        text-decoration: none; font-size: .85rem; font-weight: 500; letter-spacing: .08em; text-transform: uppercase;
        transition: background .2s, color .2s, transform .2s;
    }
    .acerca-acciones .principal { background: var(--salmon); color: var(--primary-dark); border: 1px solid transparent; } /* mismo alto que el secundario */
    .acerca-acciones .principal:hover { background: var(--primary-dark); color: #fff; transform: translateY(-2px); }
    .acerca-acciones .secundario { border: 1px solid var(--primary); color: var(--primary); }
    .acerca-acciones .secundario:hover { background: var(--primary); color: #fff; }

    /* Entrada suave al cargar */
    .acerca > * { animation: subir .9s cubic-bezier(.2,.7,.2,1) both; }
    .acerca > .acerca-foto { animation-delay: .1s; }
    .acerca > .acerca-quien { animation-delay: .2s; }
    @keyframes subir { from { opacity: 0; transform: translateY(18px); } }

    /* ── Tablet y móvil: una sola columna ── */
    @media (max-width: 900px) {
        .acerca {
            grid-template-columns: minmax(0, 1fr);
            grid-template-areas: "cabecera" "foto" "quien" "cita" "estudio" "acciones";
            padding: 2.5rem 1.25rem 3.5rem;
        }
        .acerca-cabecera { text-align: center; }
        .acerca-foto { max-width: 340px; width: 100%; margin: 2rem auto 0; }
        .acerca-sellos li:nth-child(1) { left: -.75rem; }
        .acerca-sellos li:nth-child(2) { right: -.75rem; }
        .acerca-quien h2 { margin-top: 2.5rem; }
        .acerca-cita { margin: 4rem calc(50% - 50vw); padding: 4.5rem 1.25rem; }
        .acerca-estudio { grid-template-columns: minmax(0, 1fr); }
        .acerca-estudio h2 { grid-row: auto; margin-bottom: 1.25rem; }
        .acerca-estudio p { grid-column: 1; }
        .acerca-acciones { justify-content: center; }
    }
    @media (max-width: 420px) {
        .acerca-sellos li { font-size: .74rem; padding: .45rem .75rem; }
        .acerca-estudio .acerca-campus { padding: 4rem 1.25rem 1.25rem; }
        .acerca-estudio .acerca-campus::before { top: 1.25rem; left: 1.25rem; }
    }
</style>
@endpush

@section('content')
<div class="acerca-pagina">
    <div class="acerca">
        <header class="acerca-cabecera">
            <h1>{{ __('Acerca de YoguiFit') }}</h1>
            <p>{{ __('Especialista en Terapia Deportiva y Masaje Thai Fusión') }}</p>
        </header>

        {{-- Foto de Vanessa (public/img/home/terapeuta.webp, la misma que en la portada) --}}
        <figure class="acerca-foto">
            <div class="acerca-foto-marco">
                <img src="{{ asset('img/home/terapeuta.webp') }}" alt="{{ __('Vanessa, terapeuta de YoguiFit, sonriendo ante una puerta de arco blanca') }}" decoding="async">
                <ul class="acerca-sellos">
                    <li><i class="bi bi-heart-pulse" aria-hidden="true"></i> {{ __('Enfermera titulada') }}</li>
                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ __('Formada en Wat Pho') }}</li>
                    <li><i class="bi bi-stars" aria-hidden="true"></i> {{ __('Creadora del método Thai Fusión') }}</li>
                </ul>
            </div>
        </figure>

        {{-- Texto en el idioma de la página: «Quién soy», la cita y el estudio --}}
        @includeFirst(['info.textos.' . app()->getLocale() . '.acerca_de', 'info.textos.es.acerca_de'])

        <div class="acerca-acciones">
            <a href="{{ route('servicios', ['tipo' => 'cursos']) }}" class="secundario">{{ __('Ver formaciones') }}</a>
            <a href="{{ route('servicios') }}" class="principal">{{ __('Reserva tu cita') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
    </div>
</div>
@endsection
