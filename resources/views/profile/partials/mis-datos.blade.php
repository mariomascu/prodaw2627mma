{{--
    RGPD — derechos del cliente sobre sus datos (se muestra en «Mi perfil»).
    - Acceso y portabilidad: botón que descarga un JSON (ProfileController@exportarDatos, ruta profile.datos).
    - Rectificación: el formulario de arriba («Información del perfil»).
    - Supresión / revocar el consentimiento: «Eliminar cuenta», justo debajo.
--}}
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">{{ __('Tus datos personales') }}</h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ __('Puedes descargar en cualquier momento una copia de todos los datos que guardamos sobre ti: cuenta, respuestas del cuestionario, citas, bonos y pagos.') }}
        </p>
        @if($user->privacidad_aceptada_at)
            <p class="mt-2 text-sm text-gray-600">
                {{ __('Aceptaste la política de privacidad el :fecha.', ['fecha' => $user->privacidad_aceptada_at->translatedFormat('j \d\e F \d\e Y')]) }}
            </p>
        @endif
    </header>

    <div class="mt-4 flex flex-wrap items-center gap-4">
        <a href="{{ route('profile.datos') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            {{ __('Descargar mis datos (JSON)') }}
        </a>
        <a href="{{ route('politica-privacidad') }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('Política de privacidad') }}</a>
    </div>
</section>
