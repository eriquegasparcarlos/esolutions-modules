<?php

namespace Esolutions\Modules\Tests;

use Esolutions\Modules\Contracts\HasModules;
use Esolutions\Tenancy\Contracts\Tenant;
use Esolutions\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

class KernelTest extends TestCase
{
    public function test_descubre_y_registra_los_modulos_presentes(): void
    {
        $this->assertTrue($this->app->bound('demo-module-registered'), 'No registró el módulo Demo.');
        $this->assertTrue($this->app->bound('dependiente-module-registered'), 'No registró un módulo cuya dependencia SÍ está.');
    }

    public function test_un_modulo_con_dependencia_ausente_se_saltea_sin_reventar(): void
    {
        $this->assertFalse(
            $this->app->bound('huerfano-module-registered'),
            'Registró un módulo cuya dependencia no existe.'
        );
    }

    public function test_sin_carpeta_de_modulos_no_pasa_nada(): void
    {
        // Simula "borré todos los módulos": el kernel no encuentra nada y la app vive.
        config()->set('modules.path', __DIR__.'/Fixtures/carpeta-inexistente');

        $provider = new \Esolutions\Modules\ModulesServiceProvider($this->app);
        $provider->register();   // no debe lanzar

        $this->assertTrue(true);
    }

    public function test_el_middleware_module_bloquea_a_quien_no_contrato(): void
    {
        Route::middleware('module:inventory')->get('/solo-inventario', fn () => 'ok');
        Route::middleware('module:pos')->get('/solo-pos', fn () => 'ok');

        app(TenantContext::class)->set($this->fakeTenant(modules: ['pos']));

        $this->get('/solo-inventario')->assertForbidden();
        $this->get('/solo-pos')->assertOk();
    }

    public function test_el_middleware_bloquea_si_no_hay_tenant_en_contexto(): void
    {
        Route::middleware('module:pos')->get('/gated', fn () => 'ok');

        app(TenantContext::class)->forget();

        $this->get('/gated')->assertForbidden();
    }

    /** Tenant de mentira: implementa los dos contratos sin tocar base de datos. */
    private function fakeTenant(array $modules): Tenant&HasModules
    {
        return new class($modules) implements Tenant, HasModules
        {
            public function __construct(private array $modules) {}

            public function getTenantKey(): int|string
            {
                return 1;
            }

            public function isTenantActive(): bool
            {
                return true;
            }

            public function hasModule(string $value): bool
            {
                return in_array($value, $this->modules, true);
            }
        };
    }
}
