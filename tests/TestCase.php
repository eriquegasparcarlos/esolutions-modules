<?php

namespace Esolutions\Modules\Tests;

use Esolutions\Modules\ModulesServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        /*
         * GOTCHA de testbench: los providers se REGISTRAN antes de que corra defineEnvironment()
         * (RegisterProviders → defineEnvironment → BootProviders), así que la config de los
         * módulos debe setearse ACÁ, que corre antes del registro. En una app real no existe el
         * problema: los config files cargan antes que cualquier provider.
         */
        $app['config']->set('modules.path', __DIR__.'/Fixtures/modules');
        $app['config']->set('modules.namespace', 'ModulesFixture');

        return [
            // Como en una app real: tenancy provee el TenantContext (singleton), modules el gating.
            \Esolutions\Tenancy\TenancyServiceProvider::class,
            ModulesServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
    }
}
