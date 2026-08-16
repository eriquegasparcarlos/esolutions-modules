<?php

namespace Esolutions\Modules\Contracts;

/**
 * Lo implementa el modelo de tenant de la app. Es la única pregunta que el gating necesita:
 * ¿esta empresa contrató tal módulo? La política (tabla tenant_modules, expiración, planes)
 * es de la app.
 */
interface HasModules
{
    public function hasModule(string $value): bool;
}
