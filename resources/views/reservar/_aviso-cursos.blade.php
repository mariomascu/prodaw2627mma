{{--
    Nota aclaratoria para contratar un curso. Se usa en:
      - la portada (home.blade.php, sección #cursos) con fondo oscuro: ['oscuro' => true]
      - la página de solicitud de un curso (reservar/create.blade.php)
      - la pestaña «Cursos» de Servicios (servicios/index.blade.php)
    Los estilos del fondo oscuro están en home.blade.php (.aviso-admision); los claros, aquí abajo.
--}}
@once
@push('styles')
<style>
    /* Sin caja: icono en un círculo salmón suave y el texto al lado */
    .aviso-admision-claro {
        display: flex; gap: 1rem; align-items: flex-start;
        margin: 1.25rem 0 1.5rem; text-align: left;
    }
    .aviso-admision-claro > i {
        flex-shrink: 0; width: 2.6rem; height: 2.6rem; border-radius: 50%; display: grid; place-items: center;
        background: #fde7e1; color: #b0523e; font-size: 1.15rem;
    }
    .aviso-admision-claro strong { display: block; color: var(--primary-dark); margin-bottom: .2rem; }
    .aviso-admision-claro p { color: #4a3a36; font-size: .9rem; line-height: 1.6; }
</style>
@endpush
@endonce

<div class="{{ ($oscuro ?? false) ? 'aviso-admision' : 'aviso-admision-claro' }}" role="note">
    <i class="bi bi-people-fill" aria-hidden="true"></i>
    <div>
        <strong>{{ __('Plazas sujetas a admisión y a un grupo mínimo') }}</strong>
        <p>{{ __('Los cursos no se confirman al momento. Cada curso solo se imparte si se alcanza el número mínimo de alumnos inscritos, y cada plaza debe ser admitida por la administradora. Hasta entonces tu solicitud queda «Pendiente» y no se te cobra nada.') }}</p>
    </div>
</div>
