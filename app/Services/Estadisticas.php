<?php

namespace App\Services;

use App\Models\Ajuste;
use App\Models\Bono;
use App\Models\Cita;
use App\Models\Franja;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\SolicitudCambio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Estadísticas del panel de administración. Todo sale de los datos que ya guarda la web
 * (citas, pagos, bonos, clientes y agenda). Se agrega en PHP y no en SQL para que funcione
 * igual en PostgreSQL (Neon) y en SQLite (tests).
 *   $filtros = Estadisticas::filtros($request);
 *   $datos   = app(Estadisticas::class)->calcular($filtros);
 */
class Estadisticas
{
    /** A partir de estos días la gráfica agrupa por semanas y por meses. */
    private const DIAS_POR_DIA = 45;
    private const DIAS_POR_SEMANA = 200;

    public static function periodos(): array
    {
        return [
            '7d'    => __('Últimos 7 días'),
            '30d'   => __('Últimos 30 días'),
            '90d'   => __('Últimos 90 días'),
            '12m'   => __('Últimos 12 meses'),
            'anio'  => __('Este año'),
            'todo'  => __('Todo el historial'),
            'rango' => __('Fechas personalizadas'),
        ];
    }

    /** Estados de una cita tal como se muestran aquí: «realizada» es una cita validada con el QR. */
    public static function estados(): array
    {
        return [
            'pendiente'  => __('Pendiente'),
            'confirmada' => __('Confirmada'),
            'realizada'  => __('Realizada'),
            'cancelada'  => __('Cancelada'),
        ];
    }

    public static function fechas(): array
    {
        return [
            'cita'    => __('Fecha de la cita'),
            'reserva' => __('Fecha de la reserva'),
        ];
    }

