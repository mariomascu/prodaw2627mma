<?php

namespace Database\Seeders;

use App\Models\Cita;
use App\Models\Franja;
use App\Models\Ocupacion;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Completa los clientes de demostración (correo @demo.yoguifit.test) para enseñar los niveles de fidelidad:
 *
 *  - Pone a todos la misma contraseña para poder entrar con ellos.
 *  - Sube a 2 clientes a Gold, 2 a Silver y deja 3 en Bronze, añadiendo masajes ya realizados en las horas
 *    libres pasadas de la agenda.
 *  - Da a cada uno al menos una cita futura, para que su insignia se vea en Panel → Agenda.
 *
 * Solo añade lo que falta: si se ejecuta otra vez, no duplica nada.
 *
 *   php artisan db:seed --class=DemoNivelesSeeder
 */
class DemoNivelesSeeder extends Seeder
{
    private const DOMINIO = '@demo.yoguifit.test';

    private const CONTRASENA = 'demo1234';

    // Sesiones que tendrá cada cliente, de más a menos: Gold (>30), Silver (>20) y Bronze (>10)
    private const OBJETIVOS = [36, 33, 25, 22, 15, 14, 12];

    public function run(): void
    {
        mt_srand(2026);

        $demo = User::where('email', 'like', '%' . self::DOMINIO)->get();
        if ($demo->isEmpty()) {
            $this->command->error('No hay clientes de demostración.');

            return;
        }

        User::whereIn('id', $demo->pluck('id'))->update(['password' => Hash::make(self::CONTRASENA)]);
        $this->command->info("Contraseña común puesta a {$demo->count()} clientes.");

        // Masajes de una hora: ocupan una sola franja
        $servicios = Servicio::where('tipo', 'masajes')->get()->filter(fn ($s) => $s->horasNecesarias() === 1)->values();

        // Los clientes con el cuestionario hecho que más sesiones tienen
        $clientes = $demo->whereNotNull('perfil_completado_at')
            ->sortByDesc(fn ($u) => $u->sesionesReservadas())
            ->values()
            ->take(count(self::OBJETIVOS));

        $pasadas = $this->franjasLibres()->where('inicio', '<', now()->startOfDay())->get()->shuffle()->values();
        $futuras = $this->franjasLibres()->where('inicio', '>', now()->addDay())->get()->shuffle()->values();

        DB::transaction(function () use ($clientes, $servicios, $pasadas, $futuras) {
            foreach ($clientes as $i => $cliente) {
                $objetivo = self::OBJETIVOS[$i];

                // 1 o 2 citas futuras si aún no tiene ninguna
                $tieneFutura = $cliente->citas()->where('estado', '!=', 'cancelada')->where('inicio', '>', now())->exists();
                if (! $tieneFutura) {
                    for ($n = mt_rand(1, 2); $n > 0; $n--) {
                        $this->crearCita($cliente, $servicios->random(), $this->tomarFranja($futuras, $cliente), false);
                    }
                }

                // Masajes realizados hasta llegar al objetivo
                $faltan = $objetivo - $cliente->sesionesReservadas();
                $nuevas = $faltan > 0 ? $this->tomarVarias($pasadas, $cliente, $faltan) : collect();
                foreach ($nuevas->sortBy('inicio') as $franja) {
                    $this->crearCita($cliente, $servicios->random(), $franja, true);
                }

                $sesiones = $cliente->sesionesReservadas();
                $nivel = $cliente->nivel($sesiones)['nombre'] ?? '—';
                $this->command->line(sprintf('  %-32s %2d sesiones  %s', $cliente->name, $sesiones, $nivel));
            }
        });
    }

    private function franjasLibres()
    {
        return Franja::where('bloqueada', false)->doesntHave('ocupacion')->orderBy('inicio');
    }

    /** Días en que el cliente ya tiene cita. */
    private function diasOcupados(User $cliente): Collection
    {
        return $cliente->citas()->whereNotNull('inicio')->pluck('inicio')
            ->map(fn ($d) => Carbon::parse($d)->toDateString());
    }

    /** Saca una franja de la lista en un día que no esté en $dias. */
    private function sacarFranja(Collection $franjas, Collection $dias): Franja
    {
        $clave = $franjas->search(fn ($f) => ! $dias->contains($f->inicio->toDateString()));
        if ($clave === false) {
            throw new \RuntimeException('No quedan horas libres en la agenda.');
        }

        return $franjas->pull($clave);
    }

    private function tomarFranja(Collection $franjas, User $cliente): Franja
    {
        return $this->sacarFranja($franjas, $this->diasOcupados($cliente));
    }

    /** Varias franjas, cada una en un día distinto y sin coincidir con las citas que ya tiene. */
    private function tomarVarias(Collection $franjas, User $cliente, int $cuantas): Collection
    {
        $dias = $this->diasOcupados($cliente);
        $elegidas = collect();
        for ($i = 0; $i < $cuantas; $i++) {
            $franja = $this->sacarFranja($franjas, $dias);
            $elegidas->push($franja);
            $dias->push($franja->inicio->toDateString());
        }

        return $elegidas;
    }

    /** Crea la cita como si el cliente la hubiera reservado y pagado; si es pasada, queda realizada. */
    private function crearCita(User $cliente, Servicio $servicio, Franja $franja, bool $realizada): void
    {
        $inicio = $franja->inicio->copy();

        // El descuento depende de las sesiones que tenía antes de esta
        $antes = $cliente->citas()->where('estado', '!=', 'cancelada')->where('inicio', '<', $inicio)->count();
        $descuento = $cliente->nivel($antes)['descuento'] ?? 0;
        $precio = Servicio::aplicarDescuento($servicio->precio, $descuento);

        $reservada = $realizada
            ? $inicio->copy()->subDays(mt_rand(2, 12))->setTime(mt_rand(9, 21), mt_rand(0, 59))
            : now()->subDays(mt_rand(1, 10))->setTime(mt_rand(9, 21), mt_rand(0, 59));

        $cita = new Cita([
            'user_id'      => $cliente->id,
            'servicio_id'  => $servicio->id,
            'nombre'       => $cliente->name,
            'telefono'     => $cliente->telefono,
            'estado'       => 'confirmada',
            'inicio'       => $inicio,
            'fin'          => $inicio->copy()->addMinutes($servicio->minutosSesion()),
            'descuento'    => $descuento ?: null,
            'precio_final' => $precio,
            'validada_at'  => $realizada ? $inicio->copy()->addMinutes(mt_rand(0, 10)) : null,
        ]);
        $cita->created_at = $cita->updated_at = $reservada;
        $cita->save();

        Ocupacion::create(['franja_id' => $franja->id, 'cita_id' => $cita->id]);

        preg_match('/\d+(?:[.,]\d+)?/', $precio, $m);
        $pago = new Pago([
            'user_id'   => $cliente->id,
            'cita_id'   => $cita->id,
            'concepto'  => $servicio->titulo . ' · ' . $inicio->format('d/m/Y H:i'),
            'importe'   => (int) round((float) str_replace(',', '.', $m[0]) * 100),
            'estado'    => 'pagado',
            'pagado_at' => $reservada->copy()->addMinutes(mt_rand(2, 15)),
        ]);
        $pago->created_at = $pago->updated_at = $reservada;
        $pago->save();
    }
}
