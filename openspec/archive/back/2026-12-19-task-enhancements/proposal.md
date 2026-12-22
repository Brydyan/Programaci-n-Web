# SDD — Task Enhancements: assigned_to, due_date, priority

**Fecha**: 2026-12-19
**Estado**: Propuesta — pendiente de feedback de Arquitecto

## Propuesta

Transformar las tareas de un simple toggle done/pending a una herramienta real de coordinación de equipo. Actualmente una tarea solo tiene `title` e `is_done`. El equipo no sabe quién la hace, para cuándo, ni qué tan urgente es.

**Goal**: que el Dashboard muestre "mis tareas pendientes" y "vencidas hoy", y que la lista de tareas comunique responsabilidad y urgencia de un vistazo.

**Usuarios afectados**: todos los miembros del tenant que usan proyectos diariamente.

## Scope

### Dentro del scope
- Agregar `assigned_to` (FK nullable a `users`), `due_date` (nullable date) y `priority` (enum `low/medium/high`, default `medium`) a la tabla `tasks`
- UI en `TaskList` Livewire: selector de asignado, date picker de vencimiento, badge de prioridad
- Dashboard: sección "Mis tareas" filtrada por `assigned_to = auth()->id()` + indicador de tareas vencidas
- Seeder: actualizar con datos de ejemplo usando los nuevos campos

### Fuera del scope
- Notificaciones por email al asignar (eso es un job separado)
- Historial de cambios / audit log
- Cambiar el FSM de `is_done` a estados intermedios (es una decisión de diseño separada — ver D2)
- Vista de tareas independiente de proyectos

## Decisiones de diseño clave

Ver `design.md` para D1–D3 con alternativas descartadas.