    /** Lee los filtros de la petición. Lo que no sea válido se ignora. */
    public static function filtros(Request $request): array
    {
        $texto = fn (string $clave) => is_string($v = $request->query($clave)) ? trim($v) : '';
        $opcion = fn (string $clave, array $opciones, ?string $defecto = null) => array_key_exists($texto($clave), $opciones) ? $texto($clave) : $defecto;

        $desde = self::fecha($texto('desde'));
        $hasta = self::fecha($texto('hasta'));
        if ($desde && $hasta && $desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [
            'periodo'  => $opcion('periodo', self::periodos(), '30d'),
            'desde'    => $desde,
            'hasta'    => $hasta,
            'fecha'    => $opcion('fecha', self::fechas(), 'cita'),
            'tipo'     => $opcion('tipo', Servicio::TIPOS),
            'servicio' => ctype_digit($texto('servicio')) ? (int) $texto('servicio') : null,
            'estado'   => $opcion('estado', self::estados()),
            'sexo'     => $opcion('sexo', User::SEXOS),
            'objetivo' => $opcion('objetivo', User::OBJETIVOS),
            'buscar'   => mb_substr($texto('buscar'), 0, 100),
        ];
    }

    private static function fecha(string $valor): ?string
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) || ! checkdate((int) substr($valor, 5, 2), (int) substr($valor, 8, 2), (int) substr($valor, 0, 4))) {
            return null;
        }

        return $valor;
    }

    /** Calcula todas las estadísticas para unos filtros. */
    public function calcular(array $f): array
    {
        [$desde, $hasta] = $this->rango($f);
        $dias = (int) ceil(abs($desde->diffInDays($hasta)));
        $comparable = $f['periodo'] !== 'todo';
        $previoDesde = $desde->copy()->subDays($dias);

        $servicios = Servicio::with('traducciones')->orderBy('orden')->get()->keyBy('id');

        // Citas y pagos de este periodo y del anterior (para comparar)
        $fechaCita = fn (Cita $c) => $f['fecha'] === 'reserva' ? $c->created_at : ($c->inicio ?? $c->created_at);
        [$citas, $citasPrevias] = $this->citas($f, $previoDesde, $hasta)
            ->partition(fn (Cita $c) => $fechaCita($c)->gte($desde));
        $pagos = $this->pagos($f, $previoDesde, $hasta, $servicios);
        $clientes = $this->clientes($f);
        $franjas = $this->franjas($previoDesde, $hasta);

        $actual = $this->resumen($citas, $pagos, $clientes, $franjas, $desde, $hasta);
        $previo = $this->resumen($citasPrevias, $pagos, $clientes, $franjas, $previoDesde, $desde->copy()->subSecond());

        $cubetas = $this->cubetas($desde, $hasta);

        return [
            'periodo' => [
                'texto'       => $this->textoFecha($desde) . ' – ' . $this->textoFecha($hasta),
                'comparado'   => $comparable ? $this->textoFecha($previoDesde) . ' – ' . $this->textoFecha($desde->copy()->subDay()) : null,
                'agrupacion'  => $cubetas['nombre'],
            ],
            'kpis'     => $this->kpis($actual, $comparable ? $previo : null),
            'citas'    => $this->seccionCitas($citas, $pagos, $servicios, $cubetas, $fechaCita, $desde, $hasta),
            'ingresos' => $this->seccionIngresos($f, $citas, $pagos, $servicios, $cubetas, $desde, $hasta),
            'clientes' => $this->seccionClientes($citas, $pagos, $clientes, $cubetas, $desde, $hasta),
            'agenda'   => $this->seccionAgenda($f, $citas, $franjas, $desde, $hasta),
        ];
    }

    // ── Periodo ────────────────────────────────────────────────────

    /** Primer y último instante del periodo elegido. */
    private function rango(array $f): array
    {
        $hoy = now()->endOfDay();

        return match ($f['periodo']) {
            '7d'    => [now()->subDays(6)->startOfDay(), $hoy],
            '90d'   => [now()->subDays(89)->startOfDay(), $hoy],
            '12m'   => [now()->subMonthsNoOverflow(12)->addDay()->startOfDay(), $hoy],
            'anio'  => [now()->startOfYear(), $hoy],
            'todo'  => $this->rangoCompleto($f),
            'rango' => [
                $f['desde'] ? Carbon::parse($f['desde'])->startOfDay() : ($f['hasta'] ? Carbon::parse($f['hasta'])->subDays(29)->startOfDay() : now()->subDays(29)->startOfDay()),
                $f['hasta'] ? Carbon::parse($f['hasta'])->endOfDay() : $hoy,
            ],
            default => [now()->subDays(29)->startOfDay(), $hoy],
        };
    }

    /** Desde el dato más antiguo hasta hoy o hasta la última cita futura. */
    private function rangoCompleto(array $f): array
    {
        $columna = $f['fecha'] === 'reserva' ? 'created_at' : 'COALESCE(inicio, created_at)';
        $citas = Cita::selectRaw("MIN($columna) as primera, MAX($columna) as ultima")->first();

        $inicios = array_filter([$citas?->primera, Pago::min('created_at'), User::where('is_admin', false)->min('created_at')]);
        $desde = $inicios ? Carbon::parse(min(array_map(fn ($v) => (string) $v, $inicios))) : now();
        $hasta = $citas?->ultima ? Carbon::parse($citas->ultima) : now();

        return [$desde->startOfDay(), ($hasta->isFuture() ? $hasta : now())->endOfDay()];
    }

    /** Divisiones de la gráfica: por días, semanas o meses según lo largo que sea el periodo. */
    private function cubetas(Carbon $desde, Carbon $hasta): array
    {
        $dias = abs($desde->diffInDays($hasta));
        $tipo = $dias <= self::DIAS_POR_DIA ? 'dia' : ($dias <= self::DIAS_POR_SEMANA ? 'semana' : 'mes');

        $etiquetas = [];
        $cursor = $this->inicioCubeta($desde, $tipo);
        while ($cursor->lte($hasta)) {
            $etiquetas[$this->claveCubeta($cursor, $tipo)] = $cursor->copy()->locale(app()->getLocale())->isoFormat($tipo === 'mes' ? 'MMM YY' : 'D MMM');
            $tipo === 'dia' ? $cursor->addDay() : ($tipo === 'semana' ? $cursor->addWeek() : $cursor->addMonthNoOverflow());
        }

        return [
            'tipo'      => $tipo,
            'etiquetas' => $etiquetas,
            'nombre'    => ['dia' => __('Por días'), 'semana' => __('Por semanas'), 'mes' => __('Por meses')][$tipo],
        ];
    }

    private function inicioCubeta(Carbon $fecha, string $tipo): Carbon
    {
        return match ($tipo) {
            'dia'    => $fecha->copy()->startOfDay(),
            'semana' => $fecha->copy()->startOfWeek(Carbon::MONDAY),
            default  => $fecha->copy()->startOfMonth(),
        };
    }

    private function claveCubeta(Carbon $fecha, string $tipo): string
    {
        return $this->inicioCubeta($fecha, $tipo)->format($tipo === 'mes' ? 'Y-m' : 'Y-m-d');
    }

    private function textoFecha(Carbon $fecha): string
    {
        return $fecha->copy()->locale(app()->getLocale())->isoFormat('D MMM YYYY');
    }

    // ── Consultas ──────────────────────────────────────────────────

    private function citas(array $f, Carbon $desde, Carbon $hasta): Collection
    {
        $columna = $f['fecha'] === 'reserva' ? 'created_at' : 'COALESCE(inicio, created_at)';

        return $this->filtrarCitas(Cita::query(), $f)
            ->select(['id', 'user_id', 'servicio_id', 'estado', 'inicio', 'created_at', 'validada_at', 'descuento', 'precio_final'])
            ->whereRaw("$columna >= ? AND $columna <= ?", [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')])
            ->get();
    }

    /** Filtros de servicio, estado y cliente sobre una consulta de citas (sin el periodo). */
    private function filtrarCitas($consulta, array $f)
    {
        return $consulta
            ->when($f['servicio'], fn ($q, $id) => $q->where('servicio_id', $id))
            ->when($f['tipo'], fn ($q, $tipo) => $q->whereHas('servicio', fn ($s) => $s->where('tipo', $tipo)))
            ->when($f['estado'], fn ($q, $estado) => match ($estado) {
                'realizada'  => $q->whereNotNull('validada_at')->where('estado', '!=', 'cancelada'),
                'confirmada' => $q->where('estado', 'confirmada')->whereNull('validada_at'),
                default      => $q->where('estado', $estado),
            })
            ->when($f['sexo'] || $f['objetivo'], fn ($q) => $q->whereHas('user', fn ($u) => $this->filtrarPerfil($u, $f)))
            ->when($f['buscar'], function ($q, $buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->whereHas('user', fn ($u) => $this->buscarCliente($u, $buscar))
                      ->orWhereRaw('LOWER(nombre) LIKE ?', ['%' . mb_strtolower($buscar) . '%']);
                });
            });
    }

    private function filtrarPerfil($consulta, array $f)
    {
        return $consulta
            ->when($f['sexo'], fn ($q, $sexo) => $q->where('sexo', $sexo))
            ->when($f['objetivo'], fn ($q, $objetivo) => $q->where('objetivo', $objetivo));
    }

    private function buscarCliente($consulta, string $buscar)
    {
        $patron = '%' . mb_strtolower($buscar) . '%';

        return $consulta->where(function ($q) use ($patron) {
            foreach (['name', 'email', 'username', 'telefono'] as $columna) {
                $q->orWhereRaw("LOWER($columna) LIKE ?", [$patron]);
            }
        });
    }

    /** Pagos con movimiento entre dos fechas, con el servicio al que corresponden (cita o bono). */
    private function pagos(array $f, Carbon $desde, Carbon $hasta, Collection $servicios): Collection
    {
        $tramo = [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')];

        return Pago::query()
            ->with(['cita:id,servicio_id', 'bono:id,servicio_id'])
            ->select(['id', 'user_id', 'cita_id', 'bono_id', 'importe', 'estado', 'pagado_at', 'reembolsado_at', 'created_at'])
            ->where(fn ($q) => $q->whereBetween('created_at', $tramo)->orWhereBetween('pagado_at', $tramo)->orWhereBetween('reembolsado_at', $tramo))
            ->when($f['sexo'] || $f['objetivo'], fn ($q) => $q->whereHas('user', fn ($u) => $this->filtrarPerfil($u, $f)))
            ->when($f['buscar'], fn ($q, $buscar) => $q->whereHas('user', fn ($u) => $this->buscarCliente($u, $buscar)))
            ->get()
            ->each(fn (Pago $p) => $p->servicio_id = $p->cita?->servicio_id ?? $p->bono?->servicio_id)
            ->filter(fn (Pago $p) => (! $f['servicio'] || $p->servicio_id === $f['servicio'])
                && (! $f['tipo'] || $servicios->get($p->servicio_id)?->tipo === $f['tipo']))
            ->values();
    }

    /** Clientes que cumplen los filtros (el periodo se aplica después). */
    private function clientes(array $f): Collection
    {
        return $this->filtrarPerfil(User::where('is_admin', false), $f)
            ->select(['id', 'name', 'sexo', 'objetivo', 'frecuencia', 'idioma', 'google_id', 'perfil_completado_at', 'created_at'])
            ->withCount(['citas as sesiones_count' => fn ($q) => $q->where('estado', '!=', 'cancelada')])
            ->when($f['buscar'], fn ($q, $buscar) => $this->buscarCliente($q, $buscar))
            ->when($f['servicio'] || $f['tipo'], fn ($q) => $q->whereHas('citas', fn ($c) => $c
                ->when($f['servicio'], fn ($c, $id) => $c->where('servicio_id', $id))
                ->when($f['tipo'], fn ($c, $tipo) => $c->whereHas('servicio', fn ($s) => $s->where('tipo', $tipo)))))
            ->get();
    }

    private function franjas(Carbon $desde, Carbon $hasta): Collection
    {
        return Franja::query()
            ->select(['id', 'inicio', 'bloqueada'])
            ->withExists('ocupacion as ocupada')
            ->whereBetween('inicio', [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')])
            ->get();
    }

    // ── Cifras principales ─────────────────────────────────────────

    /** Las cifras de un periodo, para mostrarlas y compararlas con las del anterior. */
    private function resumen(Collection $citas, Collection $pagos, Collection $clientes, Collection $franjas, Carbon $desde, Carbon $hasta): array
    {
        $dentro = fn (?Carbon $fecha) => $fecha && $fecha->betweenIncluded($desde, $hasta);

        $cobrados = $pagos->filter(fn (Pago $p) => in_array($p->estado, ['pagado', 'reembolsado'], true) && $dentro($p->pagado_at));
        $devueltos = $pagos->filter(fn (Pago $p) => $p->estado === 'reembolsado' && $dentro($p->reembolsado_at));
        $abiertas = $franjas->filter(fn (Franja $f) => $f->inicio->betweenIncluded($desde, $hasta) && ! $f->bloqueada);

        return [
            'ingresos'    => ($cobrados->sum('importe') - $devueltos->sum('importe')) / 100,
            'ticket'      => $cobrados->isEmpty() ? 0 : $cobrados->avg('importe') / 100,
            'citas'       => $citas->count(),
            'realizadas'  => $citas->filter(fn (Cita $c) => $this->estadoDe($c) === 'realizada')->count(),
            'cancelacion' => $citas->isEmpty() ? 0 : $citas->where('estado', 'cancelada')->count() * 100 / $citas->count(),
            'nuevos'      => $clientes->filter(fn (User $u) => $dentro($u->created_at))->count(),
            'activos'     => $citas->where('estado', '!=', 'cancelada')->pluck('user_id')->filter()->unique()->count(),
            'ocupacion'   => $abiertas->isEmpty() ? 0 : $abiertas->where('ocupada', true)->count() * 100 / $abiertas->count(),
        ];
    }

    private function kpis(array $actual, ?array $previo): array
    {
        $kpi = fn (string $clave, string $etiqueta, string $icono, string $formato, bool $subirEsBueno = true) => [
            'clave'    => $clave,
            'etiqueta' => $etiqueta,
            'icono'    => $icono,
            'formato'  => $formato,
            'valor'    => round($actual[$clave], 2),
            'delta'    => $previo ? $this->variacion($actual[$clave], $previo[$clave], $formato) : null,
            'bueno'    => $subirEsBueno,
        ];

        return [
            $kpi('ingresos', __('Ingresos netos'), 'bi-cash-coin', 'euros'),
            $kpi('citas', __('Citas'), 'bi-calendar-check', 'numero'),
            $kpi('realizadas', __('Sesiones realizadas'), 'bi-qr-code-scan', 'numero'),
            $kpi('cancelacion', __('Tasa de cancelación'), 'bi-x-circle', 'porcentaje', false),
            $kpi('nuevos', __('Clientes nuevos'), 'bi-person-plus', 'numero'),
            $kpi('activos', __('Clientes activos'), 'bi-people', 'numero'),
            $kpi('ticket', __('Pago medio'), 'bi-receipt', 'euros'),
            $kpi('ocupacion', __('Ocupación de la agenda'), 'bi-calendar-week', 'porcentaje'),
        ];
    }

    /** Variación frente al periodo anterior: % en cifras, puntos en porcentajes; null si no se puede comparar. */
    private function variacion(float $actual, float $previo, string $formato): ?float
    {
        if ($formato === 'porcentaje') {
            return round($actual - $previo, 1);
        }

        return $previo == 0 ? null : round(($actual - $previo) * 100 / $previo, 1);
    }

    /** Estado que se muestra: cancelada, realizada (validada con el QR), confirmada o pendiente. */
    private function estadoDe(Cita $cita): string
    {
        if ($cita->estado === 'cancelada') {
            return 'cancelada';
        }

        return $cita->validada_at ? 'realizada' : $cita->estado;
    }

    // ── Secciones ──────────────────────────────────────────────────

    private function seccionCitas(Collection $citas, Collection $pagos, Collection $servicios, array $cubetas, callable $fechaCita, Carbon $desde, Carbon $hasta): array
    {
        // Evolución por estado
        $serie = [];
        foreach (self::estados() as $estado => $nombre) {
            $serie[$estado] = array_fill_keys(array_keys($cubetas['etiquetas']), 0);
        }
        foreach ($citas as $cita) {
            $clave = $this->claveCubeta($fechaCita($cita), $cubetas['tipo']);
            if (isset($serie[$this->estadoDe($cita)][$clave])) {
                $serie[$this->estadoDe($cita)][$clave]++;
            }
        }

        // Reparto por tipo de servicio
        $porTipo = [];
        foreach (Servicio::TIPOS as $clave => $nombre) {
            $porTipo[] = ['etiqueta' => __($nombre), 'valor' => $citas->filter(fn (Cita $c) => $servicios->get($c->servicio_id)?->tipo === $clave)->count()];
        }

        // Tabla de rendimiento por servicio
        $cobros = $pagos->filter(fn (Pago $p) => in_array($p->estado, ['pagado', 'reembolsado'], true) && $p->pagado_at?->betweenIncluded($desde, $hasta));
        $devoluciones = $pagos->filter(fn (Pago $p) => $p->estado === 'reembolsado' && $p->reembolsado_at?->betweenIncluded($desde, $hasta));
        $tabla = [];
        foreach ($servicios as $servicio) {
            $propias = $citas->where('servicio_id', $servicio->id);
            $ingresos = ($cobros->where('servicio_id', $servicio->id)->sum('importe') - $devoluciones->where('servicio_id', $servicio->id)->sum('importe')) / 100;
            if ($propias->isEmpty() && $ingresos == 0) {
                continue;
            }
            $tabla[] = [
                'titulo'      => $servicio->t('titulo'),
                'tipo'        => __(Servicio::TIPOS[$servicio->tipo] ?? $servicio->tipo),
                'citas'       => $propias->count(),
                'realizadas'  => $propias->filter(fn (Cita $c) => $this->estadoDe($c) === 'realizada')->count(),
                'cancelacion' => $propias->isEmpty() ? 0 : round($propias->where('estado', 'cancelada')->count() * 100 / $propias->count(), 1),
                'ingresos'    => round($ingresos, 2),
            ];
        }
        usort($tabla, fn ($a, $b) => $b['citas'] <=> $a['citas'] ?: $b['ingresos'] <=> $a['ingresos']);

        // Antelación media con la que se reserva (solo citas con día y hora)
        $conHora = $citas->filter(fn (Cita $c) => $c->inicio !== null && $c->inicio->gte($c->created_at));
        $antelacion = $conHora->isEmpty() ? null : round($conHora->avg(fn (Cita $c) => abs($c->created_at->diffInHours($c->inicio))) / 24, 1);

        $mapa = $this->mapaDeCalor($citas);

        return [
            'serie' => [
                'etiquetas' => array_values($cubetas['etiquetas']),
                'estados'   => collect(self::estados())->map(fn ($nombre, $estado) => [
                    'clave' => $estado, 'nombre' => $nombre, 'valores' => array_values($serie[$estado]),
                ])->values()->all(),
            ],
            'estados'    => collect(self::estados())->map(fn ($nombre, $estado) => [
                'clave' => $estado, 'etiqueta' => $nombre, 'valor' => array_sum($serie[$estado]),
            ])->values()->all(),
            'porTipo'    => $porTipo,
            'servicios'  => $tabla,
            'top'        => collect($tabla)->where('citas', '>', 0)->take(8)->map(fn ($s) => ['etiqueta' => $s['titulo'], 'valor' => $s['citas']])->values()->all(),
            'mapa'       => $mapa,
            'antelacion' => $antelacion,
            'horaPico'   => $mapa['pico'],
        ];
    }

    /** Citas por día de la semana y hora, sin contar las canceladas ni las que no tienen hora. */
    private function mapaDeCalor(Collection $citas): array
    {
        $conHora = $citas->filter(fn (Cita $c) => $c->inicio !== null && $c->estado !== 'cancelada');
        $horas = $conHora->map(fn (Cita $c) => $c->inicio->hour);
        $primera = min($horas->min() ?? 9, 9);
        $ultima = max($horas->max() ?? 20, 20);

        $valores = [];
        foreach (Ajuste::DIAS as $dia => $nombre) {
            $valores[$dia] = array_fill($primera, $ultima - $primera + 1, 0);
        }
        foreach ($conHora as $cita) {
            $valores[$cita->inicio->dayOfWeekIso][$cita->inicio->hour]++;
        }

        $pico = null;
        $maximo = 0;
        foreach ($valores as $dia => $fila) {
            foreach ($fila as $hora => $numero) {
                if ($numero > $maximo) {
                    $maximo = $numero;
                    $pico = __(Ajuste::DIAS[$dia]) . ', ' . sprintf('%02d:00', $hora);
                }
            }
        }

        return [
            'dias'    => array_map(fn ($nombre) => __($nombre), array_values(Ajuste::DIAS)),
            'horas'   => array_map(fn ($h) => sprintf('%02d:00', $h), range($primera, $ultima)),
            'valores' => array_map('array_values', array_values($valores)),
            'maximo'  => $maximo,
            'pico'    => $pico,
        ];
    }

    private function seccionIngresos(array $f, Collection $citas, Collection $pagos, Collection $servicios, array $cubetas, Carbon $desde, Carbon $hasta): array
    {
        $vacio = array_fill_keys(array_keys($cubetas['etiquetas']), 0);
        $cobrado = $devuelto = $vacio;
        $porTipo = array_fill_keys(array_keys(Servicio::TIPOS), 0);
        $porServicio = [];
        $total = 0;
        $pagosCobrados = 0;

        foreach ($pagos as $pago) {
            $servicio = $servicios->get($pago->servicio_id);

            if (in_array($pago->estado, ['pagado', 'reembolsado'], true) && $pago->pagado_at?->betweenIncluded($desde, $hasta)) {
                $cobrado[$this->claveCubeta($pago->pagado_at, $cubetas['tipo'])] += $pago->importe;
                $total += $pago->importe;
                $pagosCobrados++;
                $this->sumarServicio($porTipo, $porServicio, $servicio, $pago->importe);
            }
            if ($pago->estado === 'reembolsado' && $pago->reembolsado_at?->betweenIncluded($desde, $hasta)) {
                $devuelto[$this->claveCubeta($pago->reembolsado_at, $cubetas['tipo'])] += $pago->importe;
                $total -= $pago->importe;
                $this->sumarServicio($porTipo, $porServicio, $servicio, -$pago->importe);
            }
        }
        arsort($porServicio);

        // Estado de los pagos creados en el periodo
        $creados = $pagos->filter(fn (Pago $p) => $p->created_at->betweenIncluded($desde, $hasta));
        $nombres = ['pagado' => __('Pagado'), 'pendiente' => __('Pendiente'), 'reembolsado' => __('Reembolsado'), 'cancelado' => __('Cancelado')];

        // Lo que se ha dejado de cobrar por los descuentos de fidelidad
        $conDescuento = $citas->filter(fn (Cita $c) => $c->descuento > 0 && $c->estado !== 'cancelada' && $c->precio_final);
        $descontado = $conDescuento->sum(fn (Cita $c) => Servicio::importeEnCentimos($c->precio_final) * $c->descuento / (100 - $c->descuento)) / 100;

        // Bonos de yoga vendidos en el periodo
        $bonos = Bono::query()
            ->whereBetween('created_at', [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')])
            ->where('estado', '!=', 'pendiente')
            ->when($f['servicio'], fn ($q, $id) => $q->where('servicio_id', $id))
            ->when($f['tipo'], fn ($q, $tipo) => $q->whereHas('servicio', fn ($s) => $s->where('tipo', $tipo)))
            ->when($f['sexo'] || $f['objetivo'], fn ($q) => $q->whereHas('user', fn ($u) => $this->filtrarPerfil($u, $f)))
            ->when($f['buscar'], fn ($q, $buscar) => $q->whereHas('user', fn ($u) => $this->buscarCliente($u, $buscar)))
            ->get(['id', 'estado', 'sesiones_totales', 'sesiones_usadas']);
        $activos = $bonos->where('estado', 'activo');

        return [
            'serie' => [
                'etiquetas' => array_values($cubetas['etiquetas']),
                'cobrado'   => array_map(fn ($v) => $v / 100, array_values($cobrado)),
                'devuelto'  => array_map(fn ($v) => $v / 100, array_values($devuelto)),
            ],
            'porTipo'     => collect(Servicio::TIPOS)->map(fn ($nombre, $clave) => ['etiqueta' => __($nombre), 'valor' => $porTipo[$clave] / 100])->values()->all(),
            'porServicio' => collect($porServicio)->filter(fn ($v) => $v > 0)->take(8)->map(fn ($v, $titulo) => ['etiqueta' => $titulo, 'valor' => $v / 100])->values()->all(),
            'estados'     => collect($nombres)->map(fn ($nombre, $estado) => ['etiqueta' => $nombre, 'valor' => $creados->where('estado', $estado)->count()])->values()->all(),
            'cifras'      => [
                'cobrado'     => array_sum($cobrado) / 100,
                'devuelto'    => array_sum($devuelto) / 100,
                'pagos'       => $pagosCobrados,
                'descuentos'  => round($descontado, 2),
                'conDescuento' => $conDescuento->count(),
            ],
            'bonos'       => [
                'vendidos'  => $bonos->count(),
                'activos'   => $activos->count(),
                'cancelados' => $bonos->where('estado', 'cancelado')->count(),
                'sesiones'  => (int) $activos->sum('sesiones_totales'),
                'usadas'    => (int) $activos->sum('sesiones_usadas'),
            ],
        ];
    }

    private function sumarServicio(array &$porTipo, array &$porServicio, ?Servicio $servicio, int $importe): void
    {
        if (! $servicio) {
            return;
        }
        $porTipo[$servicio->tipo] = ($porTipo[$servicio->tipo] ?? 0) + $importe;
        $titulo = $servicio->t('titulo');
        $porServicio[$titulo] = ($porServicio[$titulo] ?? 0) + $importe;
    }

    private function seccionClientes(Collection $citas, Collection $pagos, Collection $clientes, array $cubetas, Carbon $desde, Carbon $hasta): array
    {
        $altas = $clientes->filter(fn (User $u) => $u->created_at?->betweenIncluded($desde, $hasta));

        $serie = array_fill_keys(array_keys($cubetas['etiquetas']), 0);
        foreach ($altas as $cliente) {
            $serie[$this->claveCubeta($cliente->created_at, $cubetas['tipo'])]++;
        }

        // Clientes del periodo: los que se han dado de alta o tienen alguna cita en él
        $citasPorCliente = $citas->where('estado', '!=', 'cancelada')->whereNotNull('user_id')->countBy('user_id');
        $grupo = $clientes->filter(fn (User $u) => isset($citasPorCliente[$u->id]) || $altas->contains('id', $u->id));

        $reparto = function (string $campo, array $opciones) use ($grupo) {
            $filas = [];
            foreach ($opciones as $clave => $nombre) {
                $filas[] = ['etiqueta' => __($nombre), 'valor' => $grupo->where($campo, $clave)->count()];
            }
            $sinDato = $grupo->filter(fn (User $u) => ! array_key_exists((string) $u->$campo, $opciones))->count();
            if ($sinDato) {
                $filas[] = ['etiqueta' => __('Sin responder'), 'valor' => $sinDato];
            }

            return $filas;
        };

        // Niveles de fidelidad de mayor a menor
        $niveles = [];
        foreach (User::NIVELES as $clave => [$nombre]) {
            $niveles[$clave] = ['etiqueta' => $nombre, 'valor' => 0];
        }
        $niveles['ninguno'] = ['etiqueta' => __('Sin nivel'), 'valor' => 0];
        foreach ($grupo as $cliente) {
            $niveles[$cliente->nivel($cliente->sesiones_count)['clave'] ?? 'ninguno']['valor']++;
        }

        // Los clientes con más citas en el periodo y lo que han pagado en él
        $gasto = $pagos->filter(fn (Pago $p) => $p->estado === 'pagado' && $p->pagado_at?->betweenIncluded($desde, $hasta))->groupBy('user_id')->map->sum('importe');
        $top = $citasPorCliente->sortDesc()
            ->filter(fn ($numero, $id) => $clientes->contains('id', $id))
            ->take(10)
            ->map(function ($numero, $id) use ($clientes, $gasto) {
                $cliente = $clientes->firstWhere('id', $id);

                return [
                    'nombre' => $cliente->name,
                    'url'    => route('admin.clientes.show', $id),
                    'citas'  => $numero,
                    'gasto'  => ($gasto[$id] ?? 0) / 100,
                    'nivel'  => $cliente->nivel($cliente->sesiones_count)['nombre'] ?? '—',
                ];
            })->values()->all();

        $activos = $citasPorCliente->count();

        return [
            'serie'      => ['etiquetas' => array_values($cubetas['etiquetas']), 'valores' => array_values($serie)],
            'total'      => $grupo->count(),
            'sexo'       => $reparto('sexo', User::SEXOS),
            'objetivo'   => $reparto('objetivo', User::OBJETIVOS),
            'frecuencia' => $reparto('frecuencia', User::FRECUENCIAS),
            'idioma'     => $reparto('idioma', Ajuste::IDIOMAS),
            'niveles'    => array_values($niveles),
            'origen'     => [
                ['etiqueta' => __('Correo electrónico'), 'valor' => $grupo->whereNull('google_id')->count()],
                ['etiqueta' => 'Google', 'valor' => $grupo->whereNotNull('google_id')->count()],
            ],
            'top'        => $top,
            'cifras'     => [
                'recurrentes'  => $activos ? round($citasPorCliente->filter(fn ($n) => $n >= 2)->count() * 100 / $activos, 1) : 0,
                'citasCliente' => $activos ? round($citasPorCliente->sum() / $activos, 1) : 0,
                'cuestionario' => $grupo->isEmpty() ? 0 : round($grupo->whereNotNull('perfil_completado_at')->count() * 100 / $grupo->count(), 1),
            ],
        ];
    }

    private function seccionAgenda(array $f, Collection $citas, Collection $franjas, Carbon $desde, Carbon $hasta): array
    {
        $delPeriodo = $franjas->filter(fn (Franja $franja) => $franja->inicio->betweenIncluded($desde, $hasta));
        $abiertas = $delPeriodo->where('bloqueada', false);
        $ocupadas = $abiertas->where('ocupada', true)->count();

        // Ocupación de cada día de la semana (de las horas que estaban abiertas)
        $porDia = [];
        foreach (Ajuste::DIAS as $dia => $nombre) {
            $delDia = $abiertas->filter(fn (Franja $franja) => $franja->inicio->dayOfWeekIso === $dia);
            $porDia[] = [
                'etiqueta' => __($nombre),
                'valor'    => $delDia->isEmpty() ? 0 : round($delDia->where('ocupada', true)->count() * 100 / $delDia->count(), 1),
            ];
        }

        // Asistencia: de las citas ya pasadas, cuántas se validaron con el QR
        $realizadas = $citas->filter(fn (Cita $c) => $this->estadoDe($c) === 'realizada')->count();
        $sinValidar = $citas->filter(fn (Cita $c) => $this->estadoDe($c) === 'confirmada' && $c->inicio?->isPast())->count();

        $solicitudes = $this->solicitudes($f, $desde, $hasta);

        return [
            'franjas' => [
                ['etiqueta' => __('Ocupadas'), 'valor' => $ocupadas],
                ['etiqueta' => __('Libres'), 'valor' => $abiertas->count() - $ocupadas],
                ['etiqueta' => __('Bloqueadas'), 'valor' => $delPeriodo->where('bloqueada', true)->count()],
            ],
            'porDia'      => $porDia,
            'solicitudes' => [
                ['etiqueta' => __('Aprobadas'), 'valor' => $solicitudes['aprobada'] ?? 0],
                ['etiqueta' => __('Rechazadas'), 'valor' => $solicitudes['rechazada'] ?? 0],
                ['etiqueta' => __('Pendientes'), 'valor' => $solicitudes['pendiente'] ?? 0],
            ],
            'cifras'      => [
                'realizadas' => $realizadas,
                'sinValidar' => $sinValidar,
                'asistencia' => $realizadas + $sinValidar ? round($realizadas * 100 / ($realizadas + $sinValidar), 1) : 0,
                'abiertas'   => $abiertas->count(),
            ],
        ];
    }

    private function solicitudes(array $f, Carbon $desde, Carbon $hasta): array
    {
        return SolicitudCambio::query()
            ->whereBetween('created_at', [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')])
            ->whereHas('cita', fn ($q) => $this->filtrarCitas($q, $f))
            ->pluck('estado')
            ->countBy()
            ->all();
    }

    // ── Situación actual (no depende de los filtros) ───────────────

    public function ahora(): array
    {
        $franjas = Franja::query()
            ->where('bloqueada', false)
            ->whereBetween('inicio', [now(), now()->addDays(30)])
            ->withExists('ocupacion as ocupada')
            ->get(['id']);

        return [
            'citasPendientes'   => Cita::where('estado', 'pendiente')->count(),
            'cambiosPendientes' => SolicitudCambio::where('estado', 'pendiente')->count(),
            'proximasSesiones'  => Cita::where('estado', 'confirmada')->whereNull('validada_at')->whereBetween('inicio', [now(), now()->addDays(7)])->count(),
            'ocupacionProxima'  => $franjas->isEmpty() ? null : (int) round($franjas->where('ocupada', true)->count() * 100 / $franjas->count()),
            'totalClientes'     => User::where('is_admin', false)->count(),
            'clientesSinPerfil' => User::where('is_admin', false)->whereNull('perfil_completado_at')->count(),
        ];
    }
}
