/*
 * Slider del hero de la portada (resources/views/home.blade.php).
 *
 * JavaScript propio, SIN librerías: no hay ningún paquete de npm detrás.
 * Vite lo compila (vite.config.js → input) y la portada lo carga con @vite.
 *
 * Cómo funciona:
 *  - Todas las diapositivas están en el HTML (las pinta Blade) apiladas una encima de otra.
 *  - Solo la que tiene la clase .is-active es visible; el CSS hace el fundido (opacity)
 *    y el zoom lento de la foto (efecto «Ken Burns").
 *  - Este script solo cambia esa clase cada 6 segundos y al pulsar los puntos (o flechas, si las hay),
 *    teclas ← → o deslizar con el dedo.
 *
 * Accesibilidad (patrón «Carousel» de WAI-ARIA):
 *  - Botón de pausa: todo lo que se mueve solo más de 5 s debe poder pararse (WCAG 2.2.2).
 *  - Se para al pasar el ratón o al entrar con el teclado, y con la pestaña oculta.
 *  - Si el sistema pide «reducir movimiento», no avanza solo.
 *  - Las diapositivas ocultas llevan aria-hidden e inert: el lector de pantalla y el
 *    tabulador no entran en ellas.
 *  - La zona de texto avisa del cambio (aria-live) solo cuando el usuario lo provoca.
 */

const INTERVALO = 6000; // ms entre diapositivas

function iniciarSlider(raiz) {
    const diapositivas = [...raiz.querySelectorAll('[data-slide]')];
    const puntos = [...raiz.querySelectorAll('[data-ir]')];
    const botonPausa = raiz.querySelector('[data-pausa]');
    const zonaViva = raiz.querySelector('[data-viva]');
    if (diapositivas.length < 2) return;

    const reducirMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)');
    let actual = 0;
    let temporizador = null;
    let pausadoPorUsuario = reducirMovimiento.matches; // con «reducir movimiento» empieza parado
    let pausadoTemporal = false; // ratón encima, foco dentro o pestaña oculta

    function mostrar(indice, avisar = false) {
        actual = (indice + diapositivas.length) % diapositivas.length;

        diapositivas.forEach((d, i) => {
            const activa = i === actual;
            d.classList.toggle('is-active', activa);
            d.setAttribute('aria-hidden', activa ? 'false' : 'true');
            d.inert = !activa;
        });
        puntos.forEach((p, i) => {
            if (i === actual) p.setAttribute('aria-current', 'true');
            else p.removeAttribute('aria-current');
        });

        // Solo se anuncia cuando lo pide el usuario (no en el avance automático)
        zonaViva.setAttribute('aria-live', avisar ? 'polite' : 'off');

        reiniciarProgreso();
    }

    // Barra de progreso del punto activo: se reinicia la animación CSS
    function reiniciarProgreso() {
        raiz.style.setProperty('--intervalo', `${INTERVALO}ms`);
        raiz.classList.remove('is-animando');
        void raiz.offsetWidth; // fuerza al navegador a reiniciar la animación
        if (estaCorriendo()) raiz.classList.add('is-animando');
    }

    const estaCorriendo = () => !pausadoPorUsuario && !pausadoTemporal;

    function programar() {
        clearInterval(temporizador);
        temporizador = estaCorriendo() ? setInterval(() => mostrar(actual + 1), INTERVALO) : null;
        raiz.classList.toggle('is-pausado', !estaCorriendo());
        reiniciarProgreso();
    }

    function actualizarBotonPausa() {
        botonPausa.setAttribute('aria-pressed', pausadoPorUsuario ? 'true' : 'false');
        botonPausa.setAttribute('aria-label', pausadoPorUsuario ? botonPausa.dataset.textoReanudar : botonPausa.dataset.textoPausar);
        botonPausa.querySelector('i').className = pausadoPorUsuario ? 'bi bi-play-fill' : 'bi bi-pause-fill';
    }

    // ── Controles ──
    // Flechas anterior/siguiente (opcionales: si no están en el HTML, no se hace nada)
    raiz.querySelector('[data-anterior]')?.addEventListener('click', () => { mostrar(actual - 1, true); programar(); });
    raiz.querySelector('[data-siguiente]')?.addEventListener('click', () => { mostrar(actual + 1, true); programar(); });
    puntos.forEach(p => p.addEventListener('click', () => { mostrar(Number(p.dataset.ir), true); programar(); }));

    botonPausa.addEventListener('click', () => {
        pausadoPorUsuario = !pausadoPorUsuario;
        actualizarBotonPausa();
        programar();
    });

    // Flechas del teclado cuando el foco está dentro del slider
    raiz.addEventListener('keydown', e => {
        if (e.key === 'ArrowLeft') { mostrar(actual - 1, true); programar(); }
        if (e.key === 'ArrowRight') { mostrar(actual + 1, true); programar(); }
    });

    // Pausa temporal: ratón encima o foco del teclado dentro
    const pausar = () => { pausadoTemporal = true; programar(); };
    const reanudar = () => {
        pausadoTemporal = raiz.matches(':hover') || raiz.contains(document.activeElement) || document.hidden;
        programar();
    };
    raiz.addEventListener('mouseenter', pausar);
    raiz.addEventListener('mouseleave', reanudar);
    raiz.addEventListener('focusin', pausar);
    raiz.addEventListener('focusout', e => { if (!raiz.contains(e.relatedTarget)) reanudar(); });
    document.addEventListener('visibilitychange', () => (document.hidden ? pausar() : reanudar()));

    // Deslizar con el dedo (móvil): más de 50 px en horizontal cambia de diapositiva
    let inicioX = null;
    raiz.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse') inicioX = e.clientX; });
    raiz.addEventListener('pointerup', e => {
        if (inicioX === null) return;
        const distancia = e.clientX - inicioX;
        inicioX = null;
        if (Math.abs(distancia) > 50) { mostrar(actual + (distancia < 0 ? 1 : -1), true); programar(); }
    });

    // Si el usuario cambia la preferencia de movimiento con la página abierta
    reducirMovimiento.addEventListener('change', e => {
        pausadoPorUsuario = e.matches;
        actualizarBotonPausa();
        programar();
    });

    raiz.classList.add('is-listo'); // el CSS muestra los controles solo con JavaScript
    actualizarBotonPausa();
    mostrar(0);
    programar();
}

document.querySelectorAll('[data-hero-slider]').forEach(iniciarSlider);
