# ODD — LOW: Modelo Tenant incompleto y cleanup ProjectController

**Severidad**: LOW
**Padre SDD**: `2026-12-04-reservation-system` (SDD2) — Tenant es modelo central de tenancy
**Ámbito**: `unidad3-saas-demo/src/app/Models/Tenant.php`, `src/app/Http/Controllers/ProjectController.php`
**Origen**: codegraph review 2026-12-19.

## Problema

- `Tenant` declara `users()`, `projects()`, `tasks()`, `contacts()` pero falta `reservations()` HasMany. `Reservation` usa `BelongsToTenant` y tiene `tenant_id`; la relación inversa desde `Tenant` está rota por omisión.
- `ProjectController::index` (líneas 15-23): doble verificación de tenant. El middleware `EnsureTenantContext` ya garantiza que si llegamos aquí hay tenant en el `TenantManager`. El check manual es ruido que puede enmascarar si el middleware se quita de la ruta en el futuro.

## Scope (A-F)

- **A. `Tenant::reservations()`**: agregar `public function reservations(): HasMany` consistente con `projects()`, `tasks()`, `contacts()`.
- **B. Cleanup `ProjectController::index`**: simplificar el doble tenant check. Si `EnsureTenantContext` está en la ruta, `$tenancy->tenant()` nunca es null en ese punto — documentar el invariante o quitar el check redundante.
- **C. Test `Tenant::reservations()`**: relación retorna solo reservas del tenant correcto.
- **D. Regresión**: suite completa verde.

## Checklist

- [ ] A. `Tenant::reservations()` HasMany agregado
- [ ] B. `ProjectController::index` simplificado con comentario de invariante
- [ ] C. Test de relación `reservations()`
- [ ] D. Suite completa verde

## Criterio de aceptación

- `$tenant->reservations()` retorna instancias de `Reservation` filtradas por `tenant_id`.
- `ProjectController::index` no tiene código dead/redundante sin comentario de justificación.
- Suite ≥ tests actuales (no regresión).

## Reference

- `src/app/Models/Tenant.php:14-33`
- `src/app/Http/Controllers/ProjectController.php:13-30`
- `src/app/Http/Middleware/EnsureTenantContext.php` (invariante que garantiza tenant)
