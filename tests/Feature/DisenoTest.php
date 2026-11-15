<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Reglas de diseño de la web.
 * Las tarjetas y avisos con un borde lateral grueso de color (border-left: 4px…, border-l-4…)
 * no se usan en ningún sitio: este test falla si alguna vista vuelve a incluirlos.
 */
class DisenoTest extends TestCase
{
    public function test_ninguna_vista_usa_bordes_laterales_gruesos(): void
    {
        $encontrados = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($it as $fichero) {
            if (! str_ends_with($fichero, '.blade.php')) {
                continue;
            }
            foreach (file($fichero) as $n => $linea) {
                // CSS: border-left / border-right / border-inline-start de 2 px o más
                $css = preg_match('/border-(left|right|inline-start|inline-end)(-width)?\s*:\s*([2-9]|\d{2,})(\.\d+)?px/i', $linea);
                // Tailwind: border-l-2…8, border-r-2…8, border-s-2…8, border-e-2…8
                $tailwind = preg_match('/\bborder-(l|r|s|e)-[2-8]\b/', $linea);

                if ($css || $tailwind) {
                    $encontrados[] = str_replace(resource_path('views') . '/', '', $fichero) . ':' . ($n + 1);
                }
            }
        }

        $this->assertSame([], $encontrados, 'Bordes laterales gruesos en: ' . implode(', ', $encontrados));
    }
}
