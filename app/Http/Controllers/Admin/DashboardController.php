<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Servicio;
use App\Services\Estadisticas;
use Illuminate\Http\Request;

/** Portada del panel: estadísticas con filtros. */
class DashboardController extends Controller
{
    public function index(Request $request, Estadisticas $estadisticas)
    {
        $filtros = Estadisticas::filtros($request);

        return view('admin.dashboard', [
            'filtros'      => $filtros,
            'datos'        => $estadisticas->calcular($filtros),
            'ahora'        => $estadisticas->ahora(),
            'servicios'    => Servicio::with('traducciones')->orderBy('orden')->get(),
            'ultimasCitas' => Cita::with(['user', 'servicio'])->latest()->take(8)->get(),
        ]);
    }

    /** Las mismas estadísticas en JSON: el panel las pide al cambiar un filtro, sin recargar. */
    public function datos(Request $request, Estadisticas $estadisticas)
    {
        return response()->json($estadisticas->calcular(Estadisticas::filtros($request)));
    }
}
