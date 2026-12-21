# ODD — LOW: Cobertura de tests faltante (ProjectController, TaskList, BelongsToTenant)

**Severidad**: LOW
**Padre SDD**: implícito en arquitectura multi-tenant (ODD-002 high-tenant-isolation-guard)
**Ámbito**: `unidad3-saas-demo/src/tests/Feature/`, `src/app/Http/Controllers/ProjectController.php`, `src/app/Livewire/TaskList.php`, `src/app/Models/Concerns/BelongsToTenant.php`
**Origen**: codegraph review 2026-12-19 — codegraph no encontró tests en 3 caller hops para estos módulos.

## Problema

- `ProjectController`: sin tests. Tiene lógica de tenant redirect (líneas 15-23) que no está cubierta.
- `TaskList` (Livewire): sin tests. Contiene `addTask`, `toggle`, `saveEdit`, `deleteTask` — toda la lógica de tareas sin cobertura.
- `BelongsToTenant` trait: sin tests directos. El global scope (fail-closed `whereRaw('1=0')` en HTTP sin tenant) es crítico para el aislamiento y no está ejercitado en test aislado.

## Scope (A-F)

- **A. Tests `ProjectController`**: `index` redirige al subdominio si no hay tenant; `store` crea proyecto en el tenant correcto; `update` y `destroy` respetan BelongsToTenant scope (otro tenant no puede tocar proyectos ajenos).
- **B. Tests `TaskList` (Livewire)**: `addTask` crea tarea en el proyecto correcto; `toggle` cambia `is_done`; `saveEdit` actualiza título; `deleteTask` elimina; operaciones cross-tenant fallan (task de otro proyecto no accesible).
- **C. Tests `BelongsToTenant` trait**: sin tenant en contexto → query retorna vacío (fail-closed); con tenant → solo registros del tenant; `creating` auto-asigna `tenant_id`.
- **D. Regresión**: suite completa verde.

## Checklist

- [ ] A. Tests `ProjectController` (index redirect, store, update, destroy + cross-tenant)
- [ ] B. Tests `TaskList` Livewire (addTask, toggle, saveEdit, deleteTask + cross-tenant)
- [ ] C. Tests `BelongsToTenant` (fail-closed, scope, auto-assign)
- [ ] D. Suite completa verde

## Criterio de aceptación

- Cada método público de `ProjectController` tiene al menos un test.
- Cada acción de `TaskList` tiene al menos un test del flujo feliz.
- El comportamiento fail-closed de `BelongsToTenant` está probado con un modelo concreto.
- Suite ≥ tests actuales (no regresión).

## Reference

- `src/app/Http/Controllers/ProjectController.php`
- `src/app/Livewire/TaskList.php`
- `src/app/Models/Concerns/BelongsToTenant.php`
- `src/tests/Feature/` (referencia de estilo: `OrderTest.php`, `ReservationTest.php`)
