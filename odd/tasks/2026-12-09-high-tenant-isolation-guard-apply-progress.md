# Apply Progress — HIGH: Cerrar fuga cross-tenant en dominio central

**ODD**: `odd/tasks/2026-12-09-high-tenant-isolation-guard.md`
**Fecha**: 2026-12-09
**Rama**: `feature/reservation-system`
**Runner**: `php artisan test` (Laravel/PHPUnit)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Guard de contexto | ✅ | Nuevo `app/Http/Middleware/EnsureTenantContext.php`. Sin tenant: JSON `400`; HTML redirect al subdominio del usuario o `404`. Aplicado solo a rutas de datos (`/projects`, `/tasks`, `/contacts`, `/reservations`, `/orders`); `/`, `/dashboard`, `/profile` y auth quedan fuera. |
| B. Redirect central | ✅ | HTML en dominio central con tenant propio → `Tenant::url($request, $request->getRequestUri())`. `DashboardController` conserva su redirect. |
| C. Defensa en profundidad | ✅ | `BelongsToTenant` global scope: con tenant filtra por `tenant_id`; sin tenant en HTTP (`! app()->runningInConsole()`) aplica `where 1 = 0`; en consola/queue no falla cerrado (permite filtro explícito). |
| D. Tests | ✅ | `tests/Feature/TenantContextTest.php` (5 tests) ejecutados con Postgres: **5/5 PASS, 14 assertions, 488 ms**. |
| E. Jobs/console | ✅ | `GenerateReport` sin `TenantManager` y con `tenant_id` explícito sigue operando (test + verificación de SQL). `SendConfirmationEmail`/`SendReservationConfirmation` deserializan modelos en consola, donde el fail-closed no aplica. |
| F. Docs | ✅ | `README.md` → sección "Aislamiento por tenant". |

## Tests

Escritos:

```
tests/Feature/TenantContextTest.php
  1. central JSON /orders,/reservations,/projects,/contacts → 400
  2. central HTML /orders y /reservations?status=pending → redirect subdominio
  3. central HTML usuario sin tenant → 404
  4. subdominio acme aislado de globex (index + show 404)
  5. GenerateReport sin TenantManager con tenant_id explícito
```

Resultado real (Docker `db` arriba, override pgsql):

```
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5434 DB_DATABASE=saas_demo_test \
DB_USERNAME=saas DB_PASSWORD=secret php artisan test tests/Feature/TenantContextTest.php
{"result":"passed","tests":5,"passed":5,"assertions":14,"duration_ms":488}
```

Verificación alternativa previa (scripts temporales en `/tmp/opencode`, ya eliminados, sin BD):

```
EnsureTenantContext: 4/4 PASS
  - tenant set → pasa
  - JSON sin tenant → 400
  - HTML sin tenant + user con tenant → redirect a http://acme.localhost/orders?status=pending
  - HTML sin tenant + user sin tenant → 404

BelongsToTenant scope: 3/3 PASS
  - consola sin tenant → sin fail-closed
  - HTTP sin tenant → where 1 = 0
  - HTTP con tenant → filtra tenant_id
```

Además: `php artisan route:list --path=orders -v` confirma `web → Authenticate → EnsureTenantContext`.

## Blockers

1. **Resuelto**: Docker daemon disponible; `unidad3-db` y `unidad3-redis` levantados. Tests ejecutados contra Postgres `127.0.0.1:5434/saas_demo_test`.
2. No commit (no solicitado explícitamente).

## Nota sobre skills frontend

`design-taste-frontend`, `ux-designer` y `modern-web-guidance` son de UI/UX/frontend. Este ODD es middleware/seguridad/tests sin entregable visual; aplicarlas habría añadido alcance fuera de `tasks.md`. Se omitieron deliberadamente (contrato "no extras" de `02-builder-odd`).
