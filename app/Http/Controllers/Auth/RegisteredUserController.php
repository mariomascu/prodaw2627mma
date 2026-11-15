<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Correos;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            // RGPD: casilla obligatoria «He leído y acepto la política de privacidad» (no puede venir marcada)
            'privacidad' => ['accepted'],
        ], [
            'privacidad.accepted' => __('Para crear la cuenta debes aceptar la política de privacidad.'),
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'idioma' => app()->getLocale(),   // los correos le llegarán en el idioma con el que se registró
            'privacidad_aceptada_at' => now(), // prueba del consentimiento (RGPD art. 7.1)
        ]);

        event(new Registered($user));

        Auth::login($user);

        Correos::bienvenida($user);

        // Nada más registrarse responde el cuestionario (una sola vez)
        return redirect()->route('cuestionario');
    }
}
