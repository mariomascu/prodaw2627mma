<?php

namespace App\Http\Controllers;

use App\Models\Servicio;

class HomeController extends Controller
{
    /**
     * Portada. Le pasa a la vista:
     * - $diapositivas: las imágenes y textos del slider del hero (public/img/…).
     *   'foco' es la parte de la foto que se ve al recortarla; 'foco_movil' (opcional), la del móvil.
     *   El slider lo mueve resources/js/hero-slider.js (JavaScript propio, sin librerías).
     * - $masajes: los tres primeros masajes del catálogo (los mismos que en /servicios).
     * - $hayCursos: si hay algún curso publicado, para enlazar el aviso de admisión.
     * - $nivel y $siguiente: nivel de fidelidad del cliente con sesión iniciada (sección de niveles).
     */
    public function index()
    {
        $diapositivas = [
            [
                'imagen'   => 'img/home/banner-home-terapeuta.webp',
                'alt'      => __('Masajista aplicando presión con las palmas sobre la espalda de una clienta tumbada en la camilla'),
                'antetitulo' => __('Masajes en la Axarquía'),
                'titulo'   => __('Masaje Thai Fusión'),
                'texto'    => __('Nuestro método propio: estiramientos del masaje tailandés y técnicas de terapia deportiva en una sola sesión.'),
                'boton'    => __('Reserva tu cita'),
                'enlace'   => route('servicios', ['tipo' => 'masajes']),
                'foco'     => 'center 40%',
            ],
            [
                'imagen'   => 'img/masaje_piernas_pies_relax.webp',
                'alt'      => __('Manos de la terapeuta masajeando el gemelo de una pierna'),
                'antetitulo' => __('Experiencia en sillón'),
                'titulo'   => __('Piernas ligeras, mente en calma'),
                'texto'    => __('Relajación de piernas y pies que alivia el cansancio y mejora la circulación.'),
                'boton'    => __('Ver masajes'),
                'enlace'   => route('servicios', ['tipo' => 'masajes']),
                'foco'     => 'center 45%',
            ],
            [
                'imagen'   => 'img/yoga_pack_full.webp',
                'alt'      => __('Tres alumnas meditando sentadas sobre esterillas en una sala luminosa'),
                'antetitulo' => __('Yoga terapéutico'),
                'titulo'   => __('Respira, estira, equilibra'),
                'texto'    => __('Clases adaptadas a todos los niveles, sueltas o con bono.'),
                'boton'    => __('Ver clases de yoga'),
                'enlace'   => route('servicios', ['tipo' => 'yoga']),
                'foco'     => 'center 35%',
                'foco_movil' => '84% 35%', // en móvil se ve la alumna de la derecha
            ],
            [
                'imagen'   => 'img/home/banner-home-terapeuta-thai-fusion.webp',
                'alt'      => __('Alumna practicando una técnica de masaje Thai sobre una camilla durante una formación'),
                'antetitulo' => __('Formaciones'),
                'titulo'   => __('Aprende el método Thai Fusión'),
                'texto'    => __('Cursos para profesionales. Las plazas se confirman al completar el grupo mínimo.'),
                'boton'    => __('Cómo funcionan los cursos'),
                'enlace'   => '#cursos',
                'foco'     => 'center 30%',
            ],
        ];

        $masajes = Servicio::with('traducciones')->where('tipo', 'masajes')->orderBy('orden')->take(3)->get();
        $hayCursos = Servicio::where('tipo', 'cursos')->exists();

        $user = auth()->user();
        $sesiones = $user?->sesionesReservadas();
        $nivel = $user?->nivel($sesiones);
        $siguiente = $user?->siguienteNivel($sesiones);

        return view('home', compact('diapositivas', 'masajes', 'hayCursos', 'sesiones', 'nivel', 'siguiente'));
    }

    /** Página que explica los niveles de fidelidad y, si hay sesión, el progreso del cliente. */
    public function niveles()
    {
        $user = auth()->user();
        $sesiones = $user?->sesionesReservadas();

        return view('info.niveles', [
            'sesiones'  => $sesiones,
            'nivel'     => $user?->nivel($sesiones),
            'siguiente' => $user?->siguienteNivel($sesiones),
        ]);
    }

    public function dondeEstamos()
    {
        return view('info.donde_estamos');
    }

    public function nosotros()
    {
        return view('info.nosotros');
    }

    // Datos del proyecto: alumno, centro y curso
    public function acercaDe()
    {
        return view('info.acerca_de');
    }

    public function avisoLegal()
    {
        return view('info.aviso_legal');
    }

    public function politicaPrivacidad()
    {
        return view('info.politica_privacidad');
    }

    public function terminosCondiciones()
    {
        return view('info.terminos_condiciones');
    }
}
