# Apply Progress — LOW: Modelo Tenant incompleto y cleanup ProjectController

**ODD**: `odd/tasks/2026-12-19-low-modelo-tenant-cleanup.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres (puerto 5434)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `code-simplification`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. `Tenant::reservations()` | hecho | `hasMany(Reservation::class)` agregado junto a `projects()`, `tasks()`, `contacts()`. |
| B. Cleanup `ProjectController::index` | hecho | Eliminado el doble check de tenant (código muerto: la ruta `/projects` está dentro del grupo con `EnsureTenantContext`). Invariante documentado con comentario; firma reducida a `View`. |
| C. Test relación `reservations()` | hecho | `tests/Feature/TenantRelationsTest.php`: 1 test, 3 assertions; solo devuelve reservas del tenant dueño. |
| D. Regresión | hecho | Suite completa: 76 tests, 75 passed, 1 failed (`RegistrationTest::test_new_users_can_register`, preexistente). |

## RED observado

- `TenantRelationsTest`: `Call to undefined method App\Models\Tenant::reservations()`.
- Tras implementar la relación: 1/1 verde.

## Cambios

- `app/Models/Tenant.php`: método `reservations(): HasMany`.
- `app/Http/Controllers/ProjectController.php`: `index` simplificado (sin redirects inalcanzables, sin `Request` innecesario).
- `tests/Feature/TenantRelationsTest.php`: nuevo.

## Decisiones

- El check del controlador se eliminó en vez de solo comentarlo: `EnsureTenantContext` ya redirige/404 antes de entrar a la acción (verificado en `routes/web.php:24-29`), por lo que las ramas eran inalcanzables. Si el middleware se quita de la ruta, el test de `TenantContextTest` (400 JSON) lo evidenciará.
- Sin commit: la tarea no lo pidió y la rama tiene cambios ajenos sin commitear.

## Blockers / notas

- `phpunit.xml` fuerza sqlite `:memory:` y este PHP no tiene `pdo_sqlite`; la suite se corrió con overrides:
  `DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5434 DB_DATABASE=saas_demo_test DB_USERNAME=saas DB_PASSWORD=secret php artisan test`
  contra un Postgres temporal en Docker (`u4t1-test-pg`), removido al terminar.
