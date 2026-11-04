@extends('layouts.yoguifit')
@section('title', __('Panel') . ' — YoguiFit')

@push('styles')
<style>
    /* Paleta de las gráficas: validada para daltonismo sobre fondo blanco */
    .estadisticas {
        --dato-1: #008E9E; --dato-2: #D9543F; --dato-ambar: #C98A10; --dato-violeta: #7A55C7;
        --rejilla: #E6EEEE; --texto-suave: #5F6F71;
    }

    .ahora { display: grid; grid-template-columns: repeat(4, 1fr); gap: .75rem; margin-bottom: 1.25rem; }
    .ahora-dato { display: flex; align-items: center; gap: .7rem; background: var(--primary-dark); color: #fff; border-radius: 12px; padding: .8rem 1rem; }
    .ahora-dato i { font-size: 1.2rem; color: var(--salmon); }
    .ahora-dato strong { display: block; font-size: 1.2rem; font-weight: 600; line-height: 1.2; }
    .ahora-dato span { font-size: .76rem; color: #C9DBDA; }

    /* Filtros */
    .filtros { background: #fff; border-radius: 14px; padding: 1.1rem 1.25rem; box-shadow: 0 2px 14px rgba(52,130,137,.1); margin-bottom: 1.25rem; }
    .filtros-rejilla { display: grid; grid-template-columns: repeat(auto-fit, minmax(165px, 1fr)); gap: .75rem; }
    .filtros .campo { margin: 0; min-width: 0; }
    .filtros .campo-ancho { grid-column: span 2; }
    .filtros .campo label { font-size: .78rem; margin-bottom: .25rem; }
    .filtros .campo input, .filtros .campo select { padding: .5rem .7rem; font-size: .86rem; min-width: 0; }
    .filtros-pie { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; margin-top: .85rem; font-size: .8rem; color: var(--texto-suave); }
    .filtros-pie strong { color: var(--primary-dark); font-weight: 600; }
    .filtros-limpiar { color: var(--primary); background: none; border: 0; font: inherit; cursor: pointer; display: inline-flex; gap: .3rem; align-items: center; text-decoration: none; }
    .filtros-aviso { color: #a33; }
    [data-solo-rango][hidden] { display: none; }

    /* Mientras llegan datos nuevos se deja lo anterior atenuado: sin saltos */
    #contenido-estadisticas { transition: opacity .2s; }
    .cargando #contenido-estadisticas { opacity: .45; pointer-events: none; }

    /* Cifras principales */
    .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
    .kpi { background: #fff; border-radius: 14px; padding: 1.1rem 1.25rem; box-shadow: 0 2px 14px rgba(52,130,137,.1); min-width: 0; }
    .kpi i { font-size: 1.25rem; color: var(--primary); }
    .kpi .numero { font-size: 1.75rem; font-weight: 600; color: var(--primary-dark); line-height: 1.2; margin-top: .25rem; white-space: nowrap; }
    .kpi .texto { font-size: .83rem; color: var(--texto-suave); }
    .kpi .delta { font-size: .75rem; margin-top: .3rem; color: var(--texto-suave); display: flex; gap: .25rem; align-items: baseline; flex-wrap: wrap; }
    .kpi .delta b { font-weight: 600; white-space: nowrap; }
    .kpi .delta .bien { color: #0B6B5C; }
    .kpi .delta .mal { color: #B23A28; }

    /* Pestañas */
    .pestanas { position: relative; display: flex; gap: .25rem; overflow-x: auto; margin-bottom: 1.25rem; border-bottom: 2px solid var(--selected-bg); scrollbar-width: none; }
    .pestanas button {
        background: none; border: 0; padding: .65rem 1rem; font-family: 'Geologica', sans-serif; font-size: .92rem; color: var(--texto-suave);
        cursor: pointer; display: inline-flex; gap: .4rem; align-items: center; white-space: nowrap;
    }
    .pestanas button[aria-selected=true] { color: var(--primary-dark); font-weight: 600; }
    .pestanas button:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; border-radius: 6px; }
    .pestanas-marca { position: absolute; bottom: 0; left: 0; height: 3px; width: 0; background: var(--salmon); border-radius: 3px 3px 0 0; transition: transform .3s cubic-bezier(.3,.8,.3,1), width .3s cubic-bezier(.3,.8,.3,1); }

    .rejilla { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.5rem; margin-bottom: 1.5rem; }
    .rejilla .caja { margin-bottom: 0; min-width: 0; }
    .caja-nota { font-size: .78rem; color: var(--texto-suave); margin: -.6rem 0 .9rem; }

    /* Entrada escalonada al abrir una pestaña */
    .aparece { animation: aparecer .5s cubic-bezier(.2,.8,.3,1) both; animation-delay: calc(var(--orden, 0) * 70ms); }
    @keyframes aparecer { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

    .grafico { position: relative; height: 280px; }
    .sin-datos { display: flex; align-items: center; justify-content: center; text-align: center; color: #888; font-size: .88rem; padding: 2rem 1rem; }
    .grafico .sin-datos { position: absolute; inset: 0; background: #fff; }

    .ver-datos { margin-top: .75rem; font-size: .8rem; }
    .ver-datos summary { color: var(--primary); cursor: pointer; }
    .ver-datos .tabla-scroll { margin-top: .5rem; max-height: 260px; overflow: auto; }
    .ver-datos td, .ver-datos th { font-variant-numeric: tabular-nums; }

    /* Barras horizontales */
    .barra { margin-bottom: .8rem; }
    .barra-texto { display: flex; justify-content: space-between; gap: .75rem; font-size: .84rem; color: #555; margin-bottom: .3rem; }
    .barra-texto strong { color: var(--primary-dark); white-space: nowrap; font-weight: 600; font-variant-numeric: tabular-nums; }
    .barra-texto small { color: #777; font-weight: 400; }
    .barra-fondo { height: 10px; background: var(--selected-bg); border-radius: 5px; overflow: hidden; }
    .barra-relleno { height: 100%; width: 0; background: var(--dato-1); border-radius: 0 5px 5px 0; transition: width .8s cubic-bezier(.2,.8,.3,1); }

    /* Barra segmentada: un total repartido en partes */
    .segmentos { display: flex; gap: 2px; height: 28px; }
    .segmento { min-width: 0; flex: 0 0 auto; width: 0; border-radius: 4px; color: #fff; font-size: .75rem; font-weight: 600; line-height: 28px; padding-left: .45rem; white-space: nowrap; overflow: visible; transition: width .8s cubic-bezier(.2,.8,.3,1); }
    .leyenda { display: flex; flex-wrap: wrap; gap: .35rem 1rem; margin-top: .7rem; font-size: .8rem; color: #555; list-style: none; }
    .leyenda li { display: inline-flex; gap: .4rem; align-items: center; }
    .leyenda i { display: inline-block; width: 11px; height: 11px; border-radius: 3px; }
    .leyenda b { font-weight: 600; color: var(--primary-dark); font-variant-numeric: tabular-nums; }

    /* Cifras pequeñas dentro de una caja */
    .cifras { display: grid; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
    .cifra { background: #fff; border-radius: 12px; padding: .9rem 1.1rem; box-shadow: 0 2px 14px rgba(52,130,137,.1); }
    .cifra b { display: block; font-size: 1.3rem; font-weight: 600; color: var(--primary-dark); }
    .cifra span { font-size: .78rem; color: var(--texto-suave); }

    /* Medidor de sesiones de bono */
    .medidor { height: 12px; background: var(--selected-bg); border-radius: 6px; overflow: hidden; margin: .5rem 0 .4rem; }

    /* Mapa de calor */
    .mapa-scroll { overflow-x: auto; }
    .mapa { display: grid; gap: 3px; min-width: 620px; font-size: .72rem; color: var(--texto-suave); align-items: center; }
    .mapa-hora { text-align: center; }
    .mapa-dia { padding-right: .4rem; white-space: nowrap; }
    .celda { height: 28px; border-radius: 4px; border: 0; padding: 0; cursor: default; animation: celda .45s cubic-bezier(.2,.9,.3,1.2) both; animation-delay: calc(var(--orden) * 14ms); }
    .celda:hover, .celda:focus-visible { outline: 2px solid var(--primary-dark); outline-offset: 1px; }
    @keyframes celda { from { opacity: 0; transform: scale(.5); } to { opacity: 1; transform: none; } }
    .mapa-escala { display: flex; align-items: center; gap: .4rem; font-size: .74rem; color: var(--texto-suave); margin-top: .7rem; }
    .mapa-escala i { flex: 0 0 120px; height: 8px; border-radius: 4px; background: linear-gradient(90deg, #E5F3F4, #0B4F55); }

    .aviso-tip { position: fixed; z-index: 1100; background: var(--primary-dark); color: #fff; font-size: .78rem; padding: .35rem .6rem; border-radius: 6px; pointer-events: none; white-space: nowrap; }
    .aviso-tip b { font-weight: 600; }

    th[data-orden] { cursor: pointer; user-select: none; }
    th[data-orden]::after { content: ' ↕'; color: #aaa; font-weight: 400; }
    th[aria-sort=ascending]::after { content: ' ↑'; color: var(--primary); }
    th[aria-sort=descending]::after { content: ' ↓'; color: var(--primary); }
    .tabla td.num, .tabla th.num { text-align: right; font-variant-numeric: tabular-nums; }

    [data-panel][hidden] { display: none; }

    @media (max-width: 900px) {
        .kpis, .ahora { grid-template-columns: repeat(2, 1fr); }
        .rejilla { grid-template-columns: 1fr; }
        .kpi .numero { font-size: 1.4rem; }
    }

    @media (max-width: 600px) {
        .filtros .campo-ancho { grid-column: auto; }
        .ahora-dato { padding: .7rem; gap: .5rem; }
        .kpi { padding: .9rem; }
    }

    @media (prefers-reduced-motion: reduce) {
        .aparece, .celda { animation: none; }
        .barra-relleno, .segmento, .pestanas-marca, #contenido-estadisticas { transition: none; }
    }
</style>
@endpush

@section('content')
@include('admin._menu')

<div class="container admin-wrap estadisticas" id="estadisticas">

    @if($ahora['cambiosPendientes'])
        <div class="alert alert-success" style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap">
            <i class="bi bi-arrow-left-right"></i>
            {{ __('Tienes :numero solicitudes de cambio de cita pendientes.', ['numero' => $ahora['cambiosPendientes']]) }}
            <a href="{{ route('admin.agenda') }}" style="color:var(--primary);font-weight:600">{{ __('Revisarlas') }}</a>
        </div>
    @endif

    {{-- La situación de hoy: no depende de los filtros --}}
    <div class="ahora" aria-label="{{ __('Situación actual') }}">
        <div class="ahora-dato"><i class="bi bi-people-fill"></i><div><strong>{{ $ahora['totalClientes'] }}</strong><span>{{ __('Clientes registrados') }}</span></div></div>
        <div class="ahora-dato"><i class="bi bi-hourglass-split"></i><div><strong>{{ $ahora['citasPendientes'] }}</strong><span>{{ __('Citas pendientes') }}</span></div></div>
        <div class="ahora-dato"><i class="bi bi-calendar-event"></i><div><strong>{{ $ahora['proximasSesiones'] }}</strong><span>{{ __('Sesiones en los próximos 7 días') }}</span></div></div>
        <div class="ahora-dato"><i class="bi bi-calendar-week"></i><div><strong>{{ $ahora['ocupacionProxima'] === null ? '—' : $ahora['ocupacionProxima'] . ' %' }}</strong><span>{{ __('Agenda ocupada en los próximos 30 días') }}</span></div></div>
    </div>

    {{-- Filtros: sirven para todas las pestañas --}}
    <form class="filtros" id="filtros" method="GET" action="{{ route('admin.dashboard') }}" data-datos="{{ route('admin.estadisticas') }}">
        <div class="filtros-rejilla">
            <div class="campo">
                <label for="f-periodo">{{ __('Periodo') }}</label>
                <select id="f-periodo" name="periodo">
                    @foreach(\App\Services\Estadisticas::periodos() as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($filtros['periodo'] === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo" data-solo-rango>
                <label for="f-desde">{{ __('Desde') }}</label>
                <input type="date" id="f-desde" name="desde" value="{{ $filtros['desde'] }}">
            </div>
            <div class="campo" data-solo-rango>
                <label for="f-hasta">{{ __('Hasta') }}</label>
                <input type="date" id="f-hasta" name="hasta" value="{{ $filtros['hasta'] }}">
            </div>
            <div class="campo">
                <label for="f-fecha">{{ __('Contar las citas por') }}</label>
                <select id="f-fecha" name="fecha">
                    @foreach(\App\Services\Estadisticas::fechas() as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($filtros['fecha'] === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="f-tipo">{{ __('Tipo de servicio') }}</label>
                <select id="f-tipo" name="tipo">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach(\App\Models\Servicio::TIPOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($filtros['tipo'] === $clave)>{{ __($nombre) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="f-servicio">{{ __('Servicio') }}</label>
                <select id="f-servicio" name="servicio">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach($servicios as $servicio)
                        <option value="{{ $servicio->id }}" data-tipo="{{ $servicio->tipo }}" @selected($filtros['servicio'] === $servicio->id)>{{ $servicio->t('titulo') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="f-estado">{{ __('Estado de la cita') }}</label>
                <select id="f-estado" name="estado">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach(\App\Services\Estadisticas::estados() as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($filtros['estado'] === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="f-sexo">{{ __('Sexo') }}</label>
                <select id="f-sexo" name="sexo">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach(\App\Models\User::SEXOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($filtros['sexo'] === $clave)>{{ __($nombre) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="f-objetivo">{{ __('Objetivo') }}</label>
                <select id="f-objetivo" name="objetivo">
                    <option value="">{{ __('Todos') }}</option>
                    @foreach(\App\Models\User::OBJETIVOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($filtros['objetivo'] === $clave)>{{ __($nombre) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo campo-ancho">
                <label for="f-buscar">{{ __('Buscar cliente') }}</label>
                <input type="search" id="f-buscar" name="buscar" value="{{ $filtros['buscar'] }}" placeholder="{{ __('Nombre, email o teléfono') }}">
            </div>
        </div>
        <div class="filtros-pie">
            <span aria-live="polite"><strong id="periodo-texto"></strong> <span id="periodo-comparado"></span> <span id="filtros-aviso" class="filtros-aviso" hidden>{{ __('No se han podido cargar los datos. Vuelve a intentarlo.') }}</span></span>
            <span style="display:inline-flex;gap:.9rem;align-items:center">
                <noscript><button type="submit" class="btn-primary-yf btn-peq">{{ __('Aplicar') }}</button></noscript>
                <a class="filtros-limpiar" id="filtros-limpiar" href="{{ route('admin.dashboard') }}"><i class="bi bi-arrow-counterclockwise"></i> {{ __('Quitar filtros') }}</a>
            </span>
        </div>
    </form>

    <noscript><p class="sin-datos">{{ __('Las gráficas necesitan JavaScript.') }}</p></noscript>

    <div id="contenido-estadisticas">
        <div class="kpis" id="kpis"></div>

        <div class="pestanas" role="tablist" aria-label="{{ __('Estadísticas') }}" id="pestanas">
            <button type="button" role="tab" id="tab-citas" data-pestana="citas" aria-controls="panel-citas"><i class="bi bi-calendar-check"></i> {{ __('Citas') }}</button>
            <button type="button" role="tab" id="tab-ingresos" data-pestana="ingresos" aria-controls="panel-ingresos"><i class="bi bi-cash-coin"></i> {{ __('Ingresos') }}</button>
            <button type="button" role="tab" id="tab-clientes" data-pestana="clientes" aria-controls="panel-clientes"><i class="bi bi-people"></i> {{ __('Clientes') }}</button>
            <button type="button" role="tab" id="tab-agenda" data-pestana="agenda" aria-controls="panel-agenda"><i class="bi bi-calendar-week"></i> {{ __('Agenda') }}</button>
            <span class="pestanas-marca" id="pestanas-marca"></span>
        </div>

        {{-- Citas --}}
        <section data-panel="citas" id="panel-citas" role="tabpanel" aria-labelledby="tab-citas">
            <div class="cifras" data-cifras="citas"></div>
            <div class="caja aparece">
                <h3><i class="bi bi-graph-up"></i> {{ __('Evolución de las citas') }}</h3>
                <p class="caja-nota" data-agrupacion></p>
                <div class="grafico"><canvas id="g-citas" role="img" aria-label="{{ __('Evolución de las citas') }}"></canvas></div>
                <details class="ver-datos"><summary>{{ __('Ver los datos') }}</summary><div class="tabla-scroll" data-tabla="g-citas"></div></details>
            </div>
            <div class="rejilla">
                <div class="caja aparece" style="--orden:1">
                    <h3><i class="bi bi-list-check"></i> {{ __('Estado de las citas') }}</h3>
                    <div data-segmentos="estados"></div>
                </div>
                <div class="caja aparece" style="--orden:2">
                    <h3><i class="bi bi-grid"></i> {{ __('Reservas por tipo de servicio') }}</h3>
                    <div data-barras="citas.porTipo"></div>
                </div>
            </div>
            <div class="caja aparece" style="--orden:3">
                <h3><i class="bi bi-clock"></i> {{ __('Días y horas con más citas') }}</h3>
                <p class="caja-nota">{{ __('Citas con día y hora, sin contar las canceladas.') }}</p>
                <div class="mapa-scroll"><div class="mapa" id="mapa"></div></div>
                <div class="mapa-escala"><span>{{ __('Menos') }}</span><i></i><span>{{ __('Más') }}</span></div>
            </div>
            <div class="caja aparece" style="--orden:4">
                <h3><i class="bi bi-trophy"></i> {{ __('Servicios más reservados') }}</h3>
                <div data-barras="citas.top"></div>
            </div>
            <div class="caja aparece" style="--orden:5">
                <h3><i class="bi bi-table"></i> {{ __('Rendimiento por servicio') }}</h3>
                <div class="tabla-scroll">
                    <table class="tabla" id="tabla-servicios">
                        <thead><tr>
                            <th data-orden="titulo">{{ __('Servicio') }}</th>
                            <th data-orden="tipo">{{ __('Tipo') }}</th>
                            <th data-orden="citas" class="num" aria-sort="descending">{{ __('Citas') }}</th>
                            <th data-orden="realizadas" class="num">{{ __('Realizadas') }}</th>
                            <th data-orden="cancelacion" class="num">{{ __('Cancelación') }}</th>
                            <th data-orden="ingresos" class="num">{{ __('Ingresos netos') }}</th>
                        </tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="caja aparece" style="--orden:6">
                <h3><i class="bi bi-clock-history"></i> {{ __('Últimas solicitudes') }}</h3>
                <p class="caja-nota">{{ __('Las más recientes, sin aplicar los filtros.') }}</p>
                <div class="tabla-scroll">
                    <table class="tabla">
                        <thead>
                            <tr><th>{{ __('Fecha') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Servicio') }}</th><th>{{ __('Teléfono') }}</th><th>{{ __('Estado') }}</th></tr>
                        </thead>
                        <tbody>
                        @forelse($ultimasCitas as $cita)
                            <tr>
                                <td>{{ $cita->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($cita->user)
                                        <a href="{{ route('admin.clientes.show', $cita->user) }}">{{ $cita->user->name }}</a>
                                    @else
                                        {{ $cita->nombre }}
                                    @endif
                                </td>
                                <td>{{ $cita->servicio->titulo ?? __('Sin servicio') }}</td>
                                <td>{{ $cita->telefono }}</td>
                                <td><span class="badge badge-{{ $cita->estado }}">{{ __(ucfirst($cita->estado)) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="vacio">{{ __('Todavía no hay solicitudes.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Ingresos --}}
        <section data-panel="ingresos" id="panel-ingresos" role="tabpanel" aria-labelledby="tab-ingresos" hidden>
            <p class="caja-nota" style="margin:0 0 1rem">{{ __('Los ingresos se cuentan por la fecha del cobro y no dependen del filtro de estado de la cita.') }}</p>
            <div class="cifras" data-cifras="ingresos"></div>
            <div class="caja aparece">
                <h3><i class="bi bi-graph-up-arrow"></i> {{ __('Cobros y devoluciones') }}</h3>
                <p class="caja-nota" data-agrupacion></p>
                <div class="grafico"><canvas id="g-ingresos" role="img" aria-label="{{ __('Cobros y devoluciones') }}"></canvas></div>
                <details class="ver-datos"><summary>{{ __('Ver los datos') }}</summary><div class="tabla-scroll" data-tabla="g-ingresos"></div></details>
            </div>
            <div class="rejilla">
                <div class="caja aparece" style="--orden:1">
                    <h3><i class="bi bi-grid"></i> {{ __('Ingresos por tipo de servicio') }}</h3>
                    <div data-barras="ingresos.porTipo" data-formato="euros"></div>
                </div>
                <div class="caja aparece" style="--orden:2">
                    <h3><i class="bi bi-trophy"></i> {{ __('Servicios con más ingresos') }}</h3>
                    <div data-barras="ingresos.porServicio" data-formato="euros"></div>
                </div>
                <div class="caja aparece" style="--orden:3">
                    <h3><i class="bi bi-credit-card"></i> {{ __('Estado de los pagos') }}</h3>
                    <div data-barras="ingresos.estados"></div>
                </div>
                <div class="caja aparece" style="--orden:4">
                    <h3><i class="bi bi-ticket-perforated"></i> {{ __('Bonos de yoga') }}</h3>
                    <div id="bonos"></div>
                </div>
            </div>
        </section>

        {{-- Clientes --}}
        <section data-panel="clientes" id="panel-clientes" role="tabpanel" aria-labelledby="tab-clientes" hidden>
            <p class="caja-nota" style="margin:0 0 1rem">{{ __('Los repartos incluyen a los clientes que se dieron de alta o tuvieron alguna cita en el periodo.') }}</p>
            <div class="cifras" data-cifras="clientes"></div>
            <div class="caja aparece">
                <h3><i class="bi bi-person-plus"></i> {{ __('Altas de clientes') }}</h3>
                <p class="caja-nota" data-agrupacion></p>
                <div class="grafico"><canvas id="g-clientes" role="img" aria-label="{{ __('Altas de clientes') }}"></canvas></div>
                <details class="ver-datos"><summary>{{ __('Ver los datos') }}</summary><div class="tabla-scroll" data-tabla="g-clientes"></div></details>
            </div>
            <div class="rejilla">
                <div class="caja aparece" style="--orden:1"><h3><i class="bi bi-gender-ambiguous"></i> {{ __('Clientes por sexo') }}</h3><div data-barras="clientes.sexo"></div></div>
                <div class="caja aparece" style="--orden:2"><h3><i class="bi bi-bullseye"></i> {{ __('Objetivo principal') }}</h3><div data-barras="clientes.objetivo"></div></div>
                <div class="caja aparece" style="--orden:3"><h3><i class="bi bi-arrow-repeat"></i> {{ __('Frecuencia deseada') }}</h3><div data-barras="clientes.frecuencia"></div></div>
                <div class="caja aparece" style="--orden:4"><h3><i class="bi bi-award"></i> {{ __('Niveles de fidelidad') }}</h3><div data-barras="clientes.niveles"></div></div>
                <div class="caja aparece" style="--orden:5"><h3><i class="bi bi-translate"></i> {{ __('Idioma') }}</h3><div data-barras="clientes.idioma"></div></div>
                <div class="caja aparece" style="--orden:6"><h3><i class="bi bi-box-arrow-in-right"></i> {{ __('Forma de registro') }}</h3><div data-barras="clientes.origen"></div></div>
            </div>
            <div class="caja aparece" style="--orden:7">
                <h3><i class="bi bi-star"></i> {{ __('Clientes con más citas') }}</h3>
                <div class="tabla-scroll">
                    <table class="tabla" id="tabla-top">
                        <thead><tr><th>{{ __('Cliente') }}</th><th>{{ __('Nivel') }}</th><th class="num">{{ __('Citas') }}</th><th class="num">{{ __('Pagado') }}</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Agenda --}}
        <section data-panel="agenda" id="panel-agenda" role="tabpanel" aria-labelledby="tab-agenda" hidden>
            <p class="caja-nota" style="margin:0 0 1rem">{{ __('La ocupación mide las horas abiertas de la agenda y no depende de los filtros de servicio, estado ni cliente.') }}</p>
            <div class="cifras" data-cifras="agenda"></div>
            <div class="rejilla">
                <div class="caja aparece" style="--orden:1">
                    <h3><i class="bi bi-calendar-range"></i> {{ __('Horas de la agenda') }}</h3>
                    <div data-segmentos="franjas"></div>
                </div>
                <div class="caja aparece" style="--orden:2">
                    <h3><i class="bi bi-arrow-left-right"></i> {{ __('Solicitudes de cambio') }}</h3>
                    <div data-barras="agenda.solicitudes"></div>
                </div>
            </div>
            <div class="caja aparece" style="--orden:3">
                <h3><i class="bi bi-calendar-day"></i> {{ __('Ocupación por día de la semana') }}</h3>
                <div data-barras="agenda.porDia" data-formato="porcentaje" data-maximo="100"></div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
@include('admin._estadisticas_js')
@endpush
