{{-- Botón «Continuar con Google». Solo aparece si las claves de Google están en .env / Vercel. --}}
@if(\App\Http\Controllers\Auth\GoogleController::configurado())
    <a href="{{ route('google.redirect') }}" class="btn-google">
        {{-- Logotipo «G» de Google con sus colores oficiales --}}
        <svg viewBox="0 0 48 48" aria-hidden="true">
            <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/>
            <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
            <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
            <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/>
        </svg>
        <span>{{ __('Continuar con Google') }}</span>
    </a>
    {{-- RGPD: quien crea la cuenta con Google no pasa por la casilla del registro; se le informa aquí --}}
    <p class="aviso-google">{!! __('Al continuar con Google aceptas nuestra :enlace.', [
        'enlace' => '<a href="' . route('politica-privacidad') . '" target="_blank" rel="noopener">' . e(__('política de privacidad')) . '</a>',
    ]) !!}</p>
    @if($separador ?? true)
        <div class="separador-o"><span>{{ __('o') }}</span></div>
    @endif

    @once
    <style>
        .btn-google {
            display: flex; align-items: center; justify-content: center; gap: .65rem; width: 100%;
            padding: .7rem 1rem; border: 2px solid #dadce0; border-radius: 25px; background: #fff;
            color: #3c4043; font-family: 'Raleway', sans-serif; font-size: .95rem; font-weight: 500;
            text-decoration: none; transition: background .18s, border-color .18s;
        }
        .btn-google:hover { background: #f7f8f8; border-color: #c6c9cc; }
        .btn-google svg { width: 1.25rem; height: 1.25rem; flex-shrink: 0; }
        .aviso-google { font-size: .76rem; color: #5f6b6c; text-align: center; margin-top: .5rem; }
        .aviso-google a { color: var(--primary); }
        .separador-o { display: flex; align-items: center; gap: .75rem; margin: 1.1rem 0; color: #999; font-size: .82rem; }
        .separador-o::before, .separador-o::after { content: ''; flex: 1; height: 1px; background: #e3ecea; }
    </style>
    @endonce
@endif
