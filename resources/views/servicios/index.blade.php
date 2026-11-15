@extends('layouts.yoguifit')
@section('title', __('Servicios') . ' — YoguiFit')

@push('styles')
<style>
    .tabs-nav {
        display: flex;
        justify-content: center;
        gap: .5rem;
        padding: 1.5rem 1rem;
        background: #fff;
        border-bottom: 2px solid var(--selected-bg);
        flex-wrap: wrap;
    }
    .tab-btn {
        padding: .6rem 1.8rem;
        border-radius: 25px;
        border: 2px solid var(--primary);
        background: transparent;
        color: var(--primary);
        font-family: 'Raleway', sans-serif;
        font-size: .9rem;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        transition: all .2s;
        display: flex; align-items: center; gap: .4rem;
        text-transform: uppercase; letter-spacing: .05em;
    }
    .tab-btn:hover, .tab-btn.active {
        background: var(--primary);
        color: #fff;
    }

    .servicios-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(300px, 100%), 1fr));
        gap: 1.5rem;
        padding-top: 2.5rem; padding-bottom: 2.5rem;
    }

    .servicio-card {
        background: #fff;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 14px rgba(52,130,137,.1);
        transition: transform .2s, box-shadow .2s;
        display: flex; flex-direction: column;
    }
    .servicio-card:hover { transform: translateY(-4px); box-shadow: 0 8px 28px rgba(52,130,137,.2); }

    /* Entrada escalonada de las tarjetas */
    .servicio-card {
        opacity: 0;
        animation: cardIn .55s cubic-bezier(.2,.7,.3,1) forwards;
        animation-delay: calc(var(--i, 0) * 90ms);
    }
    @keyframes cardIn {
        from { opacity: 0; transform: translateY(18px); }
        to   { opacity: 1; transform: none; }
    }

    .servicio-img {
        height: 200px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        display: flex; align-items: center; justify-content: center;
        position: relative; overflow: hidden;
    }
    .servicio-img > i { font-size: 5rem; color: rgba(255,255,255,.35); }

    /* Brillo mientras la imagen carga */
    .servicio-img::before {
        content: '';
        position: absolute; inset: 0;
        background: linear-gradient(100deg, transparent 20%, rgba(255,255,255,.22) 50%, transparent 80%);
        transform: translateX(-100%);
        animation: shimmer 1.4s ease-in-out infinite;
        z-index: 1;
    }
    .servicio-img.is-loaded::before { display: none; }
    @keyframes shimmer { to { transform: translateX(100%); } }

    .servicio-img img {
        position: absolute; inset: 0;
        width: 100%; height: 100%;
        object-fit: cover;
        opacity: 0;
        transform: scale(1.08);
        filter: blur(6px);
        transition: opacity .6s ease, transform .9s ease, filter .6s ease;
        z-index: 2;
    }
    .servicio-img.is-loaded img { opacity: 1; transform: scale(1); filter: none; }
    .servicio-card:hover .servicio-img.is-loaded img { transform: scale(1.06); }

    /* Velo inferior para que la imagen se funda con la tarjeta */
    .servicio-img::after {
        content: '';
        position: absolute; inset: 0;
        background: linear-gradient(180deg, rgba(18,52,55,.05) 55%, rgba(18,52,55,.35) 100%);
        z-index: 3;
        pointer-events: none;
    }

    .servicio-img .tipo-badge {
        z-index: 4;
        box-shadow: 0 2px 8px rgba(0,0,0,.18);
        position: absolute; top: .75rem; right: .75rem;
        background: var(--salmon); color: #fff;
        padding: .2rem .7rem; border-radius: 12px; font-size: .75rem; font-weight: 600;
        text-transform: uppercase; letter-spacing: .04em;
    }

    .servicio-body { padding: 1.25rem; flex: 1; display: flex; flex-direction: column; }
    .servicio-titulo {
        font-size: 1.1rem; font-weight: 600;
        color: var(--primary-dark); margin-bottom: .5rem;
    }
    .servicio-desc {
        font-size: .88rem; color: #666; line-height: 1.6;
        flex: 1; margin-bottom: 1rem;
    }
    .servicio-meta {
        display: flex; align-items: center; gap: .75rem; margin-bottom: 1rem;
        flex-wrap: wrap;
    }
    .meta-chip {
        display: flex; align-items: center; gap: .3rem;
        background: var(--selected-bg); color: var(--primary-dark);
        padding: .3rem .75rem; border-radius: 20px; font-size: .8rem; font-weight: 500;
    }
    .servicio-precio { margin-left: auto; font-size: 1.4rem; font-weight: 700; color: var(--primary-dark); white-space: nowrap; }

    /* «Lo quiero» de las tarjetas: verde y de todo el ancho */
    /* «Lo quiero» de las tarjetas: fondo verde, así que el texto va en blanco (el salmón normal lleva texto oscuro) */
    .btn-salmon.btn-peq-servicio { width: 100%; justify-content: center; background: var(--primary); color: #fff; font-size: .9rem; padding: .65rem 1.2rem; }
    .btn-salmon.btn-peq-servicio:hover { background: var(--primary-dark); color: #fff; }
    .servicio-footer { border-top: 1px solid var(--selected-bg); padding-top: .75rem; }

    /* Selector de vista: tarjetas o lista */
    .selector-vista { display: flex; justify-content: flex-end; padding-top: 1.25rem; }
    .selector-vista div { display: inline-flex; border: 2px solid var(--primary); border-radius: 25px; overflow: hidden; }
    .selector-vista a {
        display: inline-flex; align-items: center; gap: .4rem; padding: .4rem 1rem;
        color: var(--primary); font-size: .85rem; font-weight: 500; text-decoration: none; transition: background .2s, color .2s;
    }
    .selector-vista a:hover { background: var(--selected-bg); }
    .selector-vista a[aria-current=true] { background: var(--primary); color: #fff; }

    /* Vista de lista */
    .tarifas-section { padding-bottom: 4rem; }
    .seccion-titulo {
        display: flex; align-items: center; gap: .75rem;
        font-family: 'Montez', cursive; font-size: 2rem;
        color: var(--primary-dark); margin: 1.5rem 0 1.2rem;
        padding-bottom: .5rem;
        border-bottom: 3px solid var(--primary);
        scroll-margin-top: 90px;
    }
    .seccion-titulo i { color: var(--primary); font-size: 1.8rem; }

    .tarifa-card {
        background: #fff; border-radius: 14px;
        overflow: hidden; margin-bottom: 1rem;
        box-shadow: 0 2px 10px rgba(52,130,137,.08);
        border: 1px solid var(--selected-bg);
    }
    .tarifa-header {
        width: 100%; padding: 1.1rem 1.4rem;
        display: flex; align-items: center; justify-content: space-between;
        cursor: pointer; user-select: none;
        background: none; border: 0; font: inherit; text-align: left;
        transition: background .18s;
        gap: 1rem;
    }
    .tarifa-header:hover, .tarifa-header[aria-expanded=true] { background: var(--selected-bg); }
    .tarifa-header:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }

    .tarifa-titulo-wrap { display: flex; align-items: center; gap: .75rem; flex: 1; }
    .tarifa-titulo { font-size: 1rem; font-weight: 600; color: var(--primary-dark); }

    .tarifa-chips { display: flex; gap: .5rem; flex-wrap: wrap; }
    .chip {
        display: inline-flex; align-items: center; gap: .25rem;
        padding: .25rem .75rem; border-radius: 20px; font-size: .78rem; font-weight: 500;
    }
    .chip-dur { background: var(--selected-bg); color: var(--primary-dark); }
    .chip-price { background: var(--salmon); color: #fff; }
    .tarifa-header:hover .chip-dur, .tarifa-header[aria-expanded=true] .chip-dur { background: #fff; }

    .tarifa-toggle { color: var(--primary); font-size: 1.2rem; transition: transform .3s; }
    .tarifa-header[aria-expanded=true] .tarifa-toggle { transform: rotate(180deg); }

    .tarifa-body { padding: 1rem 1.4rem 1.4rem; border-top: 1px solid var(--selected-bg); }
    .tarifa-body p { font-size: .9rem; color: #555; line-height: 1.65; margin-bottom: 1rem; }
    .tarifa-body a { display: inline-flex; align-items: center; gap: .4rem; font-size: .85rem; }

    @media (max-width: 768px) {
        .tabs-nav { padding: 1rem; }
        .tab-btn { padding: .5rem 1.1rem; font-size: .8rem; }
        .servicios-grid { padding-top: 1.5rem; padding-bottom: 2rem; gap: 1rem; }
        .servicio-img { height: 180px; }
        .selector-vista { justify-content: center; padding-top: 1rem; }
        .tarifas-section { padding-bottom: 2.5rem; }
        .seccion-titulo { font-size: 1.7rem; margin: 1.25rem 0 1rem; }
        .tarifa-header { flex-wrap: wrap; padding: .9rem 1rem; gap: .5rem; }
        .tarifa-titulo-wrap { flex-basis: calc(100% - 2rem); order: 1; }
        .tarifa-toggle { order: 2; }
        .tarifa-chips { order: 3; }
        .tarifa-body { padding: .9rem 1rem 1.1rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .servicio-card { animation: none; opacity: 1; }
        .selector-vista a, .tarifa-header, .tarifa-toggle { transition: none; }
        .servicio-img::before { display: none; }
        .servicio-img img { transition: opacity .3s; transform: none; filter: none; }
    }
</style>
@endpush

@section('content')

{{-- Banner con foto de fondo (estilo .page-banner.con-foto del layout) --}}
<div class="page-banner con-foto" style="--foto: url('{{ asset('img/exfoliacion_sal.webp') }}')">
    <h1>{{ __('Servicios') }}</h1>
    <p>{{ __('Descubre toda nuestra oferta de masajes, yoga y formación') }}</p>
</div>

<div class="tabs-nav">
    @php $iconos = ['masajes' => 'bi-hand-index-thumb', 'yoga' => 'bi-flower1', 'cursos' => 'bi-mortarboard']; @endphp
    @foreach(\App\Models\Servicio::TIPOS as $clave => $nombre)
        {{-- En la lista están todos los tipos: la pestaña lleva a su sección --}}
        <a href="{{ $vista === 'lista' ? '#tipo-' . $clave : route('servicios', ['tipo' => $clave]) }}"
           class="tab-btn {{ $vista === 'tarjetas' && $tipo === $clave ? 'active' : '' }}">
            <i class="bi {{ $iconos[$clave] }}"></i> {{ __($nombre) }}
        </a>
    @endforeach
</div>

@php $descuento = auth()->user()?->nivel()['descuento'] ?? 0; @endphp
{{-- Zona de las tarjetas con la marca de agua del logotipo (.con-marca-agua, en el layout) --}}
<div class="con-marca-agua">
<div class="container">
    <nav class="selector-vista" aria-label="{{ __('Vista de los servicios') }}">
        <div>
            <a href="{{ route('servicios', ['tipo' => $tipo, 'vista' => 'tarjetas']) }}" @if($vista === 'tarjetas') aria-current="true" @endif><i class="bi bi-grid-3x3-gap-fill"></i> {{ __('Tarjetas') }}</a>
            <a href="{{ route('servicios', ['tipo' => $tipo, 'vista' => 'lista']) }}{{ $tipo === array_key_first(\App\Models\Servicio::TIPOS) ? '' : '#tipo-' . $tipo }}" @if($vista === 'lista') aria-current="true" @endif><i class="bi bi-list-ul"></i> {{ __('Lista') }}</a>
        </div>
    </nav>

    @if($vista === 'lista')
    <div class="tarifas-section">
        @php $porTipo = $servicios->groupBy('tipo'); @endphp
        @foreach(['masajes' => 'bi-hand-index-thumb-fill', 'yoga' => 'bi-flower1', 'cursos' => 'bi-mortarboard-fill'] as $clave => $icono)
            <h2 class="seccion-titulo" id="tipo-{{ $clave }}"><i class="bi {{ $icono }}"></i> {{ __(\App\Models\Servicio::TIPOS[$clave]) }}</h2>
            @if($clave === 'cursos') @include('reservar._aviso-cursos') @endif
            @foreach($porTipo[$clave] ?? [] as $servicio)
            <div class="tarifa-card">
                <button type="button" class="tarifa-header" aria-expanded="false" aria-controls="tarifa-{{ $servicio->id }}">
                    <span class="tarifa-titulo-wrap"><span class="tarifa-titulo">{{ $servicio->t('titulo') }}</span></span>
                    <span class="tarifa-chips">
                        <span class="chip chip-dur"><i class="bi bi-clock"></i> {{ $servicio->t('duracion') }}</span>
                        <span class="chip chip-price"><i class="bi bi-tag"></i> {{ $servicio->t('precio') }}</span>
                    </span>
                    <i class="bi bi-chevron-down tarifa-toggle"></i>
                </button>
                <div class="tarifa-body" id="tarifa-{{ $servicio->id }}" hidden>
                    <p>{{ $servicio->t('descripcion') }}</p>
                    @include('reservar._boton')
                </div>
            </div>
            @endforeach
        @endforeach
    </div>
    @else
    {{-- Nota aclaratoria de los cursos (admisión por la administradora y grupo mínimo) --}}
    @if($tipo === 'cursos') @include('reservar._aviso-cursos') @endif
    <div class="servicios-grid">
        @forelse($servicios as $servicio)
        <article class="servicio-card" style="--i: {{ $loop->index }}">
            <div class="servicio-img {{ $servicio->imagen_url ? '' : 'is-loaded' }}">
                @if($servicio->imagen_url)
                    <img src="{{ $servicio->imagen_url }}" alt="{{ $servicio->t('titulo') }}"
                         loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" decoding="async"
                         onload="this.parentElement.classList.add('is-loaded')"
                         onerror="this.parentElement.classList.add('is-loaded'); this.remove()">
                @endif
                @if($servicio->tipo === 'cursos')
                    <i class="bi bi-mortarboard-fill"></i>
                @elseif($servicio->tipo === 'masajes')
                    <i class="bi bi-hand-index-thumb-fill"></i>
                @else
                    <i class="bi bi-flower1"></i>
                @endif
                <span class="tipo-badge">{{ __(\App\Models\Servicio::TIPOS[$servicio->tipo] ?? $servicio->tipo) }}</span>
            </div>
            <div class="servicio-body">
                <h2 class="servicio-titulo">{{ $servicio->t('titulo') }}</h2>
                <p class="servicio-desc">{{ $servicio->t('descripcion') }}</p>
                <div class="servicio-meta">
                    <span class="meta-chip">
                        <i class="bi bi-clock"></i> {{ $servicio->t('duracion') }}
                    </span>
                    <span class="servicio-precio">{{ $servicio->t('precio') }}</span>
                </div>
                <div class="servicio-footer">
                    @include('reservar._boton', ['clase' => 'btn-peq-servicio'])
                </div>
            </div>
        </article>
        @empty
        <div style="grid-column:1/-1;text-align:center;padding:3rem;color:#999">
            <i class="bi bi-inbox" style="font-size:3rem;display:block;margin-bottom:1rem"></i>
            {{ __('No hay servicios disponibles en esta categoría.') }}
        </div>
        @endforelse
    </div>
    @endif
</div>
</div>

@auth
    @include('reservar._modal')
@endauth
@endsection

@push('scripts')
<script>
// Imágenes que ya estaban en caché antes de que se ejecutara el onload
document.querySelectorAll('.servicio-img img').forEach(img => {
    if (img.complete && img.naturalWidth) img.parentElement.classList.add('is-loaded');
});

// Lista: al abrir un servicio se cierra el que estuviera abierto
document.querySelectorAll('.tarifa-header').forEach(cabecera => {
    cabecera.addEventListener('click', () => {
        const abrir = cabecera.getAttribute('aria-expanded') !== 'true';
        document.querySelectorAll('.tarifa-header[aria-expanded=true]').forEach(abierta => {
            abierta.setAttribute('aria-expanded', 'false');
            abierta.nextElementSibling.hidden = true;
        });
        if (abrir) {
            cabecera.setAttribute('aria-expanded', 'true');
            cabecera.nextElementSibling.hidden = false;
        }
    });
});
</script>
@endpush
