{{--
    Insignia del nivel de fidelidad. Recibe $nivel = ['clave' => 'gold', 'nombre' => 'Gold', 'descuento' => 20] (o null).
    Si existe public/img/insignias/<clave>.(svg|png|webp) se usa esa imagen; si no, una medalla con el color del nivel.
--}}
@if($nivel)
    @php
        $imagen = collect(['svg', 'png', 'webp'])
            ->map(fn ($ext) => "img/insignias/{$nivel['clave']}.$ext")
            ->first(fn ($ruta) => is_file(public_path($ruta)));
    @endphp
    <span class="insignia insignia-{{ $nivel['clave'] }} {{ $tamano ?? '' }}" title="{{ $nivel['nombre'] }} · −{{ $nivel['descuento'] }} %">
        @if($imagen)
            <img src="{{ asset($imagen) }}" alt="">
        @else
            <i class="bi bi-award-fill"></i>
        @endif
        {{ $nivel['nombre'] }}
    </span>
@endif

@once
@push('styles')
<style>
    /* Etiqueta plana: fondo muy suave, borde fino y texto en el tono del metal (contraste AA) */
    .insignia {
        display: inline-flex; align-items: center; gap: .35rem; white-space: nowrap;
        padding: .2rem .7rem .2rem .5rem; border-radius: 999px; font-size: .78rem; font-weight: 500;
        border: 1px solid; letter-spacing: .02em;
    }
    .insignia img { width: 1.2em; height: 1.2em; object-fit: contain; }
    .insignia-bronze { background: #fbf3ec; border-color: #e3c3a6; color: #8a5530; }
    .insignia-silver { background: #f1f4f5; border-color: #ccd3d7; color: #56626a; }
    .insignia-gold   { background: #faf4e1; border-color: #e6cf85; color: #7a5c00; }
    .insignia.grande { font-size: .95rem; padding: .35rem 1rem .35rem .75rem; }
    /* Versión pequeña para las filas de la agenda */
    .insignia.mini { font-size: .68rem; padding: 0 .45rem 0 .3rem; gap: .2rem; margin-right: .3rem; vertical-align: 1px; }
</style>
@endpush
@endonce
