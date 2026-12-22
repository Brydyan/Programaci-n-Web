# Apply Progress — ODD-011 Toast notifications

**ODD**: `odd/tasks/2026-12-19-med-toast-notifications.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + verificación en navegador con Playwright
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Componente Alpine de toast | hecho | En `layouts/app.blade.php`: escucha `x-on:toast.window`, esquina inferior derecha, auto-cierre a 3s, variantes `success` (verde), `error` (rojo), `info` (gris), `aria-live="polite"`. |
| B. ContactForm con dispatch | hecho | `save`, `updateContact` y `deleteContact` despachan `toast` success; sin `session()->flash()`. |
| C. TaskList con dispatch | hecho | `addTask`, `saveEdit` y `deleteTask` despachan `toast` success (`cancelEdit` no despacha). |
| D. Eliminar bloques flash | hecho (con matiz) | Se eliminó `session('contact_status')` de `livewire/contact-form.blade.php`. En `contacts/index.blade.php` NO se eliminó el banner `session('status')` porque `ContactController` todavía lo usa para acciones no-Livewire (regla E). |
| E. Flash de ProjectController intacto | hecho | `projects/index.blade.php` conserva su banner `session('status')`. |

## RED observado

- `ContactTest::test_livewire_contact_actions_dispatch_toasts` (nuevo): fallaba, no había dispatch.
- `TaskListTest::test_task_actions_dispatch_toasts` (nuevo): fallaba.
- `DashboardTest::test_layout_renders_toast_container` (nuevo): fallaba, no existía el contenedor.

Foco: 16 tests, 13 passed antes; 16/16 después.

## Evidencia

- PHPUnit (ContactTest + TaskListTest + DashboardTest): 16 tests, 16 passed, 55 assertions.
- Suite completa: 102 tests, 101 passed, 1 failed (`RegistrationTest`, preexistente).
- Playwright (navegador real, stack endurecido): crear contacto muestra el toast "Contact created." con clase `bg-green-600` y desaparece automáticamente antes de 6s (auto-cierre a 3s visible).

## Cambios

- `resources/views/layouts/app.blade.php`: contenedor de toasts Alpine.
- `app/Livewire/ContactForm.php`: dispatch en lugar de flash.
- `app/Livewire/TaskList.php`: dispatch en add/save/delete.
- `resources/views/livewire/contact-form.blade.php`: bloque `contact_status` eliminado.
- Tests: `ContactTest`, `TaskListTest` y `DashboardTest` extendidos.

## Decisiones

- El evento se emite con parámetros nombrados (`message`, `type`) y Alpine los lee desde `$event.detail`.
- `aria-live="polite"`: los toasts no interrumpen al lector de pantalla; el contenedor siempre existe para que los cambios se anuncien.
- Auto-cierre 3s según el ODD (la guía UX general recomienda 4-8s; si se quiere más tiempo para lectura accesible, ajustar el `setTimeout`).
- La variante `error` queda soportada por el componente aunque hoy solo se despachan `success` (no hay acciones que fallen silenciosamente con feedback).

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
