<?php

namespace Tests\Feature;

use App\Mail\ContactoMail;
use App\Models\Ajuste;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Formulario de contacto: envío por correo al centro, validación, consentimiento y antispam. */
class ContactoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Ana López', 'email' => 'ana@example.com', 'telefono' => '600111222',
            'mensaje' => '¿Tenéis hueco el sábado por la mañana?', 'privacidad' => '1',
        ];
    }

    public function test_la_pagina_de_contacto_tiene_el_formulario(): void
    {
        $this->get(route('contacto'))->assertOk()
            ->assertSee('action="' . route('contacto.enviar') . '"', false)
            ->assertSee('name="privacidad"', false);
    }

    public function test_el_mensaje_llega_al_email_del_centro_con_responder_a_quien_escribe(): void
    {
        $this->post(route('contacto.enviar'), $this->datos())
            ->assertRedirect(route('contacto'))
            ->assertSessionHas('success');

        Mail::assertSent(ContactoMail::class, function (ContactoMail $mail) {
            return $mail->hasTo(Ajuste::valor('centro_email'))
                && $mail->hasReplyTo('ana@example.com')
                && $mail->datos['mensaje'] === '¿Tenéis hueco el sábado por la mañana?';
        });
    }

    public function test_los_campos_son_obligatorios_y_hay_que_aceptar_la_privacidad(): void
    {
        $this->post(route('contacto.enviar'), ['nombre' => '', 'email' => 'no-es-un-email', 'mensaje' => 'corto'])
            ->assertSessionHasErrors(['nombre', 'email', 'mensaje', 'privacidad']);

        Mail::assertNothingSent();
    }

    public function test_si_un_robot_rellena_el_campo_trampa_no_se_envia_nada(): void
    {
        $this->post(route('contacto.enviar'), $this->datos(['web' => 'http://spam.example']))
            ->assertRedirect(route('contacto'))
            ->assertSessionHas('success'); // al robot se le responde igual, para no darle pistas

        Mail::assertNothingSent();
    }

    public function test_no_se_pueden_enviar_mas_de_cinco_mensajes_por_minuto(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('contacto.enviar'), $this->datos())->assertRedirect();
        }

        $this->post(route('contacto.enviar'), $this->datos())->assertStatus(429);
    }
}
