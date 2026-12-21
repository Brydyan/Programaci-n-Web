# Apply Progress — ODD-010 Dashboard UX

**ODD**: `odd/tasks/2026-12-19-low-dashboard-ux.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + verificación visual con Playwright
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Eliminar "You're logged in!" | hecho | Bloque de placeholder de Breeze removido. |
| B. Stat cards navegables | hecho | Las 4 cards son `<a>`: Projects/Tasks/Completed → `projects.index`, Contacts → `contacts.index`, con `hover:shadow-md transition`. |
| C. Empty state condicional | hecho | `@if ($projectsCount === 0 && $tasksCount === 0 && $contactsCount === 0)` con bienvenida y dos CTAs (`Create your first project`, `Add a contact`). |
| CTAs quick-links con datos | hecho | El bloque de quick-links se conserva en el `@else` (usuarios con datos). |
| Sin cambios en DashboardController | hecho | El controlador no se tocó. |

## RED observado

`tests/Feature/DashboardTest.php` (nuevo):
- `test_dashboard_does_not_show_breeze_placeholder`: fallaba (el placeholder existía).
- `test_empty_state_is_shown_when_everything_is_zero`: fallaba (no existía el empty state).
- `test_stat_cards_link_to_their_sections`: reforzado con `hover:shadow-md`.
- `test_quick_links_remain_for_users_with_data`: pasa y queda como regresión.

Tras implementar: 4/4 verdes.

## Evidencia

- PHPUnit (3 archivos UI): 20 tests, 20 passed, 51 assertions.
- Suite completa: 99 tests, 98 passed, 1 failed (`RegistrationTest`, preexistente).
- Playwright (navegador real, stack endurecido): el dashboard no muestra "You're logged in!", el empty state con CTA se ve y la stat card navega a `/projects`.

## Cambios

- `resources/views/dashboard.blade.php` (único archivo de producción).
- `tests/Feature/DashboardTest.php` (nuevo).

## Decisiones

- Se mantiene un solo bloque de CTA: empty state cuando todo es 0, quick-links cuando hay datos (evita duplicar botones).
- Las cards enlazan como bloque completo (`block` + texto interno), target táctil grande y nombre accesible derivado del contenido.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
- El checkout local tenía `public/build` obsoleto y `public/hot` (Vite dev) horneado en la imagen: se regeneraron los assets y se excluyó `src/public/hot` en `.dockerignore` para poder verificar en navegador.
