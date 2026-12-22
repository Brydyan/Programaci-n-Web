# Apply Progress — SDD Task Enhancements

**SDD**: `openspec/changes/back/2026-12-19-task-enhancements/`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres
**Skill**: `02-builder-sdd` (+ `test-driven-development`, `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Migration | [x] | `2026_12_19_000005_add_enhancements_to_tasks_table.php`: `assigned_to` FK nullOnDelete, `due_date`, `priority` enum default medium. |
| B. Modelo Task | [x] | Fillable + casts (`due_date` date, `priority` string), `assignedUser()`, `scopeOverdue`, `scopeAssignedTo`. |
| C. Livewire TaskList (PHP) | [x] | Propiedades `editingAssignedTo/editingDueDate/editingPriority`; pobladas en `startEdit`; `saveEdit` valida tenant (`Rule::exists users where tenant_id`), fecha y prioridad; `render` pasa `$tenantUsers`. |
| D. Vista TaskList (Blade) | [x] | Select de asignado ("Sin asignar"), date input, select de prioridad en la edición inline; badge de prioridad (Alta rojo / Media amber / Baja gris), fecha límite en rojo si vencida y nombre del asignado en la fila. |
| E. Dashboard | [x] | `myTasks` (assigned_to = auth, !is_done, with project, latest due_date, limit 5) y sección "Mis tareas pendientes" con proyecto, badge y fecha roja si vencida. |
| F. Seeder + Tests | [x] | Seeder con `assigned_to`, `due_date` y `priority` en las tareas existentes; tests nuevos en `TaskListTest` (persistencia de los 3 campos y rechazo cross-tenant). |

## Test counts (before → after)

- Suite completa: 132 → 134 tests (2 nuevos en `TaskListTest`; además se agregó 1 test del dashboard en un paso posterior de verificación, total suite final 135 con 134 pasados).
- Foco `TaskListTest`: 8 → 10 passed.
- Foco `DashboardTest`: 9 → 10 passed.
- Único fallo restante: `RegistrationTest::test_new_users_can_register` (preexistente, no relacionado).

## RED observado

- `test_save_edit_persists_assignment_due_date_and_priority` y `test_save_edit_rejects_assigned_user_from_another_tenant`: fallaban antes de A-C (propiedades inexistentes), verdes después.

## Blockers / notas

- Subagentes no disponibles en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
- `phpunit.xml` fuerza sqlite sin driver en este PHP: la suite se corrió con overrides de entorno contra un Postgres temporal en Docker (removido al terminar).
- `task_priority`/`due_date` del CSV export ahora tienen datos reales en `tasks`; el export usa el placeholder `pending` para prioridad según su ODD previo (no se tocó aquí).
