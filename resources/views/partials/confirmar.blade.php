{{--
    Popup de YoguiFit que sustituye a confirm() y alert() del navegador.
    Se incluye al final de layouts/yoguifit.

    Uso en formularios (sin JavaScript en la vista):
      <form ... data-confirmar="¿Seguro que…?">                     → pide confirmación antes de enviar
      <form ... data-confirmar="¿Eliminar…?" data-confirmar-peligro> → igual, con el botón en rojo

    Uso desde JavaScript (devuelven una promesa):
      if (await yfConfirmar('¿Seguro?', { peligro: true })) { … }
      await yfAviso('Texto informativo');
--}}
<style>
    dialog.yf-popup {
        margin: auto; /* el reset "* { margin: 0 }" quitaría el centrado del <dialog> */
        border: none; border-radius: 16px; padding: 0; width: min(420px, calc(100% - 2rem));
        box-shadow: 0 20px 60px rgba(0,0,0,.3); color: var(--primary-dark); overflow: hidden;
        font-family: 'Raleway', sans-serif;
    }
    dialog.yf-popup[open] { animation: yf-popup-entrada .18s ease-out; }
    dialog.yf-popup::backdrop { background: rgba(10,30,32,.55); }
    @keyframes yf-popup-entrada { from { opacity: 0; transform: translateY(12px) scale(.97); } }
    .yf-popup-cabecera {
        background: linear-gradient(135deg, var(--primary-dark), var(--primary)); color: #fff;
        padding: .9rem 1.25rem; display: flex; align-items: center; gap: .5rem;
        font-family: 'Montez', cursive; font-size: 1.9rem; line-height: 1;
    }
    .yf-popup-cabecera .logo-icono { font-size: 1.9rem; }
    .yf-popup-mensaje { padding: 1.4rem 1.25rem .5rem; font-size: .95rem; line-height: 1.55; white-space: pre-line; }
    .yf-popup-botones { display: flex; justify-content: flex-end; gap: .6rem; padding: 1rem 1.25rem 1.25rem; flex-wrap: wrap; }
    .yf-popup-botones button {
        font-family: 'Raleway', sans-serif; font-size: .9rem; cursor: pointer;
        padding: .6rem 1.4rem; border-radius: 25px; border: 2px solid var(--primary);
        transition: background .18s, color .18s, border-color .18s;
    }
    .yf-popup-volver { background: transparent; color: var(--primary); }
    .yf-popup-volver:hover { background: var(--selected-bg); }
    .yf-popup-aceptar { background: var(--primary); color: #fff; }
    .yf-popup-aceptar:hover { background: var(--primary-dark); border-color: var(--primary-dark); }
    .yf-popup.peligro .yf-popup-aceptar { background: #c33; border-color: #c33; }
    .yf-popup.peligro .yf-popup-aceptar:hover { background: #a22; border-color: #a22; }
</style>

<dialog class="yf-popup" id="yfPopup" aria-labelledby="yfPopupMarca" aria-describedby="yfPopupMensaje">
    <form method="dialog">
        <div class="yf-popup-cabecera" id="yfPopupMarca"><span class="logo-icono" aria-hidden="true"></span>YoguiFit</div>
        <p class="yf-popup-mensaje" id="yfPopupMensaje"></p>
        <div class="yf-popup-botones">
            <button type="submit" value="no" class="yf-popup-volver">{{ __('Volver') }}</button>
            <button type="submit" value="si" class="yf-popup-aceptar">{{ __('Confirmar') }}</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const popup   = document.getElementById('yfPopup');
    const mensaje = document.getElementById('yfPopupMensaje');
    const volver  = popup.querySelector('.yf-popup-volver');
    const aceptar = popup.querySelector('.yf-popup-aceptar');
    const TEXTOS  = { confirmar: @js(__('Confirmar')), aceptar: @js(__('Aceptar')) };

    function abrir(texto, { peligro = false, soloAviso = false } = {}) {
        return new Promise(resolver => {
            mensaje.textContent = texto;
            popup.classList.toggle('peligro', peligro);
            volver.hidden = soloAviso;
            aceptar.textContent = soloAviso ? TEXTOS.aceptar : TEXTOS.confirmar;
            popup.returnValue = '';
            // Escape o clic fuera cuentan como «Volver»
            popup.addEventListener('close', () => resolver(popup.returnValue === 'si'), { once: true });
            popup.showModal();
            // En las acciones peligrosas el foco empieza en «Volver», para no confirmar sin querer con Intro
            (peligro && !soloAviso ? volver : aceptar).focus();
        });
    }

    popup.addEventListener('click', e => { if (e.target === popup) popup.close(); });

    window.yfConfirmar = (texto, opciones = {}) => abrir(texto, opciones);
    window.yfAviso     = texto => abrir(texto, { soloAviso: true }).then(() => {});

    // Formularios con data-confirmar: se paran, se pregunta y, si se confirma, se vuelven a enviar
    document.addEventListener('submit', e => {
        const form = e.target;
        if (!form.matches('form[data-confirmar]')) return;
        if (form.dataset.confirmado) { delete form.dataset.confirmado; return; }
        e.preventDefault();
        const boton = e.submitter;
        abrir(form.dataset.confirmar, { peligro: form.hasAttribute('data-confirmar-peligro') }).then(ok => {
            if (!ok) return;
            form.dataset.confirmado = '1';
            form.requestSubmit ? form.requestSubmit(boton) : form.submit();
        });
    });
})();
</script>
