<?php

namespace App\Providers;

use App\Database\NeonPostgresConnection;
use App\Models\Ajuste;
use App\Models\Version;
use Illuminate\Support\Facades\View;
use Illuminate\Database\Connection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Las conexiones pgsql usan nuestra clase, que envía bien los booleanos a Neon
        Connection::resolverFor('pgsql', function ($pdo, $database, $prefix, $config) {
            return new NeonPostgresConnection($pdo, $database, $prefix, $config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Versión actual de la aplicación, disponible en las plantillas como $versionApp
        View::composer(['layouts.yoguifit', 'layouts.app'], function ($view) {
            $view->with('versionApp', Version::actual()?->numero);
        });

        // Datos del centro para los textos legales (aviso legal, política de privacidad…), en los 4 idiomas.
        // Se editan en Panel › Configuración › Datos del centro (tabla «ajustes»).
        // Van aquí y no en un @include porque las variables creadas dentro de una vista incluida
        // no salen de ella: la página que la incluye no las ve.
        View::composer('info.textos.*', function ($view) {
            $email = Ajuste::valor('centro_email');
            $telefono = Ajuste::valor('centro_telefono');

            $view->with([
                'centroNombre'    => Ajuste::valor('centro_nombre'),
                'centroDireccion' => Ajuste::valor('centro_direccion'),
                'centroTelefono'  => $telefono,
                'centroEmail'     => $email,
                'enlaceEmail'     => '<a href="mailto:' . e($email) . '" style="color:var(--primary)">' . e($email) . '</a>',
                'enlaceTelefono'  => '<a href="tel:' . preg_replace('/[^0-9+]/', '', $telefono) . '" style="color:var(--primary)">' . e($telefono) . '</a>',
            ]);
        });
    }
}
