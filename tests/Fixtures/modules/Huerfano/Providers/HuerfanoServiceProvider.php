<?php

namespace ModulesFixture\Huerfano\Providers;

use Illuminate\Support\ServiceProvider;

/** Módulo con dependencia AUSENTE: el kernel debe saltearlo (log), no reventar. */
class HuerfanoServiceProvider extends ServiceProvider
{
    public const REQUIRES = ['inexistente'];

    public function register(): void
    {
        $this->app->instance('huerfano-module-registered', true);
    }
}
