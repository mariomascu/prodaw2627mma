@extends('layouts.yoguifit')
@section('title', __('Niveles de fidelidad') . ' — YoguiFit')

@push('styles')
<style>
    .niveles-pagina { max-width: 1000px; margin: 0 auto; padding: 4rem 1.5rem 5rem; }
    .niveles-estado { text-align: center; margin-bottom: 3.5rem; color: #3f5354; }
    .niveles-estado p + * { margin-top: .9rem; }
    .niveles-pagina .escala-niveles { margin-bottom: 4.5rem; }

    /* ¿Cómo funciona? — pasos numerados, sin caja */
    .como-funciona { display: grid; grid-template-columns: minmax(0, 4fr) minmax(0, 7fr); gap: 3rem; align-items: start;
        border-top: 1px solid var(--selected-bg); padding-top: 3rem; }
    .como-funciona h2 { font-size: clamp(1.7rem, 3vw, 2.3rem); font-weight: 300; color: var(--primary-dark); line-height: 1.15; }
    .como-funciona ol { list-style: none; counter-reset: paso; display: grid; gap: 1.1rem; }
    .como-funciona li { counter-increment: paso; display: grid; grid-template-columns: 2.2rem 1fr; gap: .9rem; color: #3f5354; line-height: 1.7; }
    .como-funciona li::before { content: counter(paso, decimal-leading-zero); font-size: .85rem; font-weight: 500; color: var(--primary); padding-top: .15rem; letter-spacing: .05em; }
    .como-funciona .btn-salmon { margin-top: 1.75rem; }
    @media (max-width: 760px) {
        .niveles-pagina { padding: 2.5rem 1.25rem 3.5rem; }
        .como-funciona { grid-template-columns: minmax(0, 1fr); gap: 1.5rem; }
    }
</style>
@endpush

@section('content')
{{-- Banner con foto (estilo .page-banner.con-foto del layout) --}}
<div class="page-banner con-foto" style="--foto: url('{{ asset('img/sales_toallas.webp') }}')">
    <h1>{{ __('Niveles de fidelidad') }}</h1>
    <p>{{ __('Cuantas más sesiones reservas, más ahorras') }}</p>
</div>

<div class="niveles-pagina">

    @auth
        <div class="niveles-estado">
            <p>{{ __('Has reservado :numero sesiones.', ['numero' => $sesiones]) }}</p>
            @if($siguiente)
                @include('partials.letrero-nivel', ['siguiente' => $siguiente, 'enlazar' => false])
            @endif
        </div>
    @endauth

    {{-- Escala Bronze → Silver → Gold (resources/views/partials/escala-niveles.blade.php) --}}
    @include('partials.escala-niveles', ['nivelActual' => $nivel['clave'] ?? null])

    <section class="como-funciona" aria-labelledby="titulo-como-funciona">
        <h2 id="titulo-como-funciona">{{ __('¿Cómo funciona?') }}</h2>
        <div>
            <ol>
                <li>{{ __('Cada sesión que reservas cuenta para tu nivel. Las citas canceladas no cuentan.') }}</li>
                <li>{{ __('Al superar 10, 20 o 30 sesiones subes de nivel automáticamente.') }}</li>
                <li>{{ __('El descuento de tu nivel se aplica solo en tus siguientes reservas y lo verás en el precio antes de confirmar.') }}</li>
                <li>{{ __('Puedes consultar tu nivel en cualquier momento en «Mis citas».') }}</li>
            </ol>
            <a href="{{ route('servicios') }}" class="btn-salmon"><i class="bi bi-calendar-check" aria-hidden="true"></i> {{ __('Reservar servicio') }}</a>
        </div>
    </section>
</div>
@endsection
