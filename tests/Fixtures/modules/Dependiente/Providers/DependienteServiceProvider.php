<?php

namespace ModulesFixture\Dependiente\Providers;

use Illuminate\Support\ServiceProvider;

/** Depende de 'demo', que SÍ está presente: debe registrarse. */
class DependienteServiceProvider extends ServiceProvider
{
    public const REQUIRES = ['demo'];

    public function register(): void
    {
        $this->app->instance('dependiente-module-registered', true);
    }
}
