<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Services\Correos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Página de contacto y su formulario.
 *
 * - El mensaje NO se guarda en la base de datos: se envía por correo (Brevo) al email del centro
 *   (Panel › Configuración › Datos del centro) con «Responder a» el email de quien escribe.
 *   Así se cumple el principio de minimización de datos del RGPD.
 * - Protección antispam:
 *     1) campo trampa «web» oculto: una persona no lo ve y lo deja vacío; un robot lo rellena;
 *     2) límite de 5 envíos por minuto (middleware throttle en routes/web.php).
 * - Casilla obligatoria de la política de privacidad (consentimiento, art. 7 RGPD).
 */
class ContactoController extends Controller
{
    public function index(): View
    {
        return view('info.contacto');
    }

    public function enviar(Request $request): RedirectResponse
    {
        // Campo trampa relleno: es un robot. Se le responde como si todo fuera bien y no se envía nada.
        if ($request->filled('web')) {
            return redirect()->route('contacto')->with('success', __('¡Gracias! Hemos recibido tu mensaje y te responderemos lo antes posible.'));
        }

        $datos = $request->validate([
            'nombre'     => ['required', 'string', 'max:100'],
            'email'      => ['required', 'email', 'max:150'],
            'telefono'   => ['nullable', 'string', 'max:20'],
            'mensaje'    => ['required', 'string', 'min:10', 'max:2000'],
            'privacidad' => ['accepted'],
        ], [
            'privacidad.accepted' => __('Para enviar el mensaje debes aceptar la política de privacidad.'),
        ]);

        if (! Correos::contacto($datos, Ajuste::valor('centro_email'))) {
            return back()->withInput()->with('error', __('No se ha podido enviar el mensaje. Inténtalo más tarde o escríbenos por WhatsApp.'));
        }

        return redirect()->route('contacto')->with('success', __('¡Gracias! Hemos recibido tu mensaje y te responderemos lo antes posible.'));
    }
}
