# Apply Progress — ODD-008 Projects layout

**ODD**: `odd/tasks/2026-12-19-low-projects-layout.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + verificación visual con Playwright
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Descripción fuera del header | hecho | `<p class="mt-1 text-sm text-gray-500">` debajo del nombre/botones, solo si hay descripción. |
| B. Confirmación Alpine | hecho | `x-on:submit.prevent="confirm(...) && $el.submit()"` (Alpine ya cargado por Livewire); sin `onsubmit` nativo. |
| C. Form de edición intacto | hecho | `x-show="editing"` no se tocó; `ProjectControllerTest` cubre update. |
| Visual 320px | hecho | Playwright con nombre + descripción largos: `scrollWidth - clientWidth <= 1` a 320px. |
| Funcional borrado + cascade | hecho | Test PHPUnit: proyecto y sus tasks desaparecen. Playwright: dialog de confirmación aceptado y proyecto removido de la lista. |

## RED observado

- `test_project_description_renders_below_header_as_secondary_text`: fallaba (la descripción estaba en el flex row como `<h5>`).
- `test_projects_page_uses_alpine_confirmation_for_delete`: fallaba (`x-on:submit.prevent` ausente y `onsubmit` presente).
- Tras implementar: verdes (suite UI 20/20).

## Evidencia

- PHPUnit (3 archivos UI): 20 tests, 20 passed, 51 assertions.
- Suite completa: 99 tests, 98 passed, 1 failed (`RegistrationTest`, preexistente).
- Playwright: descripción visible como texto secundario, sin overflow horizontal a 320px, borrado con confirmación.

## Cambios

- `resources/views/projects/index.blade.php` (único archivo de producción).
- `tests/Feature/ProjectControllerTest.php` (aserciones de markup + cascade).

## Decisiones

- La descripción se renderiza con `@if` para no dejar un `<p>` vacío.
- El handler Alpine vive en el `x-data` del contenedor de la card (no se agrega un `x-data` nuevo al form).
- `confirm()` nativo se mantiene como diálogo, pero ahora disparado desde Alpine igual que el resto de la app.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
