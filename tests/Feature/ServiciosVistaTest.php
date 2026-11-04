<?php

namespace Tests\Feature;

use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Servicios en tarjetas o en lista, y la antigua página de tarifas. */
class ServiciosVistaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Servicio::create(['tipo' => 'masajes', 'titulo' => 'Masaje Relax', 'descripcion' => 'Masaje completo', 'duracion' => '60 min', 'precio' => '90 €', 'orden' => 1]);
        Servicio::create(['tipo' => 'yoga', 'titulo' => 'Pack On', 'descripcion' => 'Yoga suave', 'duracion' => '8 sesiones/mes', 'precio' => '160 €/mes', 'orden' => 2]);
        Servicio::create(['tipo' => 'cursos', 'titulo' => 'Curso Online', 'descripcion' => 'Formación', 'duracion' => '3 meses', 'precio' => '180 €', 'orden' => 3]);
    }

    public function test_por_defecto_se_ven_las_tarjetas_de_un_tipo(): void
    {
        $this->get(route('servicios'))
            ->assertOk()
            ->assertSee('<article class="servicio-card"', false)
            ->assertSee('Masaje Relax')
            ->assertDontSee('Pack On')
            ->assertDontSee('class="tarifa-card"', false);
    }

    public function test_la_lista_muestra_todos_los_servicios_agrupados_por_tipo(): void
    {
        $this->get(route('servicios', ['vista' => 'lista']))
            ->assertOk()
            ->assertSee('class="tarifa-card"', false)
            ->assertDontSee('<article class="servicio-card"', false)
            ->assertSeeInOrder(['id="tipo-masajes"', 'Masaje Relax', 'id="tipo-yoga"', 'Pack On', 'id="tipo-cursos"', 'Curso Online'], false)
            ->assertSee('Masaje completo')
            ->assertSee('90 €')
            ->assertSee('Lo quiero')
            ->assertSee('href="#tipo-yoga"', false);
    }

    public function test_la_vista_elegida_se_recuerda_y_se_puede_cambiar(): void
    {
        $this->get(route('servicios', ['vista' => 'lista']))->assertOk();
        $this->get(route('servicios'))->assertSee('class="tarifa-card"', false);

        $this->get(route('servicios', ['vista' => 'tarjetas', 'tipo' => 'yoga']))->assertSee('Pack On')->assertDontSee('Masaje Relax');
        $this->get(route('servicios'))->assertDontSee('class="tarifa-card"', false);
    }

    public function test_una_vista_desconocida_se_ignora(): void
    {
        $this->get(route('servicios', ['vista' => 'nada']))->assertOk()->assertSee('<article class="servicio-card"', false);
        $this->get(route('servicios', ['vista' => ['lista']]))->assertOk()->assertSee('<article class="servicio-card"', false);
    }

    public function test_la_lista_abre_el_calendario_con_sesion_iniciada(): void
    {
        $cliente = User::factory()->create(['perfil_completado_at' => now()]);

        $this->actingAs($cliente)->get(route('servicios', ['vista' => 'lista']))
            ->assertOk()
            ->assertSee('data-reservar', false)
            ->assertSee(route('reservar.disponibilidad', Servicio::where('titulo', 'Masaje Relax')->first()), false);
    }

    public function test_tarifas_lleva_a_la_lista_y_desaparece_de_los_menus(): void
    {
        $this->get('/tarifas')->assertRedirect('/servicios?vista=lista');

        $this->get(route('home'))->assertOk()->assertDontSee('/tarifas', false);
        $this->get(route('servicios'))->assertDontSee('/tarifas', false);
    }
}
