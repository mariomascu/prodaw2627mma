<?php

namespace Database\Seeders;

use App\Models\Version;
use Illuminate\Database\Seeder;

/**
 * Historial de versiones desde el nacimiento del proyecto.
 * Se puede ejecutar varias veces: solo añade las versiones que falten.
 *   php artisan db:seed --class=VersionSeeder
 */
class VersionSeeder extends Seeder
{
    public function run(): void
    {
        $versiones = [
            ['0.0.1', '2026-10-05', [
                'Proyecto inicial: Laravel 13 con Breeze.',
                'Portada, servicios, tarifas, reserva mediante cuestionario y «Mis citas».',
                'Páginas informativas: contacto, dónde estamos, acerca de y textos legales.',
            ]],
            ['0.0.2', '2026-10-05', [
                'Despliegue en Vercel.',
                'Base de datos PostgreSQL en Neon.',
            ]],
            ['0.0.3', '2026-10-05', [
                'La raíz del sitio ejecuta Laravel en Vercel.',
                'La función de Vercel se ejecuta en Londres, junto a la base de datos.',
            ]],
            ['0.0.4', '2026-10-05', [
                'Los errores de producción se registran en una sola línea en los logs de Vercel.',
            ]],
            ['0.0.5', '2026-10-05', [
                'Conexión a Neon desde Vercel sin soporte SNI.',
            ]],
            ['0.0.6', '2026-10-07', [
                'Portada: tarjetas de acceso en una fila en escritorio y en dos filas en móvil.',
                'Márgenes corregidos en la versión móvil.',
                'Dirección real en «Dónde estamos» y textos de yoguifit.com en «Acerca de», «Aviso legal» y «Política de privacidad».',
            ]],
            ['0.0.7', '2026-10-07', [
                'Imágenes de los servicios añadidas a public/img.',
            ]],
            ['0.0.8', '2026-10-08', [
                'Las tarjetas de servicios muestran su imagen con animación de carga.',
            ]],
            ['0.0.9', '2026-10-12', [
                'La reserva se hace desde cada servicio; se elimina la pestaña «Reservar».',
                'Botón «Reservar servicio» en la portada.',
                'Cuestionario de perfil una sola vez, al registrarse.',
                'Panel de administración: estadísticas, clientes y gestión de servicios.',
                'Imágenes de los servicios guardadas en PostgreSQL.',
                'Inicio de sesión con correo o nombre de usuario.',
            ]],
            ['0.0.10', '2026-10-12', [
                'Todos los mensajes de error, registro y validación en español.',
            ]],
            ['0.0.11', '2026-10-12', [
                'Panel de configuración para el administrador: versiones, idiomas y datos del centro.',
                'Menú lateral con el nombre del usuario, la versión de la aplicación y «Cerrar sesión».',
                'Los datos de contacto del centro se gestionan desde el panel.',
            ]],
            ['0.0.12', '2026-10-12', [
                'Aplicación traducida al inglés, alemán y portugués de Brasil, además del español.',
                'Selector de idioma con banderas en el header, el menú lateral y el pie de página.',
                'Traducción del contenido de los servicios desde el panel de administración.',
                'Textos legales y «Acerca de» en los cuatro idiomas.',
            ]],
            ['0.0.13', '2026-10-12', [
                'Portada: fondo de mandala en el hero, botones en verde turquesa y nombre «YoguiFit» en turquesa.',
                'Logotipo de YoguiFit monocromo delante del nombre en la barra de menú, en la portada y en el acceso.',
            ]],
            ['0.0.14', '2026-10-12', [
                'Botón con un ojo para mostrar u ocultar la contraseña en todos los formularios.',
            ]],
            ['0.0.15', '2026-10-12', [
                'Agenda: el administrador abre los meses y se crean las horas según el horario del centro.',
                'Horario del centro configurable (lunes a viernes 10:00–14:00 y 16:00–21:00; sábados 09:00–14:00).',
                'Masajes y yoga se reservan eligiendo día y hora en un calendario; la reserva queda confirmada al momento.',
                'Las horas reservadas dejan de estar disponibles; los masajes largos ocupan las horas que necesitan.',
                'El cliente puede pedir un cambio de cita (lo aprueba el administrador) y cancelar con 24 horas de antelación.',
                'El administrador puede bloquear horas, cancelar citas y aprobar o rechazar cambios.',
            ]],
            ['0.0.16', '2026-10-12', [
                'Niveles de fidelidad: Bronze (más de 10 sesiones, 10 %), Silver (más de 20, 15 %) y Gold (más de 30, 20 %).',
                'Panel de clientes: columna de nombre más ancha, nivel y número de sesiones.',
                'Servicios y tarifas ordenados: masajes, yoga y cursos.',
                'El menú lateral muestra solo la bandera de cada idioma.',
            ]],
            ['0.0.17', '2026-10-13', [
                'Mensaje de confirmación antes de reservar: la cita solo pasa a «Mis citas» al confirmarla.',
                'Código QR en cada cita confirmada con los datos de la cita.',
                'Lector de QR para el administrador (icono junto al menú): abre la cámara, muestra la cita y la clienta y valida la sesión como realizada.',
                'Letrero salmón «Consigue un X % de descuento con tu nivel…» y página que explica los niveles Bronze, Silver y Gold.',
                'Selector de idioma: solo banderas en el pie, el desplegable del header se cierra al pulsar fuera y en el menú lateral solo aparece en móvil.',
            ]],
            ['0.0.18', '2026-10-17', [
                'Registro e inicio de sesión con Google («Continuar con Google»).',
                'Si ya existía una cuenta con el mismo correo, se enlaza con Google.',
                'El menú lateral ya no muestra el selector de idioma (se elige en el header y en el pie).',
            ]],
            ['0.0.19', '2026-10-17', [
                'Las páginas de acceso, registro y perfil ya no ponen el foco en ningún campo al cargarse (en el móvil no se abre el teclado solo).',
                'En el móvil, al tocar un campo la pantalla sube para dejarlo arriba con el siguiente campo a la vista.',
            ]],
            ['0.0.20', '2026-10-18', [
                'Pago con Stripe (modo de prueba) al reservar masajes y yoga; la hora queda apartada 30 minutos mientras se paga.',
                'Yoga: se paga el pack completo y se crea un bono; cada clase validada con el QR resta una sesión.',
                'Cursos: se pagan después de que la administradora los acepte.',
                'Al cancelar una cita pagada se devuelve el dinero automáticamente (las clases de yoga vuelven al bono).',
                'Webhook de Stripe: el pago se confirma en cuanto el cliente termina de pagar, aunque cierre la pestaña.',
            ]],
            ['0.0.21', '2026-10-18', [
                'Correo de bienvenida al registrarse (también con Google).',
                'Correo de reserva confirmada con todos los datos de la cita y el código QR incrustado (y adjunto).',
                'Correo con los nuevos datos cuando se aprueba un cambio de cita.',
                'Los correos se envían con Brevo y en el idioma de cada cliente.',
            ]],
            ['0.0.22', '2026-11-04', [
                'Panel de estadísticas completo: citas, ingresos, clientes y agenda, con comparación frente al periodo anterior.',
                'Filtros por periodo, tipo de servicio, servicio, estado, sexo, objetivo y búsqueda de cliente.',
                'Gráficas, contadores y mapa de calor animados que se actualizan sin recargar la página.',
                'La administradora puede editar y eliminar clientes; al eliminar una cuenta, sus citas quedan anonimizadas.',
                'Tabla de clientes reorganizada, con iconos y leyenda para el objetivo y la frecuencia.',
                'Agenda con los nombres sobre un fondo suave y filas alternas.',
                'Las versiones ya no se registran desde Configuración: el historial solo se consulta.',
            ]],
            ['0.0.23', '2026-11-04', [
                'Servicios se puede ver en tarjetas o en lista; la lista muestra todos los servicios agrupados por tipo.',
                'Se quita la página de Tarifas, redundante con Servicios: su dirección lleva ahora a la vista de lista.',
                'Tarjetas de servicio con el precio más grande y el botón «Lo quiero» en verde y de todo el ancho.',
                'El botón del menú muestra solo las tres líneas.',
            ]],
            ['0.0.24', '2026-11-15', [
                'Portada nueva inspirada en yoguifit.com, con un slider de fotos en la cabecera (pausa, flechas, puntos, teclado y deslizar en el móvil) y secciones de masajes, bienvenida, niveles, cursos, opiniones y regalos.',
                'Los cursos avisan de que solo se imparten con un grupo mínimo de alumnos y de que cada plaza la admite la administradora.',
                'Menú transparente al empezar que se vuelve translúcido, con efecto cristal, al bajar; logotipo más grande y contenido de un ancho máximo de 1300 px.',
                'Pie de página nuevo con el logotipo, los datos de contacto y los enlaces; debajo, el copyright y los idiomas.',
                'Cabeceras con foto en Servicios, Contacto, Mis citas y Niveles; los títulos van en mayúsculas, a la izquierda y con un separador.',
                'Fuente Raleway en toda la web, también en los correos y en el panel.',
                '«Acerca de» rediseñada con la foto de Vanessa y la cita a toda pantalla.',
                'Niveles de fidelidad con una escala de progreso, también en la portada.',
                'Formulario de contacto que envía el mensaje por correo al centro.',
                'Contacto, Dónde estamos y las páginas legales sin tarjetas blancas; se corrige el error que impedía ver el aviso legal y la política de privacidad.',
                'Protección de datos: aceptación de la política al registrarse, descarga de todos los datos desde «Mi perfil», baja también para las cuentas de Google y política de privacidad completa.',
                'Seguridad: cabeceras HTTP de protección y cookie de sesión solo por HTTPS.',
                'Accesibilidad: enlace para saltar al contenido, foco visible, más contraste, menú lateral usable con el teclado y respeto a la opción de reducir movimiento.',
                'Imágenes en WebP y sin duplicados: más calidad y menos peso.',
            ]],
        ];

        foreach ($versiones as [$numero, $fecha, $cambios]) {
            Version::firstOrCreate(['numero' => $numero], [
                'fecha' => $fecha,
                'cambios' => implode("\n", $cambios),
            ]);
        }
    }
}
