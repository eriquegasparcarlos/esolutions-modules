<?php

namespace ModulesFixture\Demo\Providers;

use Illuminate\Support\ServiceProvider;

/** Módulo de prueba sin dependencias: debe registrarse siempre. */
class DemoServiceProvider extends ServiceProvider
{
    public const REQUIRES = [];

    public function register(): void
    {
        $this->app->instance('demo-module-registered', true);
    }
}
