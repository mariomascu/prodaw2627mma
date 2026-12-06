<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Portada nueva (slider y aviso de cursos) y derechos RGPD del cliente:
 * consentimiento al registrarse, descarga de sus datos y baja de la cuenta.
 */
class PrivacidadYPortadaTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(string $tipo = 'masajes'): Servicio
    {
        return Servicio::create(['tipo' => $tipo, 'titulo' => "Servicio de $tipo", 'descripcion' => 'x', 'duracion' => '60 min', 'precio' => '70 €', 'orden' => 1]);
    }

    // ── Portada ──

    public function test_la_portada_tiene_el_slider_accesible_y_el_aviso_de_cursos(): void
    {
        $this->servicio();

        $this->get('/')->assertOk()
            ->assertSee('data-hero-slider', false)
            ->assertSee('Pausar el carrusel')                       // WCAG 2.2.2: se puede parar
            ->assertSee('Masaje Thai Fusión')
            ->assertSee('Servicio de masajes')                     // masajes de la base de datos
            ->assertSee('id="cursos"', false)
            ->assertSee('Plazas sujetas a admisión y a un grupo mínimo')
            ->assertSee('Saltar al contenido');
    }

    public function test_la_portada_explica_los_niveles_y_marca_el_del_cliente(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="titulo-fidelidad"', false)
            ->assertSee('−10', false)->assertSee('−15', false)->assertSee('−20', false)
            ->assertDontSee('aria-current="step"', false);

        // Cliente con 12 sesiones: nivel Bronze marcado en la escala
        $cliente = User::factory()->create();
        $servicio = $this->servicio();
        for ($i = 0; $i < 12; $i++) {
            Cita::create(['user_id' => $cliente->id, 'servicio_id' => $servicio->id, 'nombre' => 'x', 'telefono' => '6', 'estado' => 'confirmada']);
        }

        $this->actingAs($cliente)->get('/')
            ->assertSee('escala-bronze es-actual', false)
            ->assertSee('Has reservado 12 sesiones.');
    }

    public function test_la_solicitud_de_un_curso_muestra_el_aviso_de_admision(): void
    {
        $curso = $this->servicio('cursos');
        $cliente = User::factory()->create(['perfil_completado_at' => now()]);

        $this->actingAs($cliente)->get(route('reservar', $curso))
            ->assertOk()
            ->assertSee('Plazas sujetas a admisión y a un grupo mínimo');

        $this->get(route('servicios', ['tipo' => 'cursos']))->assertSee('Plazas sujetas a admisión y a un grupo mínimo');
    }

    public function test_las_paginas_legales_se_ven_en_los_cuatro_idiomas(): void
    {
        foreach (['es', 'en', 'de', 'pt_BR'] as $idioma) {
            foreach (['aviso-legal', 'politica-privacidad', 'terminos-condiciones', 'nosotros', 'acerca-de'] as $pagina) {
                $this->withSession(['idioma' => $idioma])->get('/' . $pagina)
                    ->assertOk()
                    ->assertDontSee('Undefined variable');
            }
        }

        // Los datos del centro (Panel › Configuración) aparecen en el texto legal
        $this->get('/politica-privacidad')->assertSee(\App\Models\Ajuste::valor('centro_email'));
    }

    public function test_las_paginas_llevan_cabeceras_de_seguridad(): void
    {
        $this->get('/')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    // ── Consentimiento (RGPD art. 7) ──

    public function test_no_se_puede_registrar_sin_aceptar_la_politica_de_privacidad(): void
    {
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('privacidad');

        $this->assertGuest();
    }

    public function test_al_registrarse_se_guarda_cuando_acepto_la_politica(): void
    {
        $this->post('/register', [
            'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'privacidad' => '1',
        ]);

        $this->assertNotNull(User::where('email', 'ana@example.com')->first()->privacidad_aceptada_at);
    }

    // ── Acceso y portabilidad (arts. 15 y 20) ──

    public function test_el_cliente_descarga_sus_datos_en_json(): void
    {
        $cliente = User::factory()->create(['name' => 'Ana López', 'telefono' => '600111222', 'objetivo' => 'dolor']);
        $cita = Cita::create(['user_id' => $cliente->id, 'servicio_id' => $this->servicio()->id, 'nombre' => 'Ana López', 'telefono' => '600111222', 'estado' => 'confirmada', 'notas' => 'Rodilla']);
        Pago::create(['user_id' => $cliente->id, 'cita_id' => $cita->id, 'concepto' => 'Masaje', 'importe' => 7000, 'estado' => 'pagado']);
        $otro = User::factory()->create(['name' => 'Luis']);

        $respuesta = $this->actingAs($cliente)->get(route('profile.datos'))->assertOk();

        $this->assertStringContainsString('attachment', $respuesta->headers->get('Content-Disposition'));
        $respuesta->assertJsonPath('cuenta.nombre', 'Ana López')
            ->assertJsonPath('cuestionario.objetivo', 'dolor')
            ->assertJsonPath('citas.0.notas', 'Rodilla')
            ->assertJsonPath('pagos.0.importe', '70 €')
            ->assertJsonMissing(['nombre' => 'Luis']);
        $this->assertStringNotContainsString('password', $respuesta->getContent());
    }

    public function test_hay_que_iniciar_sesion_para_descargar_los_datos(): void
    {
        $this->get(route('profile.datos'))->assertRedirect(route('login'));
    }

    // ── Supresión / revocación del consentimiento (art. 17) ──

    public function test_no_puede_darse_de_baja_con_citas_futuras(): void
    {
        $cliente = User::factory()->create();
        Cita::create(['user_id' => $cliente->id, 'servicio_id' => $this->servicio()->id, 'nombre' => 'x', 'telefono' => '6', 'estado' => 'confirmada', 'inicio' => now()->addDays(3), 'fin' => now()->addDays(3)->addHour()]);

        $this->actingAs($cliente)->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull($cliente->fresh());
    }

    public function test_la_baja_cierra_sus_sesiones_en_otros_dispositivos(): void
    {
        $cliente = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'otra', 'user_id' => $cliente->id, 'ip_address' => '1.2.3.4', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($cliente)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

        $this->assertNull($cliente->fresh());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $cliente->id)->count());
    }

    public function test_quien_entro_con_google_confirma_la_baja_con_su_correo(): void
    {
        $cliente = User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'g-123']);

        $this->actingAs($cliente)->delete(route('profile.destroy'), ['email_confirmacion' => 'otro@gmail.com'])
            ->assertSessionHasErrorsIn('userDeletion', 'email_confirmacion');
        $this->assertNotNull($cliente->fresh());

        $this->actingAs($cliente)->delete(route('profile.destroy'), ['email_confirmacion' => 'ana@gmail.com'])->assertRedirect('/');
        $this->assertNull($cliente->fresh());
    }
}
