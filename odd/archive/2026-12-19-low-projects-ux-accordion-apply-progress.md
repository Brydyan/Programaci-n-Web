# Apply Progress — ODD-013 Projects UX (acordeón, progreso, modal)

**ODD**: `odd/tasks/2026-12-19-low-projects-ux-accordion.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + Playwright en navegador real
**Skill**: `02-builder-odd` (+ `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Acordeón colapsable | hecho | `x-data="{ editing: false, open: {{ $loop->first ? 'true' : 'false' }} }"`; header-título como `<button aria-expanded>` con chevron que rota (`rotate-90`); edición y TaskList dentro de `x-show="open"`. |
| B. Mini barra de progreso | hecho | `$doneCount`/`$totalCount` desde `$project->tasks` eager-loaded (cero queries extra); barra `h-1` + texto `X/Y tareas`, visible colapsado. |
| C. Formulario en modal | hecho | Botón `+ Nuevo proyecto` que abre `<x-modal name="create-project">`; el submit recarga y cierra el modal. |
| D. Confirmación con conteo | hecho | Mensaje `¿Eliminar '{nombre}' y sus {N} tarea(s)?` usando `$project->tasks->count()`. |
| Regresión `ProjectControllerTest` | hecho | 8 tests verdes (incluye el nuevo de acordeón/progreso/modal). |

## RED observado

No se observó RED clásico en este lote: la vista se implementó antes de escribir los tests de regresión. El test nuevo (`test_projects_page_renders_accordion_progress_and_create_modal`) se agregó después y pasa sobre la implementación; queda como pin de regresión. Lo registro tal cual para no inventar evidencia.

## Evidencia

- PHPUnit (ProjectControllerTest + DashboardTest + ContactTest): 26 tests, 26 passed, 93 assertions.
- Suite completa: 114 tests, 113 passed, 1 failed (`RegistrationTest`, preexistente).
- Playwright (navegador real):
  - Alpha abierto por defecto (`aria-expanded=true`), Beta cerrado; click colapsa.
  - Barra y texto `1/2 tareas` visibles.
  - `+ Nuevo proyecto` abre el modal; submit crea y lista `Proyecto Modal`.
  - Confirm de delete contiene el nombre del proyecto.

## Cambios

- `resources/views/projects/index.blade.php` (único archivo de producción).
- `tests/Feature/ProjectControllerTest.php` (test de regresión).

## Decisiones

- El toggle es el bloque título + progreso (botón semántico con `aria-expanded`), no todo el header: los botones Edit/Delete quedan fuera para no disparar el acordeón.
- Primer proyecto abierto por `$loop->first`; el resto colapsado.
- Texto del progreso y del confirm en español, tal como los especifica el ODD.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
