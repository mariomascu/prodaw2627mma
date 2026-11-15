{{--
    Escala de los niveles de fidelidad (Bronze → Silver → Gold) como una línea de progreso.
    Se usa en la portada (sección «Cuanto más vienes, menos pagas») y en la página /niveles.

    Recibe (opcional) $nivelActual: la clave del nivel del cliente ('bronze', 'silver', 'gold') o null.
    Los niveles, las sesiones necesarias y los descuentos salen de User::NIVELES (un solo sitio para cambiarlos).
--}}
@php $nivelActual = $nivelActual ?? null; @endphp
<ol class="escala-niveles">
    @foreach(array_reverse(\App\Models\User::NIVELES, true) as $clave => [$nombre, $minimo, $descuento])
        <li class="escala-paso escala-{{ $clave }} {{ $nivelActual === $clave ? 'es-actual' : '' }}" @if($nivelActual === $clave) aria-current="step" @endif>
            <span class="escala-marca" aria-hidden="true"></span>
            <span class="escala-nombre">{{ $nombre }}</span>
            <span class="escala-descuento">−{{ $descuento }}<small> %</small></span>
            <span class="escala-requisito">{{ __('A partir de :numero sesiones reservadas', ['numero' => $minimo + 1]) }}</span>
            @if($nivelActual === $clave)
                <span class="escala-tu-nivel">{{ __('Tu nivel') }}</span>
            @endif
        </li>
    @endforeach
</ol>

@once
@push('styles')
<style>
    .escala-niveles {
        --fondo-escala: #f5f8f8; /* color del fondo de la sección: «corta» la línea alrededor de cada punto */
        list-style: none; position: relative;
        display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    /* Línea fina que une los tres niveles, del bronce al oro */
    .escala-niveles::before {
        content: ''; position: absolute; top: 9px; left: calc(100% / 6); right: calc(100% / 6); height: 2px;
        background: linear-gradient(90deg, #c08452, #a9b3ba 50%, #d4ad3c);
        opacity: .7;
    }
    .escala-paso { --metal: #c08452; --metal-texto: #8a5530; position: relative; text-align: center; padding: 0 1rem; }
    .escala-silver { --metal: #a9b3ba; --metal-texto: #56626a; }
    .escala-gold   { --metal: #d4ad3c; --metal-texto: #7a5c00; }

    .escala-marca {
        display: block; width: 20px; height: 20px; margin: 0 auto 1.6rem; border-radius: 50%;
        background: var(--metal); position: relative;
        box-shadow: 0 0 0 6px var(--fondo-escala);
    }
    .es-actual .escala-marca { box-shadow: 0 0 0 5px var(--fondo-escala), 0 0 0 7px var(--metal); }

    .escala-nombre {
        display: block; font-size: .78rem; font-weight: 500; letter-spacing: .24em; text-transform: uppercase;
        color: var(--metal-texto);
    }
    .escala-descuento {
        display: block; margin: .7rem 0 .6rem; line-height: 1;
        font-size: clamp(2.8rem, 5.5vw, 4rem); font-weight: 300; letter-spacing: -.02em; color: var(--primary-dark);
    }
    .escala-descuento small { font-size: .45em; letter-spacing: 0; color: #4d5f60; }
    .escala-requisito { display: block; color: #4d5f60; font-size: .92rem; line-height: 1.5; }
    .escala-tu-nivel {
        display: inline-block; margin-top: .9rem; padding-bottom: .15rem;
        font-size: .72rem; font-weight: 500; letter-spacing: .16em; text-transform: uppercase;
        color: var(--primary); border-bottom: 1px solid currentColor;
    }

    /* Móvil: la escala se pone en vertical, con la línea a la izquierda */
    @media (max-width: 640px) {
        .escala-niveles { grid-template-columns: minmax(0, 1fr); gap: 2.25rem; }
        .escala-niveles::before { top: 10px; bottom: 10px; left: 9px; right: auto; width: 2px; height: auto;
            background: linear-gradient(180deg, #c08452, #a9b3ba 50%, #d4ad3c); }
        .escala-paso { text-align: left; padding: 0 0 0 2.75rem; }
        .escala-marca { position: absolute; left: 0; top: 0; margin: 0; }
        .escala-descuento { margin: .5rem 0 .4rem; }
    }
</style>
@endpush
@endonce
