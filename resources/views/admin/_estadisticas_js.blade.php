{{-- Dibuja y anima las estadísticas del panel. Los textos que vienen de la base de datos se insertan siempre con textContent. --}}
@php
    $textos = [
        'sinDatos'      => __('No hay datos con estos filtros.'),
        'comparado'     => __('comparado con'),
        'frenteAnterior' => __('frente al periodo anterior'),
        'puntos'        => __('puntos'),
        'sinComparar'   => __('Sin datos con los que comparar'),
        'periodoFecha'  => __('Periodo'),
        'cobrado'       => __('Cobrado'),
        'devuelto'      => __('Devuelto'),
        'altas'         => __('Altas'),
        'citas'         => __('Citas'),
        'antelacion'    => __('Antelación media'),
        'dias'          => __('días'),
        'horaPico'      => __('Momento con más citas'),
        'totalCitas'    => __('Citas en total'),
        'cobros'        => __('Cobrado'),
        'devoluciones'  => __('Devuelto'),
        'numPagos'      => __('Pagos cobrados'),
        'descuentos'    => __('Descuentos de fidelidad'),
        'clientesPeriodo' => __('Clientes del periodo'),
        'recurrentes'   => __('Clientes con 2 citas o más'),
        'citasCliente'  => __('Citas por cliente'),
        'cuestionario'  => __('Cuestionario respondido'),
        'realizadas'    => __('Sesiones realizadas'),
        'sinValidar'    => __('Pasadas sin validar'),
        'asistencia'    => __('Validadas con QR'),
        'abiertas'      => __('Horas abiertas'),
        'vendidos'      => __('Bonos vendidos'),
        'activos'       => __('Bonos activos'),
        'sesiones'      => __('Sesiones usadas de los bonos activos'),
        'sinBonos'      => __('No se han vendido bonos en este periodo.'),
    ];
