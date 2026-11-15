{{--
    AVISO IMPORTANTE para contratar un curso. Se usa en:
      - la portada (home.blade.php, sección #cursos)
      - la pestaña «Cursos» y la vista de lista de Servicios (servicios/index.blade.php)
      - la página de solicitud de un curso (reservar/create.blade.php), donde además hay una
        casilla obligatoria para confirmar que se ha entendido (ReservaController::store)

    Tiene que llamar la atención: bloque en salmón sólido (color de acción de la marca) con texto oscuro
    (contraste 6,8:1), etiqueta «Importante» y el icono con un latido suave que se repite 3 veces y para.
    Sin bordes laterales gruesos (regla de diseño: tests/Feature/DisenoTest.php).
--}}
@once
@push('styles')
<style>
    .aviso-curso {
        display: grid; grid-template-columns: auto 1fr; gap: 1.1rem; align-items: start;
        background: var(--salmon); color: var(--primary-dark);
        border-radius: 18px; padding: 1.4rem 1.5rem; margin: 1.5rem 0 1.75rem; text-align: left;
        box-shadow: 0 14px 34px -14px rgba(176, 82, 62, .55);
    }
    .aviso-curso-icono {
        position: relative; width: 3rem; height: 3rem; border-radius: 50%;
        display: grid; place-items: center; background: #fff; color: #b0523e; font-size: 1.3rem;
    }
    /* Latido: un anillo blanco que se expande y desaparece (3 veces) */
    .aviso-curso-icono::after {
        content: ''; position: absolute; inset: 0; border-radius: 50%;
        border: 2px solid #fff; animation: aviso-latido 1.8s ease-out .6s 3;
    }
    @keyframes aviso-latido { from { transform: scale(1); opacity: .9; } to { transform: scale(1.8); opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .aviso-curso-icono::after { animation: none; opacity: 0; } }

    .aviso-curso-etiqueta {
        display: inline-block; margin-bottom: .45rem; padding: .2rem .65rem; border-radius: 999px;
        background: var(--primary-dark); color: #fff;
        font-size: .68rem; font-weight: 600; letter-spacing: .16em; text-transform: uppercase;
    }
    .aviso-curso strong { display: block; font-size: 1.12rem; font-weight: 700; line-height: 1.3; margin-bottom: .35rem; }
    .aviso-curso p { font-size: .93rem; line-height: 1.6; color: #2b1f1c; }
    @media (max-width: 560px) {
        .aviso-curso { grid-template-columns: 1fr; gap: .8rem; padding: 1.25rem; }
        .aviso-curso-etiqueta { letter-spacing: .08em; }
    }
</style>
@endpush
@endonce

<div class="aviso-curso" role="note" aria-labelledby="aviso-curso-titulo-{{ $id = uniqid() }}">
    <span class="aviso-curso-icono" aria-hidden="true"><i class="bi bi-people-fill"></i></span>
    <div>
        <span class="aviso-curso-etiqueta">{{ __('Importante · Antes de solicitar un curso') }}</span>
        <strong id="aviso-curso-titulo-{{ $id }}">{{ __('Plazas sujetas a admisión y a un grupo mínimo') }}</strong>
        <p>{{ __('Los cursos no se confirman al momento. Cada curso solo se imparte si se alcanza el número mínimo de alumnos inscritos, y cada plaza debe ser admitida por la administradora. Hasta entonces tu solicitud queda «Pendiente» y no se te cobra nada.') }}</p>
    </div>
</div>
