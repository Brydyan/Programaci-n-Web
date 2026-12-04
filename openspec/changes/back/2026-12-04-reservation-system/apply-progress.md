# Apply Progress: Reservation System

## Tasks
- [x] DB/Migration: `reservations` table, índices base, índice lookup conflicto `idx_reservations_conflict_lookup (tenant_id, date, time, status)` (desvío controlado: unique parcial por status no portable SQLite/MySQL; conflicto validado en app). 
- [x] Model: `Reservation` con `BelongsToTenant`, casts, estados, `canTransitionTo()`, `cancel()`, scopes `active()/upcoming()`.
- [x] Validation: `StoreReservationRequest`, `UpdateReservationStatusRequest`, `ValidReservationDate`, `CheckReservationAvailability`.
- [x] Controller/Routes: `ReservationController` + rutas auth `/reservations*` (index/show/store/updateStatus/destroy).
- [x] Tests: Feature coverage creada (`ReservationTest`, 9 tests). Ejecutada en pgsql testing: **9 passed, 30 assertions** (`php artisan test --env=testing --filter ReservationTest`).
- [x] Task E (perf/query): benchmark con 1000 reservas/tenant en pgsql (`saas_demo_test`): listado `active+upcoming+orderBy(date,time)+paginate(50)` => **3 queries, ~4.55ms**. Queries: count aggregate + page select + tenant eager load. Índice `idx_reservations_conflict_lookup` presente.
- [x] Task F (docs): documentación API creada en `unidad3-saas-demo/src/docs/RESERVATIONS_API.md` (endpoints, body, reglas, workflow, errores). OpenAPI formal no generado; doc markdown suficiente para cierre SDD.

## Evidence
- Routes: `php artisan route:list --path=reservations` => 5 rutas.
- Static: `php -l` OK en archivos SDD.
- Tests pgsql: `ReservationTest` 9/9 pass, 30 assertions.
- Perf: 1000 rows, 3 queries, ~4.55ms.

## Notes / Desvíos
- D2 desvío: no unique parcial por status por portabilidad; se usa índice lookup + validación de solapamiento en app (`CheckReservationAvailability`).
- Fix de entorno test: agregado `TenantFactory` + `HasFactory` en `Tenant`; agregado `Reservation::cancel()` para destroy.
