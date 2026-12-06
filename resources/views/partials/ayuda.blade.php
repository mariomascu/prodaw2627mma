{{--
    Popup de AYUDA: lo abre el botón «?» / «Ayuda» de la barra superior (layouts/yoguifit).
    Usa el estilo de los popups de partials/confirmar (clase yf-popup), que se incluye antes.
--}}
<style>
    dialog.yf-ayuda { width: min(480px, calc(100% - 2rem)); }
    .yf-ayuda .yf-popup-cabecera { font-weight: 400; }
    .yf-ayuda-cuerpo { padding: 1.25rem 1.25rem .25rem; font-size: .93rem; line-height: 1.55; max-height: 65vh; overflow-y: auto; }
    .yf-ayuda-cuerpo > p { margin-bottom: 1rem; }
    .yf-ayuda-lista { list-style: none; display: grid; gap: .85rem; }
    .yf-ayuda-lista li { display: flex; gap: .75rem; align-items: flex-start; }
    .yf-ayuda-lista i {
        flex-shrink: 0; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: 50%;
        background: var(--selected-bg); color: var(--primary); font-size: 1rem;
    }
    .yf-ayuda-lista strong { display: block; }
    .yf-ayuda-cuerpo a { color: var(--primary); font-weight: 500; }
</style>

<dialog class="yf-popup yf-ayuda" id="yfAyuda" aria-labelledby="yfAyudaTitulo">
    <form method="dialog">
        <h2 class="yf-popup-cabecera" id="yfAyudaTitulo"><i class="bi bi-question-circle" aria-hidden="true"></i> {{ __('Ayuda') }}</h2>
        <div class="yf-ayuda-cuerpo">
            <p>{{ __('YoguiFit es la web de un estudio de masajes y formaciones. Así puedes usarla:') }}</p>
            <ul class="yf-ayuda-lista">
                <li><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i>
                    <div><strong>{{ __('Servicios') }}</strong>{{ __('Consulta los masajes y los cursos, con su precio y su duración.') }}</div></li>
                <li><i class="bi bi-calendar-check" aria-hidden="true"></i>
                    <div><strong>{{ __('Reservar') }}</strong>{{ __('Elige un servicio, pulsa «Reservar» y escoge el día y la hora. Necesitas una cuenta.') }}</div></li>
                <li><i class="bi bi-clock-history" aria-hidden="true"></i>
                    <div><strong>{{ __('Mis citas') }}</strong>{{ __('Revisa tus citas, págalas con tarjeta, pide un cambio o cancélalas.') }}</div></li>
                <li><i class="bi bi-translate" aria-hidden="true"></i>
                    <div><strong>{{ __('Idioma') }}</strong>{{ __('Cámbialo en la barra superior o, en el móvil, dentro del menú.') }}</div></li>
                <li><i class="bi bi-envelope" aria-hidden="true"></i>
                    <div><strong>{{ __('¿Más dudas?') }}</strong><a href="{{ route('contacto') }}">{{ __('Escríbenos desde la página de contacto.') }}</a></div></li>
            </ul>
        </div>
        <div class="yf-popup-botones">
            <button type="submit" class="yf-popup-aceptar">{{ __('Entendido') }}</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const ayuda = document.getElementById('yfAyuda');
    const boton = document.getElementById('abrirAyuda');
    if (!ayuda || !boton) return;
    boton.addEventListener('click', () => ayuda.showModal());
    // Un clic fuera del popup (en el fondo oscuro) también lo cierra; Escape ya lo cierra el navegador
    ayuda.addEventListener('click', e => { if (e.target === ayuda) ayuda.close(); });
})();
</script>
