# Apply Progress — LOW: Cobertura de tests faltante

**ODD**: `odd/tasks/2026-12-19-low-test-coverage.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres (puerto 5434)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Tests ProjectController | hecho | `tests/Feature/ProjectControllerTest.php`: 7 tests (index view, redirect al subdominio, 400 JSON, store, update, destroy, cross-tenant 404 en update/delete). |
| B. Tests TaskList Livewire | hecho | `tests/Feature/TaskListTest.php`: 6 tests (addTask + validación, toggle, saveEdit, deleteTask, tarea de otro proyecto lanza `ModelNotFoundException`). |
| C. Tests BelongsToTenant | hecho | `tests/Feature/BelongsToTenantTest.php`: 3 tests (scope por tenant, fail-closed sin contexto en HTTP, auto-asignación de `tenant_id` al crear). |
| D. Regresión | hecho | Suite completa: 92 tests, 91 passed, 1 failed (`RegistrationTest::test_new_users_can_register`, preexistente). Sin regresión. |

## RED observado

- Los tres módulos no tenían tests (codegraph no encontró cobertura en 3 hops).
- Durante la escritura: el test cross-project inicialmente no propagaba la excepción porque Livewire 4 la enruta por el exception handler de Laravel. Se corrigió el test con `$this->withoutExceptionHandling()` (mecanismo estándar de Laravel), tras confirmar con una sonda directa de Eloquent que el `findOrFail` sí lanza `ModelNotFoundException`.

## Cambios

- `tests/Feature/ProjectControllerTest.php` (nuevo).
- `tests/Feature/TaskListTest.php` (nuevo).
- `tests/Feature/BelongsToTenantTest.php` (nuevo).

Sin cambios de código de producción: la cobertura encontró que el comportamiento actual es correcto.

## Decisiones

- El "index redirige al subdominio" se prueba ahora como comportamiento de `EnsureTenantContext` (el controlador ya no tiene redirects tras U4T1-01/cleanup): `assertRedirect('http://acme.localhost/projects')` y 400 para JSON.
- Para ejercitar la rama fail-closed del trait (que solo aplica fuera de consola) se emula la petición HTTP con reflexión sobre `Application::$isRunningInConsole`, restaurándolo en `finally`.
- Se usan modelos concretos (`Project`, `Task`, `Order`) en vez de crear un modelo de prueba.

## Blockers / notas

- `phpunit.xml` fuerza sqlite `:memory:` y este PHP no tiene `pdo_sqlite`; la suite se corrió con overrides:
  `DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5434 DB_DATABASE=saas_demo_test DB_USERNAME=saas DB_PASSWORD=secret php artisan test`
  contra un Postgres temporal en Docker (`u4t1-test-pg`), removido al terminar.
- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
