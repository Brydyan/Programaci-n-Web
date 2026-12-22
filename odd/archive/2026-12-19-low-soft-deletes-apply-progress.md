# Apply Progress — ODD-017 Soft deletes

**ODD**: `odd/tasks/2026-12-19-low-soft-deletes.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit)
**Runner**: `php artisan test` sobre Postgres
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. `deleted_at` en projects | hecho | Migración `2026_12_19_000001`. |
| B. `deleted_at` en contacts | hecho | Migración `2026_12_19_000002`. |
| C. `deleted_at` en tasks | hecho | Migración `2026_12_19_000003`. |
| C. Cascade de tareas en soft delete | hecho | Evento `deleting` en `Project`: `tasks()->update(['deleted_at' => now()])` (solo tareas vivas, el scope las filtra). |
| D. BelongsToTenant + SoftDeletes | hecho | Los scopes se apilan; test con dos tenants y registros borrados. |
| E. UI sin cambios | hecho | No se agregó papelera ni restore. |

## RED observado

`SoftDeleteTest` (4 tests): 3 fallaban antes de los traits (hard delete), 4/4 verdes después.

## Evidencia

- `SoftDeleteTest` 4/4; suite completa 132 tests, 131 passed (fallo `RegistrationTest` preexistente).
- `ProjectControllerTest::test_destroy_deletes_own_project` se actualizó de `assertDatabaseMissing` a `assertSoftDeleted` (la fila ya no desaparece, según la nueva spec).

## Cambios

- 3 migraciones, `Project`/`Contact`/`Task` con `SoftDeletes`, hook de cascade en `Project`.
- `tests/Feature/SoftDeleteTest.php` (nuevo); ajustes en `ProjectControllerTest` y `TaskListTest`.

## Decisiones

- Se usa el evento `deleting` en vez de sobrescribir `delete()`: mismo efecto, sin romper la firma del framework.
- Las tareas se soft-deletean con query de masas filtrando por el scope (no se tocan las ya borradas).
- Sin UI de restauración: el usuario ve el mismo comportamiento; los datos quedan recuperables por DB/30 días.

## Blockers / notas

- Subagentes no disponibles en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