@endphp
<script>
(() => {
    let datos = @json($datos);
    const TEXTOS = @json($textos);

    const raiz = document.getElementById('estadisticas');
    const contenido = document.getElementById('contenido-estadisticas');
    const form = document.getElementById('filtros');
    const css = getComputedStyle(raiz);
    const color = nombre => css.getPropertyValue(nombre).trim();
    const COLORES = {
        principal: color('--dato-1'), contraste: color('--dato-2'),
        pendiente: color('--dato-ambar'), confirmada: color('--dato-violeta'), realizada: color('--dato-1'), cancelada: color('--dato-2'),
        rejilla: color('--rejilla'), texto: color('--texto-suave'),
    };
    // Tres tonos fijos para los repartos: el color sigue a la parte, nunca a su posición
    const TONOS_FRANJAS = [COLORES.principal, '#6F8B8E', COLORES.pendiente];
    const sinMovimiento = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const idioma = @json(str_replace('_', '-', app()->getLocale()));
    const nf = new Intl.NumberFormat(idioma, { maximumFractionDigits: 1 });
    const nfEuros = new Intl.NumberFormat(idioma, { style: 'currency', currency: 'EUR', maximumFractionDigits: 2, minimumFractionDigits: 0 });
    const formatear = (valor, formato) => formato === 'euros' ? nfEuros.format(valor)
        : formato === 'porcentaje' ? nf.format(valor) + ' %'
        : nf.format(valor);

    const crear = (etiqueta, clase, texto) => {
        const el = document.createElement(etiqueta);
        if (clase) el.className = clase;
        if (texto !== undefined) el.textContent = texto;
        return el;
    };
    const leerRuta = ruta => ruta.split('.').reduce((o, k) => o?.[k], datos);

    // ── Cifras principales: el número sube contando ──
    const valoresKpi = new Map();

    function contar(el, desde, hasta, formato) {
        if (sinMovimiento || desde === hasta) { el.textContent = formatear(hasta, formato); return; }
        const inicio = performance.now();
        const paso = ahora => {
            const t = Math.min(1, (ahora - inicio) / 900);
            const suave = 1 - Math.pow(1 - t, 3);
            el.textContent = formatear(t === 1 ? hasta : desde + (hasta - desde) * suave, formato);
            if (t < 1) requestAnimationFrame(paso);
        };
        requestAnimationFrame(paso);
    }

    function pintarKpis() {
        const caja = document.getElementById('kpis');
        const primeraVez = !caja.children.length;
        datos.kpis.forEach((kpi, i) => {
            let tarjeta = caja.children[i];
            if (!tarjeta) {
                tarjeta = crear('div', 'kpi aparece');
                tarjeta.style.setProperty('--orden', i);
                const icono = crear('i', 'bi ' + kpi.icono);
                icono.setAttribute('aria-hidden', 'true');
                tarjeta.append(icono, crear('div', 'numero'), crear('div', 'texto', kpi.etiqueta), crear('div', 'delta'));
                caja.append(tarjeta);
            }
            contar(tarjeta.querySelector('.numero'), valoresKpi.get(kpi.clave) ?? 0, kpi.valor, kpi.formato);
            valoresKpi.set(kpi.clave, kpi.valor);
            pintarDelta(tarjeta.querySelector('.delta'), kpi);
        });
        if (primeraVez && sinMovimiento) caja.querySelectorAll('.aparece').forEach(el => el.classList.remove('aparece'));
    }

    function pintarDelta(el, kpi) {
        el.replaceChildren();
        if (kpi.delta === null || kpi.delta === undefined) {
            el.textContent = TEXTOS.sinComparar;
            return;
        }
        const sube = kpi.delta > 0;
        const unidad = kpi.formato === 'porcentaje' ? ' ' + TEXTOS.puntos : ' %';
        const flecha = kpi.delta === 0 ? '=' : (sube ? '▲' : '▼');
        const texto = crear('b', kpi.delta === 0 ? '' : (sube === kpi.bueno ? 'bien' : 'mal'), `${flecha} ${nf.format(Math.abs(kpi.delta))}${unidad}`);
        el.append(texto, crear('span', '', TEXTOS.frenteAnterior));
    }

    // ── Barras horizontales: crecen desde su valor anterior ──
    function pintarBarras(caja) {
        const filas = leerRuta(caja.dataset.barras) || [];
        const formato = caja.dataset.formato || 'numero';
        const total = filas.reduce((s, f) => s + f.valor, 0);
        const anteriores = caja._anchos || {};
        const anchos = {};
        caja.replaceChildren();

        if (!filas.some(f => f.valor > 0)) {
            caja.append(crear('p', 'sin-datos', TEXTOS.sinDatos));
            caja._anchos = {};
            return;
        }

        const maximo = Number(caja.dataset.maximo) || Math.max(...filas.map(f => f.valor));
        filas.forEach(fila => {
            const barra = crear('div', 'barra');
            const texto = crear('div', 'barra-texto');
            const valor = crear('strong', '', formatear(fila.valor, formato));
            if (!caja.dataset.maximo) valor.append(' ', crear('small', '', `(${nf.format(Math.round(fila.valor * 100 / total))} %)`));
            texto.append(crear('span', '', fila.etiqueta), valor);
            const fondo = crear('div', 'barra-fondo');
            const relleno = crear('div', 'barra-relleno');
            const ancho = fila.valor * 100 / maximo;
            relleno.style.width = (anteriores[fila.etiqueta] ?? 0) + '%';
            anchos[fila.etiqueta] = ancho;
            fondo.append(relleno);
            barra.append(texto, fondo);
            caja.append(barra);
            requestAnimationFrame(() => requestAnimationFrame(() => { relleno.style.width = ancho + '%'; }));
        });
        caja._anchos = anchos;
    }

    // ── Barra segmentada: un total repartido, con su leyenda ──
    function pintarSegmentos(caja, partes, tonos) {
        const total = partes.reduce((s, p) => s + p.valor, 0);
        caja.replaceChildren();
        if (!total) { caja.append(crear('p', 'sin-datos', TEXTOS.sinDatos)); return; }

        const barra = crear('div', 'segmentos');
        const resumen = partes.filter(p => p.valor).map(p => `${p.etiqueta}: ${nf.format(p.valor)}`).join(', ');
        barra.setAttribute('role', 'img');
        barra.setAttribute('aria-label', resumen);
        const leyenda = crear('ul', 'leyenda');
        const visibles = partes.filter(p => p.valor > 0).length;

        partes.forEach((parte, i) => {
            const tono = tonos[parte.clave] ?? tonos[i];
            const clave = crear('li');
            const muestra = crear('i');
            muestra.style.background = tono;
            clave.append(muestra, crear('span', '', parte.etiqueta), ' ', crear('b', '', nf.format(parte.valor)));
            leyenda.append(clave);
            if (!parte.valor) return;

            const cuota = parte.valor * 100 / total;
            const segmento = crear('div', 'segmento', cuota >= 12 ? `${Math.round(cuota)} %` : '');
            segmento.style.background = tono;
            segmento.title = `${parte.etiqueta}: ${nf.format(parte.valor)} (${Math.round(cuota)} %)`;
            barra.append(segmento);
            requestAnimationFrame(() => requestAnimationFrame(() => {
                segmento.style.width = `calc(${cuota}% - ${2 * (visibles - 1) / visibles}px)`;
            }));
        });
        caja.append(barra, leyenda);
    }

    // ── Cifras pequeñas ──
    function pintarCifras(nombre, filas) {
        const caja = document.querySelector(`[data-cifras="${nombre}"]`);
        caja.replaceChildren(...filas.map(([etiqueta, valor], i) => {
            const cifra = crear('div', 'cifra aparece');
            cifra.style.setProperty('--orden', i);
            cifra.append(crear('b', '', valor), crear('span', '', etiqueta));
            return cifra;
        }));
    }

    // ── Gráficas (Chart.js) ──
    Chart.defaults.font.family = "'Geologica', sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = COLORES.texto;
    if (sinMovimiento) Chart.defaults.animation = false;

    // Línea vertical que sigue al puntero
    Chart.register({
        id: 'cruceta',
        afterDraw(chart) {
            const activo = chart.tooltip?.getActiveElements?.()[0];
            if (!activo || chart.config.type !== 'line') return;
            const { ctx, chartArea } = chart;
            ctx.save();
            ctx.strokeStyle = '#9DB2B4';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(activo.element.x, chartArea.top);
            ctx.lineTo(activo.element.x, chartArea.bottom);
            ctx.stroke();
            ctx.restore();
        },
    });

    const graficos = {};

    function pintarGrafico(id, tipo, etiquetas, series, formato) {
        const canvas = document.getElementById(id);
        const hayDatos = series.some(s => s.data.some(v => v));
        let vacio = canvas.parentElement.querySelector('.sin-datos');
        if (!hayDatos && !vacio) { vacio = crear('div', 'sin-datos', TEXTOS.sinDatos); canvas.parentElement.append(vacio); }
        if (hayDatos && vacio) vacio.remove();

        pintarTablaGrafico(id, etiquetas, series, formato);

        if (graficos[id]) {
            const g = graficos[id];
            g.data.labels = etiquetas;
            series.forEach((s, i) => { g.data.datasets[i].data = s.data; });
            g.update();
            return;
        }

        graficos[id] = new Chart(canvas, {
            type: tipo,
            data: { labels: etiquetas, datasets: series },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                animation: {
                    duration: 900,
                    easing: 'easeOutQuart',
                    // Las barras y los puntos salen uno detrás de otro, de izquierda a derecha
                    delay: ctx => ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * Math.min(24, 700 / etiquetas.length) : 0,
                },
                plugins: {
                    legend: { display: series.length > 1, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 16 } },
                    tooltip: {
                        backgroundColor: '#123437',
                        padding: 10,
                        usePointStyle: true,
                        callbacks: { label: ctx => ` ${formatear(ctx.parsed.y, formato)} · ${ctx.dataset.label}` },
                    },
                },
                scales: {
                    x: {
                        stacked: tipo === 'bar',
                        grid: { display: false },
                        border: { color: COLORES.rejilla },
                        ticks: { autoSkip: true, maxTicksLimit: 12, maxRotation: 0 },
                    },
                    y: {
                        stacked: tipo === 'bar',
                        beginAtZero: true,
                        grid: { color: COLORES.rejilla },
                        border: { display: false },
                        ticks: { precision: 0, maxTicksLimit: 6, callback: v => formato === 'euros' ? nfEuros.format(v) : nf.format(v) },
                    },
                },
            },
        });
    }

    const serieBarras = (nombre, valores, tono) => ({
        label: nombre, data: valores, backgroundColor: tono, hoverBackgroundColor: tono,
        borderColor: '#fff', borderWidth: { top: 2 }, borderSkipped: false, borderRadius: 3, maxBarThickness: 24,
    });
    const serieLinea = (nombre, valores, tono, relleno) => ({
        label: nombre, data: valores, borderColor: tono, backgroundColor: relleno ? tono + '1A' : tono, fill: relleno ? 'origin' : false,
        borderWidth: 2, tension: .25, borderCapStyle: 'round', borderJoinStyle: 'round',
        pointRadius: 0, pointHoverRadius: 5, pointHoverBorderWidth: 2, pointHoverBorderColor: '#fff', pointHoverBackgroundColor: tono, pointStyle: 'circle',
    });

    /** Cada gráfica tiene al lado sus datos en una tabla. */
    function pintarTablaGrafico(id, etiquetas, series, formato) {
        const caja = document.querySelector(`[data-tabla="${id}"]`);
        const tabla = crear('table', 'tabla');
        const cabecera = crear('tr');
        cabecera.append(crear('th', '', TEXTOS.periodoFecha), ...series.map(s => crear('th', 'num', s.label)));
        const thead = crear('thead');
        thead.append(cabecera);
        const cuerpo = crear('tbody');
        etiquetas.forEach((etiqueta, i) => {
            const fila = crear('tr');
            fila.append(crear('td', '', etiqueta), ...series.map(s => crear('td', 'num', formatear(s.data[i], formato))));
            cuerpo.append(fila);
        });
        tabla.append(thead, cuerpo);
        caja.replaceChildren(tabla);
    }

    // ── Mapa de calor ──
    const tip = crear('div', 'aviso-tip');
    tip.hidden = true;
    document.body.append(tip);

    function mostrarTip(celda, x, y) {
        tip.replaceChildren(crear('b', '', celda.dataset.valor), ` · ${celda.dataset.texto}`);
        tip.hidden = false;
        const ancho = tip.offsetWidth;
        tip.style.left = Math.max(8, Math.min(innerWidth - ancho - 8, x - ancho / 2)) + 'px';
        tip.style.top = Math.max(8, y - 38) + 'px';
    }

    /** Un solo tono, de claro (pocas citas) a oscuro (muchas). */
    function tonoMapa(valor, maximo) {
        if (!valor) return '#EEF4F4';
        const t = 0.15 + 0.85 * (valor / maximo);
        const mezcla = (a, b) => Math.round(a + (b - a) * t);
        return `rgb(${mezcla(229, 11)}, ${mezcla(243, 79)}, ${mezcla(244, 85)})`;
    }

    function pintarMapa() {
        const mapa = document.getElementById('mapa');
        const { dias, horas, valores, maximo } = datos.citas.mapa;
        mapa.replaceChildren();
        mapa.style.gridTemplateColumns = `max-content repeat(${horas.length}, minmax(26px, 1fr))`;
        mapa.append(crear('span'));
        horas.forEach(h => mapa.append(crear('span', 'mapa-hora', h.slice(0, 2))));

        dias.forEach((dia, d) => {
            mapa.append(crear('span', 'mapa-dia', dia));
            horas.forEach((hora, h) => {
                const celda = crear('button', 'celda');
                const valor = valores[d][h];
                celda.type = 'button';
                celda.style.background = tonoMapa(valor, maximo);
                celda.style.setProperty('--orden', d + h);
                celda.dataset.valor = nf.format(valor);
                celda.dataset.texto = `${dia}, ${hora}`;
                celda.setAttribute('aria-label', `${dia}, ${hora}. ${TEXTOS.citas}: ${nf.format(valor)}`);
                mapa.append(celda);
            });
        });
    }

    const zonaMapa = document.getElementById('mapa');
    zonaMapa.addEventListener('pointermove', e => { if (e.target.dataset.texto) mostrarTip(e.target, e.clientX, e.clientY); else tip.hidden = true; });
    zonaMapa.addEventListener('pointerleave', () => { tip.hidden = true; });
    zonaMapa.addEventListener('focusin', e => {
        if (!e.target.dataset.texto) return;
        const r = e.target.getBoundingClientRect();
        mostrarTip(e.target, r.left + r.width / 2, r.top);
    });
    zonaMapa.addEventListener('focusout', () => { tip.hidden = true; });

    // ── Tablas ──
    const ordenServicios = { campo: 'citas', sentido: -1 };

    function pintarTablaServicios() {
        const cuerpo = document.querySelector('#tabla-servicios tbody');
        const { campo, sentido } = ordenServicios;
        const filas = [...datos.citas.servicios].sort((a, b) =>
            (typeof a[campo] === 'string' ? a[campo].localeCompare(b[campo], idioma) : a[campo] - b[campo]) * sentido);
        cuerpo.replaceChildren();
        if (!filas.length) {
            const td = crear('td', 'vacio', TEXTOS.sinDatos);
            td.colSpan = 6;
            const tr = crear('tr');
            tr.append(td);
            cuerpo.append(tr);
            return;
        }
        filas.forEach(s => {
            const tr = crear('tr');
            tr.append(
                crear('td', '', s.titulo), crear('td', '', s.tipo),
                crear('td', 'num', nf.format(s.citas)), crear('td', 'num', nf.format(s.realizadas)),
                crear('td', 'num', formatear(s.cancelacion, 'porcentaje')), crear('td', 'num', formatear(s.ingresos, 'euros')),
            );
            cuerpo.append(tr);
        });
    }

    document.querySelectorAll('#tabla-servicios th[data-orden]').forEach(th => {
        th.tabIndex = 0;
        const ordenar = () => {
            const campo = th.dataset.orden;
            ordenServicios.sentido = ordenServicios.campo === campo ? -ordenServicios.sentido : (['titulo', 'tipo'].includes(campo) ? 1 : -1);
            ordenServicios.campo = campo;
            document.querySelectorAll('#tabla-servicios th').forEach(o => o.removeAttribute('aria-sort'));
            th.setAttribute('aria-sort', ordenServicios.sentido === 1 ? 'ascending' : 'descending');
            pintarTablaServicios();
        };
        th.addEventListener('click', ordenar);
        th.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ordenar(); } });
    });

    function pintarTablaTop() {
        const cuerpo = document.querySelector('#tabla-top tbody');
        cuerpo.replaceChildren();
        if (!datos.clientes.top.length) {
            const td = crear('td', 'vacio', TEXTOS.sinDatos);
            td.colSpan = 4;
            const tr = crear('tr');
            tr.append(td);
            cuerpo.append(tr);
            return;
        }
        datos.clientes.top.forEach(c => {
            const tr = crear('tr');
            const nombre = crear('td');
            const enlace = crear('a', '', c.nombre);
            enlace.href = c.url;
            nombre.append(enlace);
            tr.append(nombre, crear('td', '', c.nivel), crear('td', 'num', nf.format(c.citas)), crear('td', 'num', formatear(c.gasto, 'euros')));
            cuerpo.append(tr);
        });
    }

    // ── Pestañas ──
    const pintores = {
        citas() {
            const c = datos.citas;
            pintarCifras('citas', [
                [TEXTOS.totalCitas, nf.format(c.estados.reduce((s, e) => s + e.valor, 0))],
                [TEXTOS.antelacion, c.antelacion === null ? '—' : `${nf.format(c.antelacion)} ${TEXTOS.dias}`],
                [TEXTOS.horaPico, c.horaPico ?? '—'],
            ]);
            pintarGrafico('g-citas', 'bar', c.serie.etiquetas,
                c.serie.estados.map(e => serieBarras(e.nombre, e.valores, COLORES[e.clave])), 'numero');
            pintarSegmentos(document.querySelector('[data-segmentos="estados"]'), c.estados, COLORES);
            pintarMapa();
            pintarTablaServicios();
        },
        ingresos() {
            const i = datos.ingresos;
            pintarCifras('ingresos', [
                [TEXTOS.cobros, formatear(i.cifras.cobrado, 'euros')],
                [TEXTOS.devoluciones, formatear(i.cifras.devuelto, 'euros')],
                [TEXTOS.numPagos, nf.format(i.cifras.pagos)],
                [TEXTOS.descuentos, formatear(i.cifras.descuentos, 'euros')],
            ]);
            pintarGrafico('g-ingresos', 'line', i.serie.etiquetas, [
                serieLinea(TEXTOS.cobrado, i.serie.cobrado, COLORES.principal, true),
                serieLinea(TEXTOS.devuelto, i.serie.devuelto, COLORES.contraste, false),
            ], 'euros');
            pintarBonos();
        },
        clientes() {
            const c = datos.clientes;
            pintarCifras('clientes', [
                [TEXTOS.clientesPeriodo, nf.format(c.total)],
                [TEXTOS.recurrentes, formatear(c.cifras.recurrentes, 'porcentaje')],
                [TEXTOS.citasCliente, nf.format(c.cifras.citasCliente)],
                [TEXTOS.cuestionario, formatear(c.cifras.cuestionario, 'porcentaje')],
            ]);
            pintarGrafico('g-clientes', 'bar', c.serie.etiquetas, [serieBarras(TEXTOS.altas, c.serie.valores, COLORES.principal)], 'numero');
            pintarTablaTop();
        },
        agenda() {
            const a = datos.agenda;
            pintarCifras('agenda', [
                [TEXTOS.abiertas, nf.format(a.cifras.abiertas)],
                [TEXTOS.realizadas, nf.format(a.cifras.realizadas)],
                [TEXTOS.sinValidar, nf.format(a.cifras.sinValidar)],
                [TEXTOS.asistencia, formatear(a.cifras.asistencia, 'porcentaje')],
            ]);
            pintarSegmentos(document.querySelector('[data-segmentos="franjas"]'), a.franjas, TONOS_FRANJAS);
        },
    };

    function pintarBonos() {
        const b = datos.ingresos.bonos;
        const caja = document.getElementById('bonos');
        caja.replaceChildren();
        if (!b.vendidos) { caja.append(crear('p', 'sin-datos', TEXTOS.sinBonos)); return; }

        const cifras = crear('div', 'cifras');
        cifras.style.marginBottom = '.75rem';
        [[TEXTOS.vendidos, b.vendidos], [TEXTOS.activos, b.activos]].forEach(([t, v]) => {
            const cifra = crear('div', 'cifra');
            cifra.style.boxShadow = 'none';
            cifra.style.padding = '0';
            cifra.append(crear('b', '', nf.format(v)), crear('span', '', t));
            cifras.append(cifra);
        });
        const uso = b.sesiones ? b.usadas * 100 / b.sesiones : 0;
        const medidor = crear('div', 'medidor');
        const relleno = crear('div', 'barra-relleno');
        medidor.append(relleno);
        const texto = crear('div', 'barra-texto');
        texto.append(crear('span', '', TEXTOS.sesiones), crear('strong', '', `${nf.format(b.usadas)} / ${nf.format(b.sesiones)}`));
        caja.append(cifras, texto, medidor);
        requestAnimationFrame(() => requestAnimationFrame(() => { relleno.style.width = uso + '%'; }));
    }

    const botones = [...document.querySelectorAll('#pestanas [data-pestana]')];
    const paneles = [...document.querySelectorAll('[data-panel]')];
    const marca = document.getElementById('pestanas-marca');
    let pestana = botones.some(b => '#' + b.dataset.pestana === location.hash) ? location.hash.slice(1) : 'citas';

    function moverMarca() {
        const boton = botones.find(b => b.dataset.pestana === pestana);
        marca.style.width = boton.offsetWidth + 'px';
        marca.style.transform = `translateX(${boton.offsetLeft}px)`;
    }

    function pintarPestana() {
        const panel = paneles.find(p => p.dataset.panel === pestana);
        panel.querySelectorAll('[data-barras]').forEach(pintarBarras);
        panel.querySelectorAll('[data-agrupacion]').forEach(el => { el.textContent = datos.periodo.agrupacion; });
        pintores[pestana]();
    }

    function abrirPestana(nombre) {
        pestana = nombre;
        botones.forEach(b => {
            const activa = b.dataset.pestana === nombre;
            b.setAttribute('aria-selected', activa);
            b.tabIndex = activa ? 0 : -1;
        });
        paneles.forEach(p => {
            p.hidden = p.dataset.panel !== nombre;
            if (p.hidden) return;
            // Reinicia la entrada escalonada y dibuja las gráficas desde cero para que se animen
            p.querySelectorAll('.aparece').forEach(el => { el.style.animation = 'none'; el.offsetWidth; el.style.animation = ''; });
            p.querySelectorAll('canvas').forEach(c => { graficos[c.id]?.destroy(); delete graficos[c.id]; });
            p.querySelectorAll('[data-barras]').forEach(c => { c._anchos = {}; });
        });
        moverMarca();
        pintarPestana();
    }

    botones.forEach((boton, i) => {
        boton.addEventListener('click', () => {
            history.replaceState(null, '', '#' + boton.dataset.pestana);
            abrirPestana(boton.dataset.pestana);
        });
        boton.addEventListener('keydown', e => {
            const salto = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (!salto) return;
            e.preventDefault();
            const siguiente = botones[(i + salto + botones.length) % botones.length];
            siguiente.focus();
            siguiente.click();
        });
    });
    addEventListener('resize', moverMarca);

    // ── Filtros: al cambiar uno se piden los datos y todo se anima hasta los nuevos valores ──
    const avisoError = document.getElementById('filtros-aviso');
    const campoPeriodo = document.getElementById('f-periodo');
    const campoTipo = document.getElementById('f-tipo');
    const campoServicio = document.getElementById('f-servicio');
    let peticion = null;
    let espera = null;

    function pintarPeriodo() {
        document.getElementById('periodo-texto').textContent = datos.periodo.texto;
        document.getElementById('periodo-comparado').textContent = datos.periodo.comparado ? `(${TEXTOS.comparado} ${datos.periodo.comparado})` : '';
    }

    function ajustarCampos() {
        form.querySelectorAll('[data-solo-rango]').forEach(el => { el.hidden = campoPeriodo.value !== 'rango'; });
        // En «Servicio» solo se ofrecen los del tipo elegido
        [...campoServicio.options].forEach(o => {
            const encaja = !o.value || !campoTipo.value || o.dataset.tipo === campoTipo.value;
            o.hidden = o.disabled = !encaja;
            if (!encaja && o.selected) campoServicio.value = '';
        });
    }

    function parametros() {
        const p = new URLSearchParams();
        new FormData(form).forEach((valor, clave) => {
            if (!valor) return;
            if ((clave === 'desde' || clave === 'hasta') && campoPeriodo.value !== 'rango') return;
            p.set(clave, valor);
        });
        return p;
    }

    async function aplicarFiltros() {
        peticion?.abort();
        peticion = new AbortController();
        const actual = peticion;
        const consulta = parametros().toString();
        raiz.classList.add('cargando');
        avisoError.hidden = true;
        try {
            const respuesta = await fetch(form.dataset.datos + '?' + consulta, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: actual.signal,
            });
            if (!respuesta.ok) throw new Error(respuesta.status);
            datos = await respuesta.json();
            history.replaceState(null, '', form.action + (consulta ? '?' + consulta : '') + location.hash);
            pintarPeriodo();
            pintarKpis();
            paneles.forEach(p => p.querySelectorAll('[data-barras]').forEach(c => { if (p.hidden) c._anchos = {}; }));
            pintarPestana();
        } catch (error) {
            if (error.name === 'AbortError') return;
            avisoError.hidden = false;
        }
        if (actual === peticion) raiz.classList.remove('cargando');
    }

    form.addEventListener('change', e => {
        if (e.target.id === 'f-buscar') return;
        ajustarCampos();
        // Con fechas personalizadas se espera a tener alguna fecha
        if (campoPeriodo.value === 'rango' && !form.desde.value && !form.hasta.value) return;
        aplicarFiltros();
    });
    document.getElementById('f-buscar').addEventListener('input', () => {
        clearTimeout(espera);
        espera = setTimeout(aplicarFiltros, 350);
    });
    form.addEventListener('submit', e => {
        e.preventDefault();
        clearTimeout(espera);
        aplicarFiltros();
    });
    document.getElementById('filtros-limpiar').addEventListener('click', e => {
        e.preventDefault();
        form.querySelectorAll('input').forEach(i => { i.value = ''; });
        form.querySelectorAll('select').forEach(s => { s.selectedIndex = 0; });
        campoPeriodo.value = '30d';
        ajustarCampos();
        aplicarFiltros();
    });

    // Arranque
    ajustarCampos();
    pintarPeriodo();
    pintarKpis();
    abrirPestana(pestana);
    document.fonts?.ready.then(moverMarca);
})();
</script>
