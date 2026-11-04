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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La administradora edita y elimina clientes. */
class ClientesAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $cliente;
    private Servicio $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->cliente = User::factory()->create(['name' => 'Ana López', 'email' => 'ana@example.com']);
        $this->servicio = Servicio::create(['tipo' => 'masajes', 'titulo' => 'Thai Fusión', 'descripcion' => 'x', 'duracion' => '60 min', 'precio' => '90 €', 'orden' => 1]);
    }

    private function cita(array $datos = []): Cita
    {
        return Cita::create($datos + [
            'user_id' => $this->cliente->id, 'servicio_id' => $this->servicio->id, 'nombre' => 'Ana López', 'telefono' => '600111222',
            'estado' => 'confirmada', 'inicio' => now()->addDays(3), 'fin' => now()->addDays(3)->addHour(),
        ]);
    }

    private function datosValidos(array $cambios = []): array
    {
        return $cambios + ['name' => 'Ana María', 'email' => 'ana@example.com', 'telefono' => '699', 'sexo' => 'femenino', 'objetivo' => 'dolor', 'frecuencia' => 'semanal', 'idioma' => 'en'];
    }

    public function test_solo_el_administrador_puede_editar_y_eliminar(): void
    {
        $otro = User::factory()->create();

        $this->actingAs($otro)->get(route('admin.clientes.edit', $this->cliente))->assertForbidden();
        $this->actingAs($otro)->put(route('admin.clientes.update', $this->cliente), $this->datosValidos())->assertForbidden();
        $this->actingAs($otro)->delete(route('admin.clientes.destroy', $this->cliente))->assertForbidden();

        $this->assertSame('Ana López', $this->cliente->fresh()->name);
    }

    public function test_el_admin_no_se_puede_editar_ni_eliminar_desde_clientes(): void
    {
        $this->actingAs($this->admin)->get(route('admin.clientes.edit', $this->admin))->assertNotFound();
        $this->actingAs($this->admin)->put(route('admin.clientes.update', $this->admin), $this->datosValidos())->assertNotFound();
        $this->actingAs($this->admin)->delete(route('admin.clientes.destroy', $this->admin))->assertNotFound();

        $this->assertNotNull($this->admin->fresh());
    }

    public function test_la_tabla_muestra_iconos_y_leyenda_sin_nivel_ni_sexo(): void
    {
        $this->cliente->update(['objetivo' => 'dolor', 'frecuencia' => 'semanal', 'sexo' => 'femenino']);

        $this->actingAs($this->admin)->get(route('admin.clientes.index'))
            ->assertOk()
            ->assertSee('bi-bandaid')
            ->assertSee('bi-4-circle')
            ->assertSee('Mejora del rendimiento deportivo')
            ->assertSee('Cada dos semanas')
            ->assertDontSee('<th>Nivel</th>', false)
            ->assertDontSee('<th>Sexo</th>', false)
            ->assertDontSee('>Femenino<', false);
    }

    public function test_la_busqueda_no_distingue_mayusculas(): void
    {
        User::factory()->create(['name' => 'Luis Pérez']);

        $this->actingAs($this->admin)->get(route('admin.clientes.index', ['buscar' => 'ANA L']))
            ->assertOk()
            ->assertSee('Ana López')
            ->assertDontSee('Luis Pérez');
    }

    public function test_el_admin_edita_los_datos_del_cliente(): void
    {
        $this->actingAs($this->admin)->get(route('admin.clientes.edit', $this->cliente))->assertOk()->assertSee('Ana López');

        $this->actingAs($this->admin)->put(route('admin.clientes.update', $this->cliente), $this->datosValidos())
            ->assertRedirect(route('admin.clientes.show', $this->cliente));

        $cliente = $this->cliente->fresh();
        $this->assertSame('Ana María', $cliente->name);
        $this->assertSame('699', $cliente->telefono);
        $this->assertSame('en', $cliente->idioma);
        $this->assertTrue($cliente->perfilCompleto());
    }

    public function test_cambiar_el_correo_quita_la_verificacion_y_no_puede_estar_repetido(): void
    {
        $otro = User::factory()->create(['email' => 'otro@example.com']);

        $this->actingAs($this->admin)->put(route('admin.clientes.update', $this->cliente), $this->datosValidos(['email' => 'otro@example.com']))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->admin)->put(route('admin.clientes.update', $this->cliente), $this->datosValidos(['email' => 'nueva@example.com']))
            ->assertSessionHasNoErrors();

        $this->assertSame('nueva@example.com', $this->cliente->fresh()->email);
        $this->assertNull($this->cliente->fresh()->email_verified_at);
        $this->assertNotNull($otro->fresh()->email_verified_at);
    }

    public function test_el_formulario_no_permite_hacerlo_administrador_ni_cambiar_la_contrasena(): void
    {
        $clave = $this->cliente->password;

        $this->actingAs($this->admin)->put(route('admin.clientes.update', $this->cliente), $this->datosValidos(['is_admin' => true, 'password' => 'nueva-clave']));

        $this->assertFalse($this->cliente->fresh()->is_admin);
        $this->assertSame($clave, $this->cliente->fresh()->password);
    }

    public function test_quitar_una_respuesta_deja_el_cuestionario_sin_responder(): void
    {
        $this->cliente->update(['sexo' => 'femenino', 'objetivo' => 'dolor', 'frecuencia' => 'semanal', 'perfil_completado_at' => now()]);

        $this->actingAs($this->admin)->put(route('admin.clientes.update', $this->cliente), $this->datosValidos(['objetivo' => '']))
            ->assertSessionHasNoErrors();

        $this->assertNull($this->cliente->fresh()->objetivo);
        $this->assertFalse($this->cliente->fresh()->perfilCompleto());
    }

    public function test_no_se_elimina_si_tiene_una_cita_futura(): void
    {
        $cita = $this->cita();

        $this->actingAs($this->admin)->delete(route('admin.clientes.destroy', $this->cliente))
            ->assertRedirect(route('admin.clientes.show', $this->cliente))
            ->assertSessionHas('error');

        $this->assertNotNull($this->cliente->fresh());
        $this->assertSame($this->cliente->id, $cita->fresh()->user_id);
    }

    public function test_no_se_elimina_si_tiene_una_solicitud_de_curso_o_un_cambio_pendiente(): void
    {
        $curso = $this->cita(['estado' => 'pendiente', 'inicio' => null, 'fin' => null]);
        $this->actingAs($this->admin)->delete(route('admin.clientes.destroy', $this->cliente))->assertSessionHas('error');
        $curso->delete();

        $pasada = $this->cita(['inicio' => now()->subDays(3), 'fin' => now()->subDays(3)->addHour()]);
        SolicitudCambio::create(['cita_id' => $pasada->id, 'inicio' => now()->addDays(2), 'fin' => now()->addDays(2)->addHour(), 'estado' => 'pendiente']);
        $this->actingAs($this->admin)->delete(route('admin.clientes.destroy', $this->cliente))->assertSessionHas('error');

        $this->assertNotNull($this->cliente->fresh());
    }

    public function test_al_eliminarlo_se_borra_la_cuenta_y_se_conserva_el_historial_anonimo(): void
    {
        $realizada = $this->cita(['inicio' => now()->subDays(3), 'fin' => now()->subDays(3)->addHour(), 'validada_at' => now()->subDays(3), 'sexo' => 'femenino', 'respuesta_2' => 'dolor', 'respuesta_3' => 'semanal', 'notas' => 'Lesión de rodilla', 'precio_final' => '90 €']);
        $cancelada = $this->cita(['estado' => 'cancelada']);
        $pago = Pago::create(['user_id' => $this->cliente->id, 'cita_id' => $realizada->id, 'concepto' => 'x', 'importe' => 9000, 'estado' => 'pagado', 'pagado_at' => now()->subDays(4)]);
        $bono = Bono::create(['user_id' => $this->cliente->id, 'servicio_id' => $this->servicio->id, 'sesiones_totales' => 8, 'estado' => 'activo']);

        $this->actingAs($this->admin)->delete(route('admin.clientes.destroy', $this->cliente))
            ->assertRedirect(route('admin.clientes.index'))
            ->assertSessionHas('success');

        $this->assertNull(User::find($this->cliente->id));
        $this->assertNull(Bono::find($bono->id));

        // Sin datos personales…
        $anonima = $realizada->fresh();
        $this->assertNull($anonima->user_id);
        $this->assertSame(Cita::NOMBRE_ANONIMO, $anonima->nombre);
        $this->assertSame('', $anonima->telefono);
        $this->assertNull($anonima->sexo);
        $this->assertNull($anonima->respuesta_2);
        $this->assertNull($anonima->respuesta_3);
        $this->assertNull($anonima->notas);

        // …pero con lo que necesitan el historial y las estadísticas
        $this->assertSame($this->servicio->id, $anonima->servicio_id);
        $this->assertSame('90 €', $anonima->precio_final);
        $this->assertNotNull($anonima->validada_at);
        $this->assertSame('cancelada', $cancelada->fresh()->estado);
        $this->assertSame(Cita::NOMBRE_ANONIMO, $cancelada->fresh()->nombre);

        $this->assertNull($pago->fresh()->user_id);
        $this->assertSame(9000, $pago->fresh()->importe);
    }

    public function test_eliminar_a_un_cliente_no_toca_las_citas_de_otros(): void
    {
        $otro = User::factory()->create(['name' => 'Luis Pérez']);
        $ajena = $this->cita(['user_id' => $otro->id, 'nombre' => 'Luis Pérez', 'telefono' => '611', 'estado' => 'cancelada']);

        $this->actingAs($this->admin)->delete(route('admin.clientes.destroy', $this->cliente))->assertSessionHas('success');

        $this->assertSame('Luis Pérez', $ajena->fresh()->nombre);
        $this->assertSame('611', $ajena->fresh()->telefono);
    }

    public function test_el_cliente_que_borra_su_cuenta_tambien_queda_anonimizado(): void
    {
        $this->cliente->update(['password' => 'clave-de-prueba']);
        $cita = $this->cita(['estado' => 'cancelada', 'notas' => 'Dato personal']);

        $this->actingAs($this->cliente)->delete(route('profile.destroy'), ['password' => 'clave-de-prueba'])->assertRedirect('/');

        $this->assertNull(User::find($this->cliente->id));
        $this->assertSame(Cita::NOMBRE_ANONIMO, $cita->fresh()->nombre);
        $this->assertNull($cita->fresh()->notas);
    }

    public function test_la_agenda_funciona_con_citas_de_un_cliente_sin_cuenta(): void
    {
        $inicio = now()->startOfMonth()->addDays(14)->setTime(10, 0);
        $cita = $this->cita(['user_id' => null, 'inicio' => $inicio, 'fin' => $inicio->copy()->addHour()]);
        $franja = Franja::create(['inicio' => $inicio]);
        Ocupacion::create(['franja_id' => $franja->id, 'cita_id' => $cita->id]);
        SolicitudCambio::create(['cita_id' => $cita->id, 'inicio' => $inicio->copy()->addDay(), 'fin' => $inicio->copy()->addDay()->addHour(), 'estado' => 'pendiente']);

        $this->actingAs($this->admin)->get(route('admin.agenda', ['mes' => $inicio->format('Y-m')]))
            ->assertOk()
            ->assertSee('Ana López')
            ->assertSee('hora-detalle', false);
    }
}
