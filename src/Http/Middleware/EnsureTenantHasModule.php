<?php

namespace Esolutions\Modules\Http\Middleware;

use Closure;
use Esolutions\Modules\Contracts\HasModules;
use Esolutions\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gating por empresa: el código del módulo está instalado, pero ¿esta empresa lo contrató?
 *
 * Uso:  Route::middleware(['tenant', 'module:inventory'])->group(...)
 *
 * Es el segundo eje del modelo open-core: el primero es la presencia física del código (carpeta
 * del módulo / paquete Composer); este es el entitlement por empresa, otorgado desde el panel
 * del proveedor. Activar/desactivar por empresa NO requiere deploy.
 */
class EnsureTenantHasModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $tenant = app(TenantContext::class)->get();

        abort_if(
            ! $tenant instanceof HasModules || ! $tenant->hasModule($module),
            403,
            "Esta cuenta no tiene contratado el módulo [{$module}]."
        );

        return $next($request);
    }
}
