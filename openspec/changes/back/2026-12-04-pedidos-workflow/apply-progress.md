# Apply Progress: Pedidos Workflow

## Tasks
- [x] DB/Migration: `orders` table con índices `tenant_id,status,created_at`, `status`, `created_at`.
- [x] Model: `Order` con `BelongsToTenant`, casts, estados, `canTransitionTo()`, scope `recent()`.
- [x] Validation: `StoreOrderRequest`, `UpdateOrderStatusRequest`, `ValidOrderStatusTransition`.
- [x] Controller/Routes: `OrderController` + rutas auth `/orders*` (index/show/store/updateStatus/destroy).
- [x] Tests: Feature coverage creada (`OrderTest`, 10 tests). Ejecutada en pgsql testing: **10 passed, 31 assertions** (`php artisan test --env=testing --filter OrderTest`).
- [x] Task E (perf/query): benchmark con 1000 orders/tenant en pgsql (`saas_demo_test`): `recent()+paginate(50)` => **3 queries, ~3.66ms**. Queries: count aggregate + page select + tenant eager load. Índices pedidos presentes.
- [x] Task F (docs): documentación API creada en `unidad3-saas-demo/src/docs/ORDERS_API.md` (endpoints, params, body, workflow, errores). OpenAPI formal no generado; doc markdown suficiente para cierre SDD.

## Evidence
- Routes: `php artisan route:list --path=orders` => 5 rutas.
- Static: `php -l` OK en archivos SDD.
- Tests pgsql: `OrderTest` 10/10 pass, 31 assertions.
- Perf: 1000 rows, 3 queries, ~3.66ms.

## Commits
- `819934d` `feat(sdd): implement SDD1-SDD3 with documentation`
- `0e1a190` `feat(sdd1): migration + model for orders workflow (tasks A-B)`

## Estado Final
✅ **CONFORM** — Spec 100%, Mutations 7/7, Tests 10/10 (31 assertions)

## Notes
- Fix de entorno test compartido: `TenantFactory` + `HasFactory` en `Tenant`.
