<x-guest-layout>
    <h2><i class="bi bi-person-plus" style="color:var(--primary)"></i> {{ __('Crear cuenta') }}</h2>

    @if($errors->any())
        <div class="error-msg">{{ $errors->first() }}</div>
    @endif

    @include('auth._boton-google')

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="form-group">
            <label for="name"><i class="bi bi-person"></i> {{ __('Nombre') }}</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}"
                   placeholder="{{ __('Tu nombre completo') }}" required>
        </div>
        <div class="form-group">
            <label for="email"><i class="bi bi-envelope"></i> {{ __('Correo electrónico') }}</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   placeholder="{{ __('Introduce tu dirección de correo') }}" required>
        </div>
        <div class="form-group">
            <label for="password"><i class="bi bi-lock"></i> {{ __('Contraseña') }}</label>
            <input type="password" id="password" name="password"
                   placeholder="{{ __('Mínimo 8 caracteres') }}" required>
        </div>
        <div class="form-group">
            <label for="password_confirmation"><i class="bi bi-lock-fill"></i> {{ __('Confirmar contraseña') }}</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   placeholder="{{ __('Repite la contraseña') }}" required>
        </div>
        {{-- RGPD: consentimiento expreso. La casilla NO viene marcada y es obligatoria (validación en RegisteredUserController) --}}
        <div class="checkbox-group" style="align-items:flex-start">
            <input type="checkbox" id="privacidad" name="privacidad" value="1" required @checked(old('privacidad')) style="margin-top:.2rem">
            <label for="privacidad" style="font-size:.84rem;line-height:1.5">
                {!! __('He leído y acepto la :enlace. Consiento que YoguiFit trate los datos que indique sobre mi salud (lesiones o molestias) solo para preparar mis sesiones.', [
                    'enlace' => '<a href="' . route('politica-privacidad') . '" target="_blank" rel="noopener">' . e(__('política de privacidad')) . '</a>',
                ]) !!}
            </label>
        </div>

        <button type="submit" class="btn-auth">
            <i class="bi bi-person-check"></i> {{ __('Registrarse') }}
        </button>
    </form>

    <hr class="auth-divider">
    <div class="auth-links">
        {{ __('¿Ya tienes cuenta?') }} <a href="{{ route('login') }}">{{ __('Iniciar sesión') }}</a>
    </div>
</x-guest-layout>
