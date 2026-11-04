<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $buscar = $request->get('buscar');

        $clientes = User::where('is_admin', false)
            ->when($buscar, function ($q) use ($buscar) {
                $q->where(function ($q) use ($buscar) {
                    $q->whereLike('name', "%{$buscar}%")
                      ->orWhereLike('email', "%{$buscar}%")
                      ->orWhereLike('telefono', "%{$buscar}%");
                });
            })
            ->withCount(['citas as sesiones_count' => fn ($q) => $q->where('estado', '!=', 'cancelada')])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.clientes.index', compact('clientes', 'buscar'));
    }

    public function show(User $cliente)
    {
        abort_if($cliente->is_admin, 404);

        $citas = $cliente->citas()->with('servicio', 'solicitudPendiente', 'pago', 'bono')
            ->orderByRaw('inicio is null')
            ->orderByDesc('inicio')
            ->orderByDesc('created_at')
            ->get();

        $bonos = $cliente->bonos()->with('servicio')->where('estado', 'activo')->latest()->get();

        return view('admin.clientes.show', compact('cliente', 'citas', 'bonos'));
    }

    public function edit(User $cliente)
    {
        abort_if($cliente->is_admin, 404);

        return view('admin.clientes.form', compact('cliente'));
    }

    public function update(Request $request, User $cliente)
    {
        abort_if($cliente->is_admin, 404);

        $datos = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($cliente)],
            'telefono'   => ['nullable', 'string', 'max:30'],
            'sexo'       => ['nullable', Rule::in(array_keys(User::SEXOS))],
            'objetivo'   => ['nullable', Rule::in(array_keys(User::OBJETIVOS))],
            'frecuencia' => ['nullable', Rule::in(array_keys(User::FRECUENCIAS))],
            'idioma'     => ['nullable', Rule::in(array_keys(Ajuste::IDIOMAS))],
        ]);

        $cliente->fill($datos);

        if ($cliente->isDirty('email')) {
            $cliente->email_verified_at = null;
        }

        // El cuestionario cuenta como respondido solo si tiene las tres respuestas
        $cliente->perfil_completado_at = $cliente->sexo && $cliente->objetivo && $cliente->frecuencia
            ? ($cliente->perfil_completado_at ?? now())
            : null;

        $cliente->save();

        return redirect()->route('admin.clientes.show', $cliente)->with('success', __('Cliente actualizado.'));
    }

    /**
     * Elimina la cuenta y sus bonos; sus citas y pagos se conservan anonimizados para el historial.
     * No se permite si tiene citas por resolver: cancelarlas libera horas y devuelve el dinero,
     * y eso tiene que decidirlo la administradora cita a cita.
     */
    public function destroy(User $cliente)
    {
        abort_if($cliente->is_admin, 404);

        if ($numero = $cliente->citasPorResolver()) {
            return redirect()->route('admin.clientes.show', $cliente)->with('error', __(
                'No se puede eliminar: tiene citas por resolver (:numero). Cancélalas o responde a sus solicitudes primero.',
                ['numero' => $numero]
            ));
        }

        $nombre = $cliente->name;
        $cliente->eliminarYAnonimizar();

        return redirect()->route('admin.clientes.index')->with('success', __('Cliente :nombre eliminado.', ['nombre' => $nombre]));
    }
}
