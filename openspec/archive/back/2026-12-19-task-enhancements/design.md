# Design — Task Enhancements

## D1 — Columna `priority`: enum vs integer vs string

**Decisión**: enum en DB (`low`, `medium`, `high`) + cast en Eloquent.

**Alternativa descartada**: integer (0/1/2). Los integers requieren mapeo constante en la UI y en los tests. String `enum` es auto-documentado, legible en queries directas y la DB garantiza valores válidos.

**Alternativa descartada**: string libre sin restricción. Sin constraint, cualquier valor entraría en la columna — sin validación a nivel DB.

## D2 — ¿Reemplazar `is_done` con estados intermedios (`todo/in_progress/done`)?

**Decisión**: NO — mantener `is_done` boolean y agregar `priority` como dimensión ortogonal.

**Razón**: `is_done` ya tiene tests (TaskListTest), ya tiene comportamiento en la UI (toggle, line-through) y ya tiene semántica clara. Cambiar a FSM requeriría migrar datos existentes, reescribir el toggle Livewire, actualizar todos los tests y decidir la semántica de "in_progress" (¿quién la mueve? ¿automáticamente?). El valor incremental no justifica el riesgo de regresión en este sprint.

`priority` responde a una pregunta diferente (¿cuán urgente es?) y es ortogonal a si está hecha o no. Se pueden combinar: "Alta prioridad + pendiente = requiere atención hoy".

## D3 — `assigned_to`: FK a `users` o a `user_id` del mismo tenant

**Decisión**: FK nullable a `users.id` con constraint `ON DELETE SET NULL`.

**Razón**: si el usuario es desactivado o eliminado, la tarea no debe desaparecer — solo queda sin asignado. `ON DELETE SET NULL` lo garantiza a nivel DB sin lógica adicional en la app.

**Validación**: en la capa de aplicación, validar que el `assigned_to` pertenezca al mismo tenant que la tarea (en `TaskList::addTask` y `TaskList::saveEdit`).

## D4 — Dónde mostrar el selector de asignado y fecha

**Decisión**: en el formulario de edición inline del TaskList (el que ya existe con `wire:model="editingTitle"`), agregar los nuevos campos. El formulario de creación solo tiene `title` para mantener la adición rápida.

**Razón**: separar "crear rápido" (solo título) de "detallar" (asignar, fecha, prioridad). Forzar todos los campos en la creación crea fricción para el caso más común (añadir una tarea rápida).
