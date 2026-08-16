<?php

namespace Esolutions\Modules;

use Esolutions\Modules\Http\Middleware\EnsureTenantHasModule;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

/**
 * Kernel de módulos removibles.
 *
 * Escanea `<modules.path>/<Name>/Providers/*ServiceProvider.php` y registra cada provider
 * encontrado. La removibilidad FÍSICA sale de acá: borrar la carpeta de un módulo = el kernel no
 * encuentra nada = la app sigue funcionando. No hay registro central que actualizar.
 *
 * Cada provider de módulo puede declarar `const REQUIRES = ['catalogs', ...]` (slugs de otros
 * módulos): si falta alguno, el módulo NO se registra y queda constancia en el log — mejor un
 * módulo apagado que un error fatal en runtime.
 *
 * Los módulos premium (paquetes Composer) NO pasan por acá: se registran por package discovery
 * normal de Laravel. Mismo contrato, otra ubicación física.
 *
 * Contrato de removibilidad (responsabilidad de la app, auditable con grep):
 *  - el core nunca importa de Modules\*
 *  - un módulo nunca importa clases de otro módulo (se comunican por eventos/contratos del core)
 *  - cada módulo registra SUS rutas y migraciones desde su provider
 */
class ModulesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/modules.php', 'modules');

        $available = $this->discover();
        $slugs = array_keys($available);

        foreach ($available as $slug => $class) {
            $missing = array_diff($class::REQUIRES ?? [], $slugs);

            if ($missing !== []) {
                Log::warning("Módulo [{$slug}] no registrado: requiere [".implode(', ', $missing).'] y no está presente.');

                continue;
            }

            $this->app->register($class);
        }
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/modules.php' => config_path('modules.php'),
        ], 'modules-config');

        $this->registerGatingMiddleware();
    }

    /** @return array<string, class-string> [slug => provider] de los módulos presentes en disco. */
    private function discover(): array
    {
        $configured = config('modules.path', 'modules');
        // Ruta relativa = relativa a la app; absoluta (tests, layouts raros) se respeta tal cual.
        $path = preg_match('~^([a-zA-Z]:[\\\\/]|/)~', $configured) ? $configured : base_path($configured);
        $namespace = config('modules.namespace', 'Modules');
        $found = [];

        foreach (glob("{$path}/*/Providers/*ServiceProvider.php") ?: [] as $file) {
            $module = basename(dirname(dirname($file)));
            $class = "{$namespace}\\{$module}\\Providers\\".basename($file, '.php');

            if (class_exists($class)) {
                $found[strtolower($module)] = $class;
            }
        }

        return $found;
    }

    /** El middleware `module:` solo se registra si esolutions/tenancy está instalado. */
    private function registerGatingMiddleware(): void
    {
        if (! class_exists(\Esolutions\Tenancy\TenantContext::class)) {
            return;
        }

        $this->app->make(Router::class)->aliasMiddleware(
            config('modules.middleware_alias', 'module'),
            EnsureTenantHasModule::class,
        );
    }
}
