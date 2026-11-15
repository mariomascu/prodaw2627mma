{{--
    CONTACTO (rutas «contacto» y «contacto.enviar», ContactoController)

    - Banner con foto (bano_pies.webp).
    - Izquierda: canales de contacto (datos de Panel › Configuración › Datos del centro) y una foto.
    - Derecha: formulario. Al enviarlo, ContactoController::enviar() valida los datos y Correos::contacto()
      manda el mensaje por email al centro. El mensaje no se guarda en la base de datos.
--}}
@extends('layouts.yoguifit')
@section('title', __('Contacto') . ' — YoguiFit')

@push('styles')
<style>
    .contacto { max-width: 1160px; margin: 0 auto; padding: 4.5rem 1.5rem 5rem;
        display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 5rem; align-items: start; }

    /* ── Columna izquierda ── */
    .contacto-antetitulo { display: inline-flex; align-items: center; gap: .7rem; font-size: .78rem; font-weight: 500;
        letter-spacing: .22em; text-transform: uppercase; color: var(--primary); }
    .contacto-antetitulo::before { content: ''; width: 2.2rem; height: 1px; background: currentColor; }
    .contacto h2 { font-size: clamp(2rem, 3.6vw, 2.8rem); font-weight: 300; line-height: 1.12; color: var(--primary-dark); margin: 1rem 0 1rem; }
    .contacto h2 em { font-family: 'Montez', cursive; font-style: normal; color: var(--primary); font-size: 1.2em; }
    .contacto-intro { color: #3f5354; line-height: 1.75; }

    .canales { list-style: none; margin: 2rem 0 2.5rem; display: grid; gap: 1.1rem; }
    /* Separador decorativo encima de los canales (img/component_turquoise_dark.webp, 280 × 21 px) */
    .canales::before {
        content: ''; display: block; width: 280px; max-width: 100%; height: 21px; margin-bottom: .6rem;
        background: url('{{ asset('img/component_turquoise_dark.webp') }}') left center / contain no-repeat;
    }
    .canales li { display: grid; grid-template-columns: 2.6rem 1fr; gap: .9rem; align-items: center; }
    .canales i { width: 2.6rem; height: 2.6rem; border-radius: 50%; display: grid; place-items: center;
        background: var(--selected-bg); color: var(--primary); font-size: 1.05rem; }
    .canales small { display: block; font-size: .74rem; letter-spacing: .14em; text-transform: uppercase; color: #586b6c; }
    .canales a, .canales span { color: var(--primary-dark); text-decoration: none; font-weight: 500; word-break: break-word; }
    .canales a:hover { color: var(--primary); }

    .contacto-foto { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 18px; display: block;
        box-shadow: 0 24px 50px -24px rgba(18,52,55,.4); }

    /* ── Formulario (sin caja: campos con línea inferior) ── */
    .formulario h2 { font-size: 1.5rem; margin-top: 0; }
    .formulario .campos { display: grid; grid-template-columns: 1fr 1fr; gap: 1.6rem 1.5rem; margin-top: 1.5rem; }
    .campo { display: flex; flex-direction: column; gap: .45rem; }
    .campo.ancho { grid-column: 1 / -1; }
    .campo label { font-size: .78rem; font-weight: 500; letter-spacing: .12em; text-transform: uppercase; color: var(--primary-dark); }
    .campo label span { text-transform: none; letter-spacing: 0; color: #586b6c; font-weight: 400; }
    .campo input, .campo textarea {
        font: inherit; color: var(--primary-dark); background: transparent;
        border: 0; border-bottom: 1px solid #b9cccb; border-radius: 0; padding: .55rem 0;
        transition: border-color .2s;
    }
    .campo textarea { resize: vertical; min-height: 9rem; line-height: 1.6; }
    .campo input:focus, .campo textarea:focus { outline: none; border-bottom-color: var(--primary); box-shadow: 0 1px 0 var(--primary); }
    .campo [aria-invalid="true"] { border-bottom-color: #c0392b; }
    .campo-error { color: #a12a1c; font-size: .82rem; }

    .casilla { grid-column: 1 / -1; display: flex; gap: .7rem; align-items: flex-start; font-size: .88rem; color: #3f5354; line-height: 1.5; }
    .casilla input { width: 1.1rem; height: 1.1rem; margin-top: .15rem; accent-color: var(--primary); flex-shrink: 0; }
    .casilla a { color: var(--primary); }
    .formulario-pie { grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
    .formulario-pie p { font-size: .8rem; color: #586b6c; max-width: 26rem; }

    /* Campo trampa antispam: fuera de la vista y del tabulador (una persona nunca lo rellena) */
    .campo-trampa { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }

    @media (max-width: 900px) {
        .contacto { grid-template-columns: minmax(0, 1fr); gap: 3rem; padding: 3rem 1.25rem 3.5rem; }
    }
    @media (max-width: 560px) {
        .formulario .campos { grid-template-columns: minmax(0, 1fr); }
    }
</style>
@endpush

@section('content')
@php
    // Datos del centro (se cambian en Panel › Configuración › Datos del centro)
    $telefono  = \App\Models\Ajuste::valor('centro_telefono');
    $email     = \App\Models\Ajuste::valor('centro_email');
    $instagram = \App\Models\Ajuste::valor('centro_instagram');
    $direccion = \App\Models\Ajuste::valor('centro_direccion');
@endphp

<div class="page-banner con-foto" style="--foto: url('{{ asset('img/bano_pies.webp') }}')">
    <h1>{{ __('Contacto') }}</h1>
    <p>{{ __('Estamos aquí para atenderte') }}</p>
</div>

<div class="contacto">
    {{-- ── Izquierda: canales y foto ── --}}
    <div>
        <span class="contacto-antetitulo">{{ __('Hablemos') }}</span>
        <h2>{!! __('Escríbenos y <em>te respondemos</em>') !!}</h2>
        <p class="contacto-intro">{{ __('Hacemos las reservas por WhatsApp y por correo electrónico. También puedes reservar directamente desde la web.') }}</p>

        <ul class="canales">
            <li>
                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                <div><small>{{ __('Teléfono / WhatsApp') }}</small><a href="tel:{{ preg_replace('/[^0-9+]/', '', $telefono) }}">{{ $telefono }}</a></div>
            </li>
            <li>
                <i class="bi bi-envelope" aria-hidden="true"></i>
                <div><small>{{ __('Correo electrónico') }}</small><a href="mailto:{{ $email }}">{{ $email }}</a></div>
            </li>
            @if($instagram)
            <li>
                <i class="bi bi-instagram" aria-hidden="true"></i>
                <div><small>Instagram</small><a href="https://www.instagram.com/{{ ltrim($instagram, '@') }}" target="_blank" rel="noopener">{{ '@' . ltrim($instagram, '@') }}<span class="sr-only"> ({{ __('se abre en una pestaña nueva') }})</span></a></div>
            </li>
            @endif
            <li>
                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                <div><small>{{ __('Dirección') }}</small><a href="{{ route('donde-estamos') }}">{{ $direccion }}</a></div>
            </li>
        </ul>
    </div>

    {{-- ── Derecha: formulario ── --}}
    <form method="POST" action="{{ route('contacto.enviar') }}" class="formulario" novalidate>
        @csrf
        <h2>{{ __('Envíanos un mensaje') }}</h2>

        <div class="campos">
            <div class="campo">
                <label for="nombre">{{ __('Nombre') }}</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre', auth()->user()?->name) }}" required maxlength="100" autocomplete="name"
                       @error('nombre') aria-invalid="true" aria-describedby="error-nombre" @enderror>
                @error('nombre') <span class="campo-error" id="error-nombre">{{ $message }}</span> @enderror
            </div>

            <div class="campo">
                <label for="email">{{ __('Correo electrónico') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required maxlength="150" autocomplete="email"
                       @error('email') aria-invalid="true" aria-describedby="error-email" @enderror>
                @error('email') <span class="campo-error" id="error-email">{{ $message }}</span> @enderror
            </div>

            <div class="campo ancho">
                <label for="telefono">{{ __('Teléfono') }} <span>({{ __('opcional') }})</span></label>
                <input type="tel" id="telefono" name="telefono" value="{{ old('telefono', auth()->user()?->telefono) }}" maxlength="20" autocomplete="tel"
                       @error('telefono') aria-invalid="true" aria-describedby="error-telefono" @enderror>
                @error('telefono') <span class="campo-error" id="error-telefono">{{ $message }}</span> @enderror
            </div>

            <div class="campo ancho">
                <label for="mensaje">{{ __('Mensaje') }}</label>
                <textarea id="mensaje" name="mensaje" required minlength="10" maxlength="2000"
                          @error('mensaje') aria-invalid="true" aria-describedby="error-mensaje" @enderror>{{ old('mensaje') }}</textarea>
                @error('mensaje') <span class="campo-error" id="error-mensaje">{{ $message }}</span> @enderror
            </div>

            {{-- Campo trampa antispam (ContactoController): oculto para las personas --}}
            <div class="campo-trampa" aria-hidden="true">
                <label for="web">{{ __('No rellenes este campo') }}</label>
                <input type="text" id="web" name="web" tabindex="-1" autocomplete="off">
            </div>

            <label class="casilla" for="privacidad">
                <input type="checkbox" id="privacidad" name="privacidad" value="1" required @checked(old('privacidad'))
                       @error('privacidad') aria-invalid="true" aria-describedby="error-privacidad" @enderror>
                <span>
                    {!! __('He leído y acepto la :enlace.', [
                        'enlace' => '<a href="' . route('politica-privacidad') . '" target="_blank" rel="noopener">' . e(__('política de privacidad')) . '</a>',
                    ]) !!}
                    @error('privacidad') <span class="campo-error" id="error-privacidad" style="display:block">{{ $message }}</span> @enderror
                </span>
            </label>

            <div class="formulario-pie">
                <p>{{ __('Usaremos tus datos solo para responderte. El mensaje no se guarda en la web.') }}</p>
                <button type="submit" class="btn-salmon"><i class="bi bi-send" aria-hidden="true"></i> {{ __('Enviar mensaje') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection
