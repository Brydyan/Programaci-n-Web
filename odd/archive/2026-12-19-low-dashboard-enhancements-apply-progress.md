# Apply Progress — ODD-014 Dashboard enhancements

**ODD**: `odd/tasks/2026-12-19-low-dashboard-enhancements.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + Playwright en navegador real
**Skill**: `02-builder-odd` (+ `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Barra de progreso global | hecho | `bg-gray-200` con relleno `bg-indigo-600` al `round(done/total*100)%`; texto `X% de tareas completadas`; oculta si `$tasksCount === 0`. |
| B. Colores semánticos | hecho | `border-l-4` indigo (proyectos), amber (tareas), emerald (completadas, cifra alineada a `text-emerald-600`) y sky (contactos). |
| C. Proyectos recientes | hecho | `DashboardController` pasa `recentProjects` (`with('tasks')->latest()->limit(5)`); card con nombre + `X/Y tareas` y link a `/projects`; solo si `$projectsCount > 0`. |
| Sin regresión de redirección | hecho | Tests existentes del controller verdes. |

## RED observado

No se observó RED clásico: implementación antes de los tests en este lote. Los tests de regresión se agregaron después y pasan. Sin evidencia RED inventada.

## Evidencia

- PHPUnit: 26/26 en foco (93 assertions); suite completa 114 tests, 113 passed, fallo `RegistrationTest` preexistente.
- Playwright: `50% de tareas completadas` visible, `Recent projects` con `1/2 tareas`, y las 4 cards con su borde de color correcto.

## Cambios

- `app/Http/Controllers/DashboardController.php`: `recentProjects`.
- `resources/views/dashboard.blade.php`: progreso, bordes, recientes.
- `tests/Feature/DashboardTest.php`: 3 tests de regresión.

## Decisiones

- La barra solo se renderiza con tareas (según el ODD); no hay rama "Sin tareas aún" porque el bloque no existe en ese caso.
- Los proyectos recientes usan `tasks` eager-loaded para no generar N+1 al contar completadas.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
