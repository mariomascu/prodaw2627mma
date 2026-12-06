{{--
    ACERCA DE (ruta «acerca-de», HomeController@acercaDe)

    Datos del proyecto: alumno, centro escolar y curso.
    La historia del estudio y de Vanessa está en la página «Nosotros» (info/nosotros.blade.php).
--}}
@extends('layouts.yoguifit')
@section('title', __('Acerca de') . ' — YoguiFit')

@push('styles')
<style>
    .acerca-proyecto { max-width: 640px; margin: 0 auto; padding: 3.5rem 1.5rem 5rem; }
    .acerca-proyecto-intro { text-align: center; color: #4d5f60; font-size: 1.02rem; line-height: 1.7; margin-bottom: 2rem; }

    .acerca-ficha {
        list-style: none; background: #fff; border-radius: 18px;
        box-shadow: 0 14px 40px -18px rgba(18,52,55,.3); overflow: hidden;
    }
    .acerca-ficha li { display: flex; align-items: center; gap: 1.1rem; padding: 1.4rem 1.6rem; }
    .acerca-ficha li + li { border-top: 1px solid var(--selected-bg); }
    .acerca-ficha i {
        flex-shrink: 0; width: 2.6rem; height: 2.6rem; display: grid; place-items: center; border-radius: 50%;
        background: var(--selected-bg); color: var(--primary); font-size: 1.2rem;
    }
    .acerca-ficha span { display: block; font-size: .75rem; letter-spacing: .14em; text-transform: uppercase; color: #6b7778; }
    .acerca-ficha strong { display: block; color: var(--primary-dark); font-size: 1.15rem; font-weight: 600; margin-top: .15rem; }

    .acerca-proyecto-enlace { text-align: center; margin-top: 2rem; }
    .acerca-proyecto-enlace a { color: var(--primary); font-weight: 500; text-decoration: none; }
    .acerca-proyecto-enlace a:hover { text-decoration: underline; }

    @media (max-width: 480px) {
        .acerca-proyecto { padding: 2.5rem 1rem 3.5rem; }
        .acerca-ficha li { padding: 1.15rem 1.1rem; }
    }
</style>
@endpush

@section('content')
<div class="page-banner">
    <h1>{{ __('Acerca de') }}</h1>
</div>

<div class="acerca-proyecto">
    <p class="acerca-proyecto-intro">{{ __('YoguiFit es un proyecto escolar realizado por:') }}</p>

    <ul class="acerca-ficha">
        <li>
            <i class="bi bi-person" aria-hidden="true"></i>
            <div><span>{{ __('Alumno') }}</span><strong>Mario Mascuñano Almagro</strong></div>
        </li>
        <li>
            <i class="bi bi-building" aria-hidden="true"></i>
            <div><span>{{ __('Centro escolar') }}</span><strong>I.E.S. Trassierra</strong></div>
        </li>
        <li>
            <i class="bi bi-calendar3" aria-hidden="true"></i>
            <div><span>{{ __('Curso') }}</span><strong>2026/2027</strong></div>
        </li>
    </ul>

    <p class="acerca-proyecto-enlace">
        <a href="{{ route('nosotros') }}">{{ __('Conoce el estudio YoguiFit') }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </p>
</div>
@endsection
