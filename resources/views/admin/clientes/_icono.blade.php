{{-- Respuesta del cuestionario como icono. Recibe $iconos y $opciones (clave => ...) y $valor (la respuesta del cliente). --}}
@if(isset($iconos[$valor]))
    <span class="icono-respuesta" title="{{ __($opciones[$valor]) }}" aria-label="{{ __($opciones[$valor]) }}" role="img"><i class="bi {{ $iconos[$valor] }}"></i></span>
@else
    <span class="sin-respuesta" title="{{ __('Sin responder') }}" aria-label="{{ __('Sin responder') }}" role="img">—</span>
@endif
