<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'username', 'email', 'telefono', 'password', 'sexo', 'objetivo', 'frecuencia', 'perfil_completado_at', 'privacidad_aceptada_at', 'idioma', 'google_id'])]
#[Hidden(['password', 'remember_token', 'google_id'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // Opciones del cuestionario del registro (se usan en el formulario, la validación y las estadísticas)
    public const SEXOS = [
        'masculino' => 'Masculino',
        'femenino'  => 'Femenino',
    ];

    public const OBJETIVOS = [
        'relajacion'   => 'Relajación y reducción del estrés',
        'dolor'        => 'Alivio de dolor muscular o lesiones',
        'rendimiento'  => 'Mejora del rendimiento deportivo',
        'bienestar'    => 'Bienestar general y salud integral',
    ];

    public const FRECUENCIAS = [
        'primera_vez' => 'Primera vez, quiero probar',
        'mensual'     => 'Una vez al mes',
        'quincenal'   => 'Cada dos semanas',
        'semanal'     => 'Semanalmente',
    ];

    // Iconos con los que se muestran las respuestas en la tabla de clientes
    public const ICONOS_OBJETIVO = [
        'relajacion'  => 'bi-flower1',
        'dolor'       => 'bi-bandaid',
        'rendimiento' => 'bi-lightning-charge',
        'bienestar'   => 'bi-heart-pulse',
    ];

    public const ICONOS_FRECUENCIA = [
        'primera_vez' => 'bi-stars',
        'mensual'     => 'bi-1-circle',
        'quincenal'   => 'bi-2-circle',
        'semanal'     => 'bi-4-circle',
    ];

    // Niveles de fidelidad: [nombre, más de X sesiones reservadas, % de descuento]
    public const NIVELES = [
        'gold'   => ['Gold', 30, 20],
        'silver' => ['Silver', 20, 15],
        'bronze' => ['Bronze', 10, 10],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'perfil_completado_at' => 'datetime',
            'privacidad_aceptada_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }

    public function bonos()
    {
        return $this->hasMany(Bono::class);
    }

    /** Bono activo de un servicio de yoga con sesiones aún por reservar (o null). */
    public function bonoDisponible(Servicio $servicio): ?Bono
    {
        return $this->bonos()->where('servicio_id', $servicio->id)->where('estado', 'activo')->get()
            ->first(fn (Bono $bono) => $bono->sesionesLibres() > 0);
    }

    /** Sesiones reservadas por el cliente (todas menos las canceladas). */
    public function sesionesReservadas(): int
    {
        return $this->citas()->where('estado', '!=', 'cancelada')->count();
    }

    /**
     * Nivel de fidelidad según las sesiones reservadas, o null si aún no tiene.
     * Devuelve ['clave' => 'silver', 'nombre' => 'Silver', 'descuento' => 15].
     */
    public function nivel(?int $sesiones = null): ?array
    {
        $sesiones ??= $this->sesionesReservadas();

        foreach (self::NIVELES as $clave => [$nombre, $minimo, $descuento]) {
            if ($sesiones > $minimo) {
                return compact('clave', 'nombre', 'descuento');
            }
        }

        return null;
    }

    /** Sesiones que faltan para el siguiente nivel, o null si ya es Gold. */
    public function siguienteNivel(?int $sesiones = null): ?array
    {
        $sesiones ??= $this->sesionesReservadas();

        foreach (array_reverse(self::NIVELES, true) as $clave => [$nombre, $minimo, $descuento]) {
            if ($sesiones <= $minimo) {
                return ['nombre' => $nombre, 'faltan' => $minimo + 1 - $sesiones, 'descuento' => $descuento];
            }
        }

        return null;
    }

    /**
     * Citas que hay que resolver antes de poder eliminar al cliente: sesiones futuras,
     * solicitudes de curso sin responder y cambios de cita pendientes.
     */
    public function citasPorResolver(): int
    {
        return $this->citas()
            ->where('estado', '!=', 'cancelada')
            ->whereNull('validada_at')
            ->where(function ($q) {
                $q->where('inicio', '>', now())
                  ->orWhere(fn ($q) => $q->whereNull('inicio')->where('estado', 'pendiente'))
                  ->orWhereHas('solicitudPendiente');
            })
            ->count();
    }

    /**
     * Elimina la cuenta y anonimiza sus citas: se quitan los datos personales y se conservan
     * el servicio, las fechas, los importes y el estado para el historial y las estadísticas.
     */
    public function eliminarYAnonimizar(): void
    {
        DB::transaction(function () {
            $this->citas()->update([
                'nombre' => Cita::NOMBRE_ANONIMO,
                'telefono' => '',
                'sexo' => null,
                'respuesta_2' => null,
                'respuesta_3' => null,
                'notas' => null,
            ]);

            // Tampoco quedan sesiones abiertas en otros dispositivos (guardan IP y navegador)
            // ni enlaces de «recuperar contraseña» con su correo.
            DB::table('sessions')->where('user_id', $this->id)->delete();
            DB::table('password_reset_tokens')->where('email', $this->email)->delete();

            $this->delete();
        });
    }

    /**
     * RGPD, derechos de acceso (art. 15) y portabilidad (art. 20): todos los datos personales
     * del cliente en un formato estructurado y legible por máquina (se descarga como JSON
     * desde «Mi perfil»). No incluye la contraseña (cifrada) ni identificadores internos de Google.
     */
    public function exportarDatos(): array
    {
        $this->loadMissing(['citas.servicio', 'bonos.servicio']);

        return [
            'exportado_el' => now()->toIso8601String(),
            'responsable'  => Ajuste::valor('centro_nombre') . ' · ' . Ajuste::valor('centro_email'),
            'cuenta' => [
                'nombre'                 => $this->name,
                'usuario'                => $this->username,
                'email'                  => $this->email,
                'email_verificado_el'    => $this->email_verified_at?->toIso8601String(),
                'telefono'               => $this->telefono,
                'idioma'                 => $this->idioma,
                'cuenta_de_google'       => $this->google_id !== null,
                'privacidad_aceptada_el' => $this->privacidad_aceptada_at?->toIso8601String(),
                'creada_el'              => $this->created_at?->toIso8601String(),
            ],
            'cuestionario' => [
                'sexo'       => $this->sexo,
                'objetivo'   => $this->objetivo,
                'frecuencia' => $this->frecuencia,
                'respondido_el' => $this->perfil_completado_at?->toIso8601String(),
            ],
            'citas' => $this->citas->map(fn (Cita $c) => [
                'servicio'     => $c->servicio?->titulo,
                'inicio'       => $c->inicio?->toIso8601String(),
                'fin'          => $c->fin?->toIso8601String(),
                'estado'       => $c->estado,
                'precio_final' => $c->precio_final,
                'telefono'     => $c->telefono,
                'notas'        => $c->notas,
                'realizada_el' => $c->validada_at?->toIso8601String(),
                'solicitada_el' => $c->created_at?->toIso8601String(),
            ])->values()->all(),
            'bonos' => $this->bonos->map(fn (Bono $b) => [
                'servicio' => $b->servicio?->titulo,
                'sesiones_totales' => $b->sesiones_totales,
                'estado'   => $b->estado,
                'creado_el' => $b->created_at?->toIso8601String(),
            ])->values()->all(),
            'pagos' => Pago::where('user_id', $this->id)->orderBy('id')->get()->map(fn (Pago $p) => [
                'concepto' => $p->concepto,
                'importe'  => $p->importeTexto(),
                'estado'   => $p->estado,
                'pagado_el' => $p->pagado_at?->toIso8601String(),
                'reembolsado_el' => $p->reembolsado_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    /** Idioma en el que se le envían los correos (el que eligió en la web). */
    public function preferredLocale(): ?string
    {
        return $this->idioma;
    }

    public function perfilCompleto(): bool
    {
        return $this->perfil_completado_at !== null;
    }
}
