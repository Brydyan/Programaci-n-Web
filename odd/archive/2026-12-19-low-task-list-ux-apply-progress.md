# Apply Progress — ODD-009 Task list UX

**ODD**: `odd/tasks/2026-12-19-low-task-list-ux.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + verificación visual con Playwright
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Accesibilidad del toggle | hecho | `aria-pressed="{{ $task->is_done ? 'true' : 'false' }}"` y `title` descriptivo (`Mark as done` / `Mark as pending`). |
| B. Texto del botón | hecho | `Add` → `Add task`. |
| C. Feedback de carga | hecho | `wire:target="addTask"` y `wire:target="saveEdit"` con `wire:loading.attr="disabled"` + `wire:loading.class="opacity-50"` en los botones primarios. |
| Funcional | hecho | Playwright: agregar tarea y toggle cambia `aria-pressed` false → true. |
| Regresión TaskListTest | hecho | 7 tests del componente en verde. |

## RED observado

`test_task_list_markup_exposes_accessibility_and_loading_state`: fallaba (sin `aria-pressed`, botón "Add", sin `wire:loading`). Tras implementar: verde.

## Evidencia

- PHPUnit (3 archivos UI): 20 tests, 20 passed, 51 assertions.
- Suite completa: 99 tests, 98 passed, 1 failed (`RegistrationTest`, preexistente).
- Playwright: `aria-pressed` false → true tras click, botón "Add task" operativo.

## Cambios

- `resources/views/livewire/task-list.blade.php` (único archivo de producción).
- `tests/Feature/TaskListTest.php` (nuevo test de markup).

## Decisiones

- `aria-pressed` en el botón toggle comunica el estado actual y complementa el carácter Unicode (que queda como señal visual, no la única).
- Se usa `wire:target` para no deshabilitar botones ajenos a la acción en curso.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
- Hallazgo colateral durante la verificación: `public/hot` (marcador del dev server Vite) estaba horneado en la imagen y desactivaba todo el JS de Livewire en el perfil endurecido. Se excluyó en `.dockerignore` y se regeneraron los assets (`npm run build`) para la verificación en navegador.
