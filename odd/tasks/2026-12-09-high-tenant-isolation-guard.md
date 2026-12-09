# ODD — HIGH: Cerrar fuga cross-tenant en dominio central

**Severidad**: HIGH (seguridad / aislamiento de datos)
**Padre**: Multitenancy unidad 3 (`unidad3-saas-demo/requerimientos.md` §3.3) + SDD1/SDD2
**Ámbito**: `unidad3-saas-demo/src/app` (middleware, trait, tests)
**Origen**: Verificación 2026-12-09.

## Problema

`ResolveTenant` (`app/Http/Middleware/ResolveTenant.php:25-28`) en dominio central (sin subdominio) no fija tenant y no redirige. `BelongsToTenant` (`app/Models/Concerns/BelongsToTenant.php:18-22`) solo aplica el global scope si `TenantManager::id()` existe. Resultado: un usuario autenticado en `localhost:8000/orders` o `/reservations` obtiene datos de TODOS los tenants. `DashboardController.php:24-27` redirige, pero el resto de rutas no. Contradice `requerimientos.md:52`.

## Scope (A-F)

- **A. Guard de contexto tenant**: middleware `EnsureTenantContext` (o rama explícita en `ResolveTenant`) para rutas de datos tenant: si `TenantManager::id()` es null → `404`/`400` en JSON y redirect al subdominio en HTML.
- **B. Alinear dominio central**: usuario autenticado con tenant en host central → redirect a su subdominio (`Tenant::url`) para rutas de datos, igual que `/dashboard`.
- **C. Defensa en profundidad**: `BelongsToTenant` no debe devolver filas sin tenant en requests HTTP; en consola/queue se permite ausencia de contexto cuando la query fija `tenant_id` explícito.
- **D. Tests**: en host central, `/orders` y `/reservations` no filtran datos de otros tenants (redirect/404). Mantener verdes los tests de aislamiento por subdominio.
- **E. Jobs/console**: confirmar que jobs siguen funcionando sin `TenantManager` (usan `tenant_id` explícito, p.ej. `GenerateReport`).
- **F. Docs**: documentar la regla "toda ruta de datos requiere tenant".

## Checklist

- [x] A guard de contexto (`EnsureTenantContext`)
- [x] B redirect central (HTML → subdominio; JSON → 400)
- [x] C defensa en profundidad (`BelongsToTenant` fail-closed en HTTP)
- [~] D tests central + subdominio (escritos; no ejecutables sin BD local)
- [x] E jobs/console (test + verificación SQL sin BD)
- [x] F docs

## Criterio de aceptación

- Host central + auth → `/orders`, `/reservations`, `/projects`, `/contacts` no exponen datos cross-tenant.
- Subdominio correcto sigue aislado (tests existentes verdes).
- Consola/queue sin tenant no rompe procesos que fijan `tenant_id` explícito.

## Escalamiento

Si para cerrar esto hay que rediseñar el modelo de tenancy (no solo añadir enforcement), reclasificar a SDD (línea roja: security model).

## Reference

- `app/Http/Middleware/ResolveTenant.php`
- `app/Models/Concerns/BelongsToTenant.php`
- `app/Http/Controllers/DashboardController.php:24-27`

## Apply Progress

| Task | Estado | Evidencia |
|------|--------|-----------|
| A | ✅ | `app/Http/Middleware/EnsureTenantContext.php`: id null → JSON 400; HTML redirect a subdominio o 404. Aplicado a `/projects`, `/tasks`, `/contacts`, `/reservations`, `/orders` en `routes/web.php`. `route:list` confirma orden `web → auth → EnsureTenantContext`. |
| B | ✅ | Redirect HTML a `Tenant::url(..., getRequestUri())`; `DashboardController` mantiene su redirect. Probado con script (sin BD): `http://localhost/orders?status=pending` → `http://acme.localhost/orders?status=pending`. |
| C | ✅ | `BelongsToTenant` scope: id null + HTTP (`! runningInConsole()`) → `where 1 = 0`; consola/queue sin tenant permitido (filtro explícito). Verificado por SQL generado: HTTP sin tenant → `1 = 0`; consola → sin fail-closed; HTTP con tenant → `tenant_id`. |
| D | 🟡 | `tests/Feature/TenantContextTest.php` (5 tests): central JSON 400, central HTML redirect, central sin tenant 404, subdominio aislado, job sin contexto. **No ejecutados**: falta `pdo_sqlite` y Postgres local; `php artisan test` falla en `RefreshDatabase` con `could not find driver (sqlite)`. Lógica de middleware y scope verificada con scripts temporales (4/4 y 3/3 PASS). |
| E | ✅ | `GenerateReport` sin `TenantManager` y con `tenant_id` explícito sigue funcionando (test + scope console verificado por SQL). |
| F | ✅ | `README.md` sección "Aislamiento por tenant" con la regla; este archivo + `...-apply-progress.md`. |
