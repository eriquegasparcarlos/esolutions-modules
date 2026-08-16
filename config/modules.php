<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Kernel de módulos removibles
    |--------------------------------------------------------------------------
    | Los módulos viven en `path` bajo el namespace `namespace` (la app debe mapearlo en su
    | composer.json: "Modules\\": "modules/"). El kernel descubre
    | <path>/<Modulo>/Providers/*ServiceProvider.php y registra cada provider encontrado.
    |
    | Borrar la carpeta de un módulo = el kernel no encuentra nada = la app sigue funcionando.
    */

    'path' => 'modules',

    'namespace' => 'Modules',

    /*
    | Alias del middleware de gating por empresa (requiere esolutions/tenancy). El tenant de la app
    | debe implementar Esolutions\Modules\Contracts\HasModules.
    | Uso: Route::middleware(['tenant', 'module:inventory'])
    */
    'middleware_alias' => 'module',

];
