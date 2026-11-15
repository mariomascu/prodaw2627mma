{{--
    DÓNDE ESTAMOS (ruta «donde-estamos», HomeController@dondeEstamos)
    Mapa de Google Maps (iframe) y, al lado, la dirección (Panel › Configuración › Datos del centro). Sin tarjeta.
--}}
@extends('layouts.yoguifit')
@section('title', __('Dónde estamos') . ' — YoguiFit')

@push('styles')
<style>
    .ubicacion { max-width: 1160px; margin: 0 auto; padding: 4.5rem 1.5rem 5rem;
        display: grid; grid-template-columns: minmax(0, 7fr) minmax(0, 4fr); gap: 4rem; align-items: center; }
    .ubicacion-mapa { border-radius: 18px; overflow: hidden; box-shadow: 0 24px 50px -24px rgba(18,52,55,.4); }
    .ubicacion-mapa iframe { display: block; width: 100%; height: 440px; border: 0; }
    .ubicacion-antetitulo { display: inline-flex; align-items: center; gap: .7rem; font-size: .78rem; font-weight: 500;
        letter-spacing: .22em; text-transform: uppercase; color: var(--primary); }
    .ubicacion-antetitulo::before { content: ''; width: 2.2rem; height: 1px; background: currentColor; }
    .ubicacion h2 { font-size: clamp(1.8rem, 3vw, 2.4rem); font-weight: 300; line-height: 1.15; color: var(--primary-dark); margin: 1rem 0 1.25rem; }
    .ubicacion address { font-style: normal; color: #3f5354; line-height: 1.8; font-size: 1.05rem; }
    .ubicacion-enlace { display: inline-flex; align-items: center; gap: .45rem; margin-top: 1.25rem; color: var(--primary); font-weight: 500; text-decoration: none; }
    .ubicacion-enlace:hover { color: var(--primary-dark); }
    .ubicacion-nota { margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--selected-bg); color: #4d5f60; font-size: .92rem; line-height: 1.7; }
    @media (max-width: 900px) {
        .ubicacion { grid-template-columns: minmax(0, 1fr); gap: 2.5rem; padding: 3rem 1.25rem 3.5rem; }
        .ubicacion-mapa iframe { height: 320px; }
    }
</style>
@endpush

@section('content')
@php $direccion = \App\Models\Ajuste::valor('centro_direccion'); @endphp
<div class="page-banner">
    <h1>{{ __('Dónde estamos') }}</h1>
    <p>{{ __('Masajes en la Axarquía') }}</p>
</div>

<div class="ubicacion">
    <div class="ubicacion-mapa">
        <iframe
            src="https://www.google.com/maps?q={{ urlencode('YoguiFit, ' . $direccion) }}&z=16&output=embed&hl={{ substr(app()->getLocale(), 0, 2) }}"
            title="{{ __('Mapa de YoguiFit') }}" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade">
        </iframe>
    </div>

    <div>
        <span class="ubicacion-antetitulo">{{ __('Dirección') }}</span>
        <h2>YoguiFit Studio</h2>
        <address>{{ $direccion }}</address>
        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode('YoguiFit, ' . $direccion) }}" target="_blank" rel="noopener" class="ubicacion-enlace">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> {{ __('Abrir en Google Maps') }}<span class="sr-only"> ({{ __('se abre en una pestaña nueva') }})</span>
        </a>
        <p class="ubicacion-nota">{{ __('Aconsejamos hacer la reserva con varios días de antelación para poder ofrecer una disponibilidad horaria mayor.') }}</p>
    </div>
</div>
@endsection
