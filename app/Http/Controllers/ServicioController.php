<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\Request;

class ServicioController extends Controller
{
    public function index(Request $request)
    {
        $tipo = $request->get('tipo', 'masajes');
        if (! array_key_exists($tipo, Servicio::TIPOS)) {
            $tipo = 'masajes';
        }

        // Vista elegida: tarjetas de un tipo o lista con todos. Se recuerda durante la sesión.
        if (in_array($request->get('vista'), ['tarjetas', 'lista'], true)) {
            session(['servicios_vista' => $request->get('vista')]);
        }
        $vista = session('servicios_vista', 'tarjetas');

        $servicios = Servicio::with('traducciones')
            ->when($vista === 'tarjetas', fn ($q) => $q->where('tipo', $tipo))
            ->orderBy('orden')
            ->get();

        return view('servicios.index', compact('servicios', 'tipo', 'vista'));
    }
}
