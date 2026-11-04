@extends('layouts.yoguifit')
@section('title', __('Clientes') . ' — YoguiFit')

@push('styles')
<style>
    .buscador { display: flex; gap: .5rem; flex: 0 1 420px; min-width: 0; }
    .buscador .campo { margin: 0; flex: 1; min-width: 0; }

    /* Leyenda de los iconos de objetivo y frecuencia */
    .leyenda-iconos { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem 2rem; margin-bottom: 1.25rem; padding-bottom: 1.25rem; border-bottom: 2px solid var(--selected-bg); }
    .leyenda-iconos h4 { font-size: .82rem; font-weight: 600; color: var(--primary-dark); margin-bottom: .5rem; }
    .leyenda-iconos ul { list-style: none; display: flex; flex-direction: column; gap: .35rem; font-size: .82rem; color: #555; }
    .leyenda-iconos li { display: flex; align-items: center; gap: .5rem; }

    .icono-respuesta {
        display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        width: 30px; height: 30px; border-radius: 50%; background: var(--selected-bg); color: var(--primary-dark); font-size: .95rem;
    }
    .sin-respuesta { display: inline-block; width: 30px; text-align: center; color: #aaa; }

    .tabla-clientes { min-width: 760px; }
    .tabla-clientes .col-nombre { min-width: 240px; }
    .tabla-clientes .col-nombre a { font-weight: 500; }
    .tabla-clientes .correo { display: block; font-size: .78rem; color: #777; }
    .tabla-clientes .centro { text-align: center; }
    .tabla-clientes .col-dato { white-space: nowrap; }
    .tabla-clientes .col-acciones { width: 1%; white-space: nowrap; }
    .acciones-fila { display: flex; gap: .4rem; justify-content: flex-end; }
    .acciones-fila form { margin: 0; }
    .btn-icono { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; padding: 0; }

    @media (max-width: 768px) {
        .leyenda-iconos { grid-template-columns: 1fr; }
        .buscador { flex-basis: 100%; }
    }
</style>
@endpush

@section('content')
@include('admin._menu')

<div class="container admin-wrap">
    <div class="admin-titulo">
        <h2>{{ __('Clientes') }} ({{ $clientes->total() }})</h2>
        <form method="GET" action="{{ route('admin.clientes.index') }}" class="buscador">
            <div class="campo">
                <input type="search" name="buscar" value="{{ $buscar }}" placeholder="{{ __('Nombre, email o teléfono') }}" aria-label="{{ __('Buscar cliente') }}">
            </div>
            <button type="submit" class="btn-primary-yf btn-peq" aria-label="{{ __('Buscar cliente') }}"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="caja">
        <div class="leyenda-iconos">
            <div>
                <h4>{{ __('Objetivo') }}</h4>
                <ul>
                    @foreach(\App\Models\User::ICONOS_OBJETIVO as $clave => $icono)
                        <li><span class="icono-respuesta"><i class="bi {{ $icono }}"></i></span> {{ __(\App\Models\User::OBJETIVOS[$clave]) }}</li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h4>{{ __('Frecuencia') }}</h4>
                <ul>
                    @foreach(\App\Models\User::ICONOS_FRECUENCIA as $clave => $icono)
                        <li><span class="icono-respuesta"><i class="bi {{ $icono }}"></i></span> {{ __(\App\Models\User::FRECUENCIAS[$clave]) }}</li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="tabla-scroll">
            <table class="tabla tabla-clientes">
                <thead>
                    <tr>
                        <th class="col-nombre">{{ __('Cliente') }}</th>
                        <th>{{ __('Teléfono') }}</th>
                        <th class="centro">{{ __('Sesiones') }}</th>
                        <th class="centro">{{ __('Objetivo') }}</th>
                        <th class="centro">{{ __('Frecuencia') }}</th>
                        <th>{{ __('Alta') }}</th>
                        <th class="col-acciones" aria-label="{{ __('Acciones') }}"></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($clientes as $cliente)
                    <tr>
                        <td class="col-nombre">
                            <a href="{{ route('admin.clientes.show', $cliente) }}">{{ $cliente->name }}</a>
                            <span class="correo">{{ $cliente->email }}</span>
                        </td>
                        <td class="col-dato">{{ $cliente->telefono ?? '—' }}</td>
                        <td class="centro">{{ $cliente->sesiones_count }}</td>
                        <td class="centro">@include('admin.clientes._icono', ['iconos' => \App\Models\User::ICONOS_OBJETIVO, 'opciones' => \App\Models\User::OBJETIVOS, 'valor' => $cliente->objetivo])</td>
                        <td class="centro">@include('admin.clientes._icono', ['iconos' => \App\Models\User::ICONOS_FRECUENCIA, 'opciones' => \App\Models\User::FRECUENCIAS, 'valor' => $cliente->frecuencia])</td>
                        <td class="col-dato">{{ $cliente->created_at?->format('d/m/Y') }}</td>
                        <td class="col-acciones">
                            <div class="acciones-fila">
                                <a href="{{ route('admin.clientes.edit', $cliente) }}" class="btn-outline-yf btn-peq btn-icono" title="{{ __('Editar') }}" aria-label="{{ __('Editar') }}: {{ $cliente->name }}"><i class="bi bi-pencil"></i></a>
                                @include('admin.clientes._eliminar', ['icono' => true])
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="vacio">{{ $buscar ? __('No hay clientes que coincidan con la búsqueda.') : __('Todavía no hay clientes.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if($clientes->hasPages())
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;font-size:.88rem">
                @if($clientes->onFirstPage())
                    <span></span>
                @else
                    <a href="{{ $clientes->previousPageUrl() }}" class="btn-outline-yf btn-peq"><i class="bi bi-arrow-left"></i> {{ __('Anteriores') }}</a>
                @endif
                <span style="color:#888">Página {{ $clientes->currentPage() }} de {{ $clientes->lastPage() }}</span>
                @if($clientes->hasMorePages())
                    <a href="{{ $clientes->nextPageUrl() }}" class="btn-outline-yf btn-peq">{{ __('Siguientes') }} <i class="bi bi-arrow-right"></i></a>
                @else
                    <span></span>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
