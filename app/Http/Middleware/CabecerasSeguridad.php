<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras HTTP de seguridad en todas las páginas (registrado en bootstrap/app.php).
 *
 * - X-Frame-Options: nadie puede meter la web dentro de un <iframe> ajeno (evita el «clickjacking»).
 * - X-Content-Type-Options: el navegador no «adivina» el tipo de un fichero.
 * - Referrer-Policy: al salir a otra web solo se envía el dominio, nunca la URL completa
 *   (las URLs del QR o de los pagos llevan identificadores).
 * - Permissions-Policy: la cámara solo la puede usar nuestra web (lector de QR del panel);
 *   micrófono y ubicación, nadie.
 * - Strict-Transport-Security (solo con HTTPS): el navegador usará siempre HTTPS.
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        $respuesta->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $respuesta->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $respuesta;
    }
}
