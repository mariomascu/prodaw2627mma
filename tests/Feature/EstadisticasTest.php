<?php

namespace Tests\Feature;

use App\Models\Bono;
use App\Models\Cita;
use App\Models\Franja;
use App\Models\Ocupacion;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\SolicitudCambio;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Estadísticas del panel: acceso, cifras y filtros. */
class EstadisticasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Servicio $masaje;
    private Servicio $yoga;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-06-15 12:00:00');
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->masaje = Servicio::create(['tipo' => 'masajes', 'titulo' => 'Thai Fusión', 'descripcion' => 'x', 'duracion' => '60 min', 'precio' => '90 €', 'orden' => 1]);
        $this->yoga = Servicio::create(['tipo' => 'yoga', 'titulo' => 'Yoga suave', 'descripcion' => 'x', 'duracion' => '8 sesiones/mes', 'precio' => '160 €/mes', 'orden' => 2]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function cita(User $user, Servicio $servicio, string $inicio, array $datos = []): Cita
    {
        $cita = Cita::create($datos + [
            'user_id' => $user->id, 'servicio_id' => $servicio->id, 'nombre' => $user->name, 'telefono' => '600111222',
            'estado' => 'confirmada', 'inicio' => $inicio, 'fin' => Carbon::parse($inicio)->addHour(),
        ]);
        $cita->forceFill(['created_at' => Carbon::parse($inicio)->subDays(3)])->save();

        return $cita;
    }

    private function datos(array $filtros = []): array
    {
        return $this->actingAs($this->admin)->getJson(route('admin.estadisticas', $filtros))->assertOk()->json();
    }

    private function kpi(array $datos, string $clave): array
    {
        return collect($datos['kpis'])->firstWhere('clave', $clave);
    }

    public function test_solo_el_administrador_puede_ver_las_estadisticas(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->getJson(route('admin.estadisticas'))->assertUnauthorized();

        $cliente = User::factory()->create();
        $this->actingAs($cliente)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($cliente)->getJson(route('admin.estadisticas'))->assertForbidden();
    }

    public function test_el_panel_se_muestra_aunque_no_haya_datos(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Quitar filtros')
            ->assertSee('Evolución de las citas');

        foreach (array_keys(\App\Services\Estadisticas::periodos()) as $periodo) {
            $datos = $this->datos(['periodo' => $periodo]);
            $this->assertSame(0, $datos['kpis'][1]['valor'], $periodo);
        }
    }

    public function test_cuenta_las_citas_por_estado_y_la_tasa_de_cancelacion(): void
    {
        $ana = User::factory()->create();
        $this->cita($ana, $this->masaje, '2026-06-10 10:00:00', ['validada_at' => '2026-06-10 11:00:00']);
        $this->cita($ana, $this->masaje, '2026-06-11 10:00:00');
        $this->cita($ana, $this->yoga, '2026-06-12 10:00:00', ['estado' => 'cancelada']);
        $this->cita($ana, $this->yoga, '2026-06-13 10:00:00', ['estado' => 'pendiente']);
        $this->cita($ana, $this->masaje, '2026-01-10 10:00:00');   // fuera del periodo

        $datos = $this->datos();

        $this->assertEquals(4, $this->kpi($datos, 'citas')['valor']);
        $this->assertEquals(1, $this->kpi($datos, 'realizadas')['valor']);
        $this->assertEquals(25, $this->kpi($datos, 'cancelacion')['valor']);
        $this->assertEquals(1, $this->kpi($datos, 'activos')['valor']);
        $this->assertSame(
            ['pendiente' => 1, 'confirmada' => 1, 'realizada' => 1, 'cancelada' => 1],
            collect($datos['citas']['estados'])->pluck('valor', 'clave')->all()
        );
    }

    public function test_los_ingresos_netos_restan_las_devoluciones_y_no_cuentan_lo_pendiente(): void
    {
        $ana = User::factory()->create();
        $cita = $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');
        $this->pago($ana, $cita, 9000, 'pagado', '2026-06-10 09:00:00');
        $this->pago($ana, $cita, 5000, 'reembolsado', '2026-06-11 09:00:00', '2026-06-12 09:00:00');
        $this->pago($ana, $cita, 7000, 'pendiente');

        $datos = $this->datos();

        $this->assertEquals(90, $this->kpi($datos, 'ingresos')['valor']);
        $this->assertEquals(70, $this->kpi($datos, 'ticket')['valor']);
        $this->assertEquals(140, $datos['ingresos']['cifras']['cobrado']);
        $this->assertEquals(50, $datos['ingresos']['cifras']['devuelto']);
        $this->assertEquals(2, $datos['ingresos']['cifras']['pagos']);
        $this->assertSame('Thai Fusión', $datos['ingresos']['porServicio'][0]['etiqueta']);
    }

    private function pago(User $user, ?Cita $cita, int $importe, string $estado, ?string $pagado = null, ?string $reembolsado = null, ?Bono $bono = null): Pago
    {
        return Pago::create([
            'user_id' => $user->id, 'cita_id' => $cita?->id, 'bono_id' => $bono?->id, 'concepto' => 'x', 'importe' => $importe,
            'estado' => $estado, 'pagado_at' => $pagado, 'reembolsado_at' => $reembolsado,
        ]);
    }

    public function test_compara_con_el_periodo_anterior(): void
    {
        $ana = User::factory()->create();
        $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');
        $this->cita($ana, $this->masaje, '2026-06-11 10:00:00');
        $this->cita($ana, $this->masaje, '2026-05-01 10:00:00');   // en los 30 días anteriores

        $this->assertEquals(100, $this->kpi($this->datos(), 'citas')['delta']);
        $this->assertNull($this->kpi($this->datos(['periodo' => 'todo']), 'citas')['delta']);
    }

    public function test_filtra_por_tipo_servicio_y_estado(): void
    {
        $ana = User::factory()->create();
        $masaje = $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');
        $yoga = $this->cita($ana, $this->yoga, '2026-06-11 10:00:00', ['validada_at' => '2026-06-11 11:00:00']);
        $this->pago($ana, $masaje, 9000, 'pagado', '2026-06-10 09:00:00');
        $this->pago($ana, $yoga, 2000, 'pagado', '2026-06-11 09:00:00');

        $datos = $this->datos(['tipo' => 'yoga']);
        $this->assertEquals(1, $this->kpi($datos, 'citas')['valor']);
        $this->assertEquals(20, $this->kpi($datos, 'ingresos')['valor']);

        $datos = $this->datos(['servicio' => $this->masaje->id]);
        $this->assertEquals(1, $this->kpi($datos, 'citas')['valor']);
        $this->assertEquals(90, $this->kpi($datos, 'ingresos')['valor']);

        $this->assertEquals(1, $this->kpi($this->datos(['estado' => 'realizada']), 'citas')['valor']);
        $this->assertEquals(1, $this->kpi($this->datos(['estado' => 'confirmada']), 'citas')['valor']);
        $this->assertEquals(0, $this->kpi($this->datos(['estado' => 'cancelada']), 'citas')['valor']);
    }

    public function test_filtra_por_cliente_sexo_y_objetivo(): void
    {
        $ana = User::factory()->create(['name' => 'Ana López', 'sexo' => 'femenino', 'objetivo' => 'dolor']);
        $luis = User::factory()->create(['name' => 'Luis Pérez', 'sexo' => 'masculino', 'objetivo' => 'relajacion']);
        $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');
        $this->cita($luis, $this->masaje, '2026-06-11 10:00:00');
        $this->cita($luis, $this->masaje, '2026-06-12 10:00:00');

        $this->assertEquals(1, $this->kpi($this->datos(['buscar' => 'ANA lóp']), 'citas')['valor']);
        $this->assertEquals(2, $this->kpi($this->datos(['sexo' => 'masculino']), 'citas')['valor']);
        $this->assertEquals(1, $this->kpi($this->datos(['objetivo' => 'dolor']), 'citas')['valor']);
        $this->assertEquals(1, $this->kpi($this->datos(['buscar' => 'Luis']), 'activos')['valor']);
    }

    public function test_filtra_por_fechas_y_por_fecha_de_reserva_o_de_cita(): void
    {
        $ana = User::factory()->create();
        // Reservada el 7 de junio para una sesión del 10 de junio
        $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');

        $rango = fn (string $desde, string $hasta, string $fecha) => $this->kpi($this->datos(compact('desde', 'hasta', 'fecha') + ['periodo' => 'rango']), 'citas')['valor'];

        $this->assertEquals(1, $rango('2026-06-09', '2026-06-11', 'cita'));
        $this->assertEquals(0, $rango('2026-06-09', '2026-06-11', 'reserva'));
        $this->assertEquals(1, $rango('2026-06-06', '2026-06-08', 'reserva'));
        // Con las fechas al revés se entiende lo mismo
        $this->assertEquals(1, $rango('2026-06-11', '2026-06-09', 'cita'));
    }

    public function test_los_filtros_no_validos_se_ignoran(): void
    {
        $ana = User::factory()->create();
        $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');

        foreach ([
            ['periodo' => 'nada'], ['tipo' => 'nada'], ['estado' => "x' OR 1=1"], ['sexo' => 'nada'], ['servicio' => 'abc'],
            ['periodo' => ['a']], ['tipo' => ['a']], ['buscar' => ['a']],
            ['periodo' => 'rango', 'desde' => '2026-13-45', 'hasta' => 'mañana'],
        ] as $filtros) {
            $this->assertEquals(1, $this->kpi($this->datos($filtros), 'citas')['valor'], json_encode($filtros));
        }
    }

    public function test_agrupa_la_grafica_segun_lo_largo_del_periodo(): void
    {
        $this->assertCount(30, $this->datos()['citas']['serie']['etiquetas']);
        $this->assertCount(7, $this->datos(['periodo' => '7d'])['citas']['serie']['etiquetas']);
        $this->assertCount(14, $this->datos(['periodo' => '90d'])['citas']['serie']['etiquetas']);
        $this->assertCount(13, $this->datos(['periodo' => '12m'])['citas']['serie']['etiquetas']);
    }

    public function test_mapa_de_calor_ignora_las_canceladas(): void
    {
        $ana = User::factory()->create();
        $this->cita($ana, $this->masaje, '2026-06-10 18:00:00');   // miércoles
        $this->cita($ana, $this->masaje, '2026-06-03 18:00:00');   // miércoles
        $this->cita($ana, $this->masaje, '2026-06-09 10:00:00', ['estado' => 'cancelada']);

        $mapa = $this->datos()['citas']['mapa'];

        $this->assertSame(2, $mapa['maximo']);
        $this->assertSame('Miércoles, 18:00', $mapa['pico']);
        $this->assertSame(2, $mapa['valores'][2][array_search('18:00', $mapa['horas'])]);
    }

    public function test_agenda_y_solicitudes(): void
    {
        $ana = User::factory()->create();
        $cita = $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');
        $ocupada = Franja::create(['inicio' => '2026-06-10 10:00:00']);
        Franja::create(['inicio' => '2026-06-10 11:00:00']);
        Franja::create(['inicio' => '2026-06-10 12:00:00']);
        Franja::create(['inicio' => '2026-06-10 13:00:00']);
        Franja::create(['inicio' => '2026-06-10 16:00:00', 'bloqueada' => true]);
        Ocupacion::create(['franja_id' => $ocupada->id, 'cita_id' => $cita->id]);
        SolicitudCambio::create(['cita_id' => $cita->id, 'inicio' => '2026-06-20 10:00:00', 'fin' => '2026-06-20 11:00:00', 'estado' => 'aprobada']);

        $datos = $this->datos();

        $this->assertEquals(25, $this->kpi($datos, 'ocupacion')['valor']);
        $this->assertSame([1, 3, 1], array_column($datos['agenda']['franjas'], 'valor'));
        $this->assertSame([1, 0, 0], array_column($datos['agenda']['solicitudes'], 'valor'));
        $this->assertEquals(1, $datos['agenda']['cifras']['sinValidar']);
    }

    public function test_clientes_top_y_bonos(): void
    {
        $ana = User::factory()->create(['name' => 'Ana López', 'sexo' => 'femenino', 'created_at' => '2026-06-01 10:00:00']);
        User::factory()->create(['name' => 'Fuera', 'created_at' => '2025-01-01 10:00:00']);
        $cita = $this->cita($ana, $this->yoga, '2026-06-10 10:00:00');
        $this->cita($ana, $this->yoga, '2026-06-11 10:00:00');
        $this->pago($ana, $cita, 2000, 'pagado', '2026-06-10 09:00:00');

        $bono = Bono::create(['user_id' => $ana->id, 'servicio_id' => $this->yoga->id, 'sesiones_totales' => 8, 'sesiones_usadas' => 3, 'estado' => 'activo']);
        Bono::create(['user_id' => $ana->id, 'servicio_id' => $this->yoga->id, 'sesiones_totales' => 8, 'estado' => 'pendiente']);
        $this->pago($ana, null, 16000, 'pagado', '2026-06-02 09:00:00', null, $bono);

        $datos = $this->datos();

        $this->assertEquals(1, $this->kpi($datos, 'nuevos')['valor']);
        $this->assertSame(1, $datos['clientes']['total']);
        $this->assertEquals(100, $datos['clientes']['cifras']['recurrentes']);
        $this->assertSame('Ana López', $datos['clientes']['top'][0]['nombre']);
        $this->assertEquals(180, $datos['clientes']['top'][0]['gasto']);
        $this->assertSame(['vendidos' => 1, 'activos' => 1, 'cancelados' => 0, 'sesiones' => 8, 'usadas' => 3], $datos['ingresos']['bonos']);
        // El bono cuenta como ingreso del servicio de yoga
        $this->assertEquals(180, collect($datos['ingresos']['porTipo'])->firstWhere('etiqueta', 'Yoga')['valor']);
    }

    public function test_no_expone_datos_sensibles_de_las_citas(): void
    {
        $ana = User::factory()->create();
        $cita = $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');

        $this->actingAs($this->admin)->getJson(route('admin.estadisticas'))
            ->assertDontSee($cita->codigo)
            ->assertDontSee($ana->email);
    }

    public function test_los_textos_de_la_base_de_datos_van_escapados_en_la_pagina(): void
    {
        $ana = User::factory()->create(['name' => '</script><script>alert(1)</script>']);
        $this->cita($ana, $this->masaje, '2026-06-10 10:00:00');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('</script><script>alert(1)', false);
    }
}
