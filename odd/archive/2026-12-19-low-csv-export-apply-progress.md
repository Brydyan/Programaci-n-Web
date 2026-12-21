# Apply Progress — ODD-016 CSV export

**ODD**: `odd/tasks/2026-12-19-low-csv-export.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit)
**Runner**: `php artisan test` sobre Postgres
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Export de contactos | hecho | `GET /contacts/export` → `StreamedResponse` `text/csv`, columnas `name,email,phone,company,notes,created_at`, `contacts-YYYY-MM-DD.csv`. |
| B. Export de proyectos/tareas | hecho | `GET /projects/export`, una fila por tarea, proyectos sin tareas con una fila vacía en columnas de tarea, `projects-YYYY-MM-DD.csv`. |
| C. Botones | hecho | `Exportar CSV` en la vista de proyectos y en el header de Directory (vive en `livewire/contact-form.blade.php`, no en `contacts/index.blade.php`: ahí está el header real). |
| Cross-tenant | hecho | Test: el CSV de Acme no contiene datos de Globex. |

## RED observado

No RED clásico: el export se implementó antes del test en este lote; `ExportTest` se agregó después como pin de regresión (4 tests).

## Evidencia

- 4 tests de export verdes; suite completa 132 tests, 131 passed (fallo `RegistrationTest` preexistente).
- Hardening extra: se neutraliza la inyección de fórmulas de spreadsheet (celdas que empiezan con `= + - @` se prefijan con `'`), con test.

## Cambios

- `ContactController::export`, `ProjectController::export`, rutas `contacts.export`/`projects.export`, botones en las vistas.
- `tests/Feature/ExportTest.php` (nuevo).

## Decisiones

- Se usa `fputcsv` (quoting estándar cuando el campo contiene espacios/comas) y se parsea el CSV en los tests en vez de comparar strings.
- `task_priority` sale como `pending` (constante actual, no hay columna de prioridad) y `due_date` vacío (no existe columna): se documentan como placeholders.
- `Project::with(['tasks.user'])` para resolver `assigned_to_name` sin N+1.

## Blockers / notas

- Subagentes no disponibles en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
