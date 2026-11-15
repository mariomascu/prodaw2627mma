<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * RGPD: derecho de acceso y de portabilidad (arts. 15 y 20).
     * Descarga un fichero JSON con todos los datos personales del cliente.
     * Ruta: GET /profile/mis-datos (profile.datos). Botón en «Mi perfil».
     */
    public function exportarDatos(Request $request): JsonResponse
    {
        $nombre = 'mis-datos-yoguifit-' . now()->format('Y-m-d') . '.json';

        return response()->json($request->user()->exportarDatos(), 200, [
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * RGPD: derecho de supresión (art. 17), o «revocar el consentimiento» y darse de baja.
     * Borra la cuenta y anonimiza su historial (User::eliminarYAnonimizar).
     *
     * - Se confirma con la contraseña. Quien entró con Google y nunca puso contraseña
     *   no la conoce, así que puede confirmar escribiendo su correo electrónico.
     * - Si tiene citas por resolver (futuras, cursos sin responder o cambios pendientes)
     *   no se borra todavía: primero hay que cancelarlas para que se le devuelva el dinero.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->google_id && ! $request->filled('password')) {
            $request->validateWithBag('userDeletion', [
                'email_confirmacion' => ['required', 'in:' . $user->email],
            ], [
                'email_confirmacion.in' => __('El correo no coincide con el de tu cuenta.'),
            ]);
        } else {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ]);
        }

        if ($numero = $user->citasPorResolver()) {
            return Redirect::route('profile.edit')->withErrors([
                'password' => __('Antes de eliminar tu cuenta cancela tus citas pendientes (:numero) desde «Mis citas»: así se te devuelve lo que hayas pagado.', ['numero' => $numero]),
            ], 'userDeletion');
        }

        Auth::logout();

        $user->eliminarYAnonimizar();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
