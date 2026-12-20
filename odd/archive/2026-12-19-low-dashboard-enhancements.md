# ODD-014 — Dashboard: barra de progreso, colores semánticos y proyectos recientes

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review + ux-designer

## Problema

El dashboard (mejorado en ODD-010) aún tiene tres oportunidades:

1. **Sin indicador de progreso global**: las stat cards muestran números pero no la relación entre tareas completadas y totales.
2. **Colores no semánticos**: todas las métricas usan el mismo estilo visual. No hay identidad por tipo de dato.
3. **Sin actividad reciente**: el dashboard se siente estático — no sirve de punto de acceso rápido al trabajo activo.

## Scope

**A.** Barra de progreso global en `dashboard.blade.php`:
- Debajo de las 4 stat cards, barra `bg-gray-200` con relleno `bg-indigo-600`
- Ancho calculado: `{{ $tasksCount > 0 ? round($tasksDone / $tasksCount * 100) : 0 }}%` via `style="width: X%"`
- Texto auxiliar: `"X% de tareas completadas"` o `"Sin tareas aún"` si `$tasksCount === 0`
- No mostrar cuando `$tasksCount === 0`

**B.** Colores semánticos en stat cards:
- Proyectos: borde izquierdo `border-l-4 border-indigo-500`
- Tareas totales: `border-l-4 border-amber-400`
- Completadas: `border-l-4 border-emerald-500` (ya tiene `text-green-600`, alinear)
- Contactos: `border-l-4 border-sky-500`

**C.** Sección "Proyectos recientes" en `DashboardController` + vista:
- En `DashboardController::__invoke()`: agregar `'recentProjects' => Project::with('tasks')->latest()->limit(5)->get()`
- En `dashboard.blade.php`: nueva card con lista de hasta 5 proyectos, nombre + progreso `X/Y` + link implícito a `/projects`
- Solo mostrar si `$projectsCount > 0`

## Archivos a tocar

- `src/resources/views/dashboard.blade.php`
- `src/app/Http/Controllers/DashboardController.php`

## Checklist

- [ ] A: barra de progreso visible con datos reales cuando `$tasksCount > 0`
- [ ] A: barra no aparece en empty state
- [ ] B: cada stat card tiene borde izquierdo de color único
- [ ] C: sección "Proyectos recientes" visible con al menos 1 proyecto
- [ ] C: cada ítem muestra nombre + conteo `X/Y tareas`
- [ ] C: sección no aparece cuando `$projectsCount === 0`
- [ ] `DashboardController` pasa `recentProjects` a la vista
- [ ] No hay regresión en la lógica de redirección del controller

## Apply-progress

Ver: `2026-12-19-low-dashboard-enhancements-apply-progress.md` (crear al ejecutar)
