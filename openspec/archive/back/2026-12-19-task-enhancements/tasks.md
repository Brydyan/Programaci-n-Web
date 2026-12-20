# Tasks — Task Enhancements

## A — Migration

**Archivo**: `database/migrations/XXXX_add_enhancements_to_tasks_table.php`

Columnas a agregar:
- `assigned_to` — `unsignedBigInteger`, nullable, FK `users.id` ON DELETE SET NULL
- `due_date` — `date`, nullable
- `priority` — `enum(['low','medium','high'])`, default `'medium'`

```php
$table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
$table->date('due_date')->nullable();
$table->enum('priority', ['low', 'medium', 'high'])->default('medium');
```

## B — Modelo Task

**Archivo**: `app/Models/Task.php`

- Agregar `assigned_to`, `due_date`, `priority` a `$fillable` (o al atributo `#[Fillable]`)
- Cast: `'due_date' => 'date'`, `'priority' => 'string'`
- Relación: `assignedUser(): BelongsTo` → `User::class` con FK `assigned_to`
- Scope: `scopeOverdue(Builder $q)` → `whereNotNull('due_date')->where('due_date', '<', now())->where('is_done', false)`
- Scope: `scopeAssignedTo(Builder $q, int $userId)` → `where('assigned_to', $userId)`

## C — Livewire TaskList

**Archivo**: `app/Livewire/TaskList.php`

- Agregar propiedades: `$editingAssignedTo = null`, `$editingDueDate = ''`, `$editingPriority = 'medium'`
- En `startEdit()`: poblar los nuevos campos desde el task
- En `saveEdit()`: validar y persistir `assigned_to` (debe ser user del mismo tenant o null), `due_date` (nullable date), `priority` (in:low,medium,high)
- En `render()`: pasar `$tenantUsers` (users del tenant actual para el selector)

## D — Vista TaskList

**Archivo**: `resources/views/livewire/task-list.blade.php`

En el formulario de edición inline (`@if ($editingId === $task->id)`):
- Select de `$tenantUsers` para `assigned_to` (con opción "Sin asignar")
- Input `type="date"` para `due_date`
- Select `low/medium/high` para `priority` con badges de color

En la visualización de cada tarea (fila normal):
- Badge de prioridad: `Alta` en rojo, `Media` en amber, `Baja` en gris
- Fecha de vencimiento si existe, en rojo si está vencida (`due_date < today && !is_done`)
- Nombre del asignado si existe (ya se muestra `$task->user->name` para el creador — reemplazar por `$task->assignedUser->name`)

## E — Dashboard

**Archivo**: `app/Http/Controllers/DashboardController.php` + `resources/views/dashboard.blade.php`

- En el controller: agregar `'myTasks' => Task::where('assigned_to', auth()->id())->where('is_done', false)->with('project')->latest('due_date')->limit(5)->get()`
- En la vista: nueva sección "Mis tareas pendientes" debajo de las stat cards, visible solo cuando `$myTasks->isNotEmpty()`
- Cada ítem muestra: nombre de tarea, proyecto padre, badge de prioridad, fecha límite (roja si vencida)

## F — Seeder + Tests

**Seeder**: `database/seeders/DatabaseSeeder.php`
- Agregar `assigned_to`, `due_date`, `priority` a las tareas existentes del seeder

**Tests**: `tests/Feature/TaskListTest.php`
- Agregar casos: edit guarda `assigned_to`, `due_date`, `priority`
- Agregar caso: `assigned_to` de otro tenant es rechazado con validación

## Apply-progress

Ver: `apply-progress.md` (completar al ejecutar)
