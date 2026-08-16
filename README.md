# esolutions/modules

Kernel de **módulos removibles** para Laravel: descubrimiento por convención, dependencias
declaradas y gating por empresa (multi-tenant).

La garantía que ofrece: **borrar la carpeta de un módulo no rompe la aplicación.** No hay registro
central que editar — el kernel descubre lo que está presente y omite (con log) lo que declara
dependencias ausentes.

## Instalación

```bash
composer require esolutions/modules
```

En el `composer.json` de la app, mapear el namespace de módulos:

```json
"autoload": { "psr-4": { "Modules\\": "modules/" } }
```

## Anatomía de un módulo

```
modules/Inventory/
├── Providers/InventoryServiceProvider.php   ← ÚNICO punto de registro
├── Models/
├── Http/Controllers/
├── Services/
├── Routes/tenant.php
└── Database/migrations/ · seeders/
```

```php
namespace Modules\Inventory\Providers;

class InventoryServiceProvider extends ServiceProvider
{
    /** Slugs de otros módulos que este necesita. Si falta alguno, el módulo NO se registra (log). */
    public const REQUIRES = ['items'];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/migrations');

        Route::middleware(['web', 'tenant', 'module:inventory'])
            ->group(__DIR__.'/../Routes/tenant.php');
    }
}
```

Solo se crean las carpetas que el módulo usa. Cada módulo registra **sus** rutas y migraciones desde
su provider: al quitarlo, sus tablas dejan de crearse y sus rutas de existir.

## Gating por empresa (multi-tenant)

Requiere [`esolutions/tenancy`](https://github.com/eriquegasparcarlos/esolutions-tenancy). El modelo
de tenant implementa el contrato:

```php
use Esolutions\Modules\Contracts\HasModules;

class Tenant extends \Esolutions\Tenancy\Models\Tenant implements HasModules
{
    public function hasModule(string $value): bool
    {
        return $this->modules()->where('value', $value)->exists();
    }
}
```

```php
Route::middleware(['tenant', 'module:inventory'])->group(...);
// la empresa no contrató 'inventory' → 403; activar/desactivar por empresa NO requiere deploy
```

Son los **dos ejes del modelo open-core**:

| Eje | Mecanismo | Pregunta que responde |
|---|---|---|
| Físico | carpeta / paquete Composer presente | ¿qué edición desplegaste? |
| Por empresa | `module:` contra el contrato `HasModules` | ¿a quién se lo vendiste? |

## Módulos premium como paquetes Composer

Un módulo puede vivir fuera de `modules/` como paquete privado (`vendor/qpos-feature-*`): su
provider se registra por package discovery normal de Laravel. Mismo contrato, otra ubicación física
— la edición estándar **no contiene** el código premium.

## Reglas de removibilidad (responsabilidad de la app)

El kernel da el mecanismo; el aislamiento real viene de estas reglas (auditables con grep):

1. El core (`app/`) **nunca** importa de `Modules\*`.
2. Un módulo **nunca** importa clases de otro módulo — se comunican por eventos, contratos del core
   o tablas fundacionales.
3. Distinguir módulos **fundacionales** (núcleo del dominio, con FK entre sí, no removibles) de
   módulos de **feature** (removibles; solo dependen de fundacionales; FK entre features prohibidas).
4. Rutas: solo las que alguien consume.
5. Un provider solo **registra** cosas — nunca ejecuta queries ni trabajo al boot.

## Configuración

```bash
php artisan vendor:publish --tag=modules-config
```

| Clave | Default | |
|---|---|---|
| `path` | `modules` | carpeta de módulos (relativa a la app, o absoluta) |
| `namespace` | `Modules` | namespace raíz PSR-4 |
| `middleware_alias` | `module` | alias del middleware de gating |

## Tests

```bash
composer install && vendor/bin/phpunit
```

Cubren: descubrimiento, módulo con dependencia ausente se saltea sin reventar, app viva sin carpeta
de módulos, y el gating 403/200 por empresa.

> Gotcha para testear el paquete con testbench: los providers se registran **antes** de
> `defineEnvironment()`, así que la config de módulos debe setearse en `getPackageProviders()`.

## Licencia

Proprietary — © Carlos Erique Gaspar.
