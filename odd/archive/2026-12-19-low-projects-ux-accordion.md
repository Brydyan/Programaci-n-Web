# ODD-013 — Projects: acordeón, barra de progreso y modal de creación

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review + ux-designer

## Problema

La página de proyectos tiene tres problemas de usabilidad con muchos proyectos:

1. **Sin colapsado**: todos los proyectos con todas sus tareas aparecen expandidos. Con 5+ proyectos la página se vuelve inmanejable.
2. **Sin indicador de progreso**: no hay forma rápida de ver el estado de un proyecto sin leer cada tarea.
3. **Formulario de creación siempre visible**: ocupa espacio permanente en el top de la página desplazando el contenido útil hacia abajo.
4. **Confirmación de delete sin contexto**: el modal Alpine no dice cuántas tareas se eliminarán.

## Scope

**A.** Acordeón colapsable en `projects/index.blade.php`:
- Cambiar `x-data="{ editing: false }"` a `x-data="{ editing: false, open: true }"` (primero abierto, resto cerrados)
- El header del proyecto es clickeable para toggle `open`
- El TaskList y la lista de tareas van dentro de `x-show="open"`
- Indicador visual (chevron rotado) según estado

**B.** Mini barra de progreso en header de cada card:
- `$doneCount = $project->tasks->where('is_done', true)->count()` y `$totalCount = $project->tasks->count()` — datos ya eager-loaded en el controller, cero queries extra
- Barra delgada (`h-1`) debajo del nombre, visible incluso cuando está colapsado
- Texto `"X/Y tareas"` en `text-xs text-gray-400`

**C.** Formulario de creación en modal:
- Reemplazar el card de formulario fijo por un botón `+ Nuevo proyecto` que abre `<x-modal>`
- El formulario vive dentro del modal con el mismo HTML existente
- El modal se cierra al hacer submit exitoso (recarga por redirect de ProjectController)

**D.** Confirmación de delete con recuento de tareas:
- Cambiar el mensaje en `x-on:submit.prevent` de ODD-008 para incluir el count
- `"¿Eliminar '{{ $project->name }}' y sus {{ $project->tasks->count() }} tarea(s)?"` — mismo dato eager-loaded

## Archivos a tocar

- `src/resources/views/projects/index.blade.php`

Sin cambios de PHP. Todos los datos necesarios ya vienen en la vista.

## Checklist

- [ ] A: primer proyecto abierto por defecto, resto colapsados
- [ ] A: click en header toggle `open`, chevron rota
- [ ] A: form de edición inline sigue funcionando dentro del acordeón
- [ ] B: barra de progreso visible en header de cada card (colapsado y expandido)
- [ ] B: texto `X/Y tareas` visible
- [ ] C: botón `+ Nuevo proyecto` abre modal de Breeze
- [ ] C: submit redirige y cierra el modal (recarga natural)
- [ ] D: mensaje de confirmación incluye nombre del proyecto y número de tareas
- [ ] No hay regresión en `ProjectControllerTest`

## Apply-progress

Ver: `2026-12-19-low-projects-ux-accordion-apply-progress.md` (crear al ejecutar)
