# Apply Progress — MEDIUM: Order FSM guard

**ODD**: `odd/tasks/2026-12-19-med-order-fsm-guard.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres (puerto 5434)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Guard `updateStatus` | ya cubierto | `UpdateOrderStatusRequest` + regla `ValidOrderStatusTransition` ya devuelven 422; tests existentes `test_update_status_rejects_invalid_transition` y `test_delivered_is_final`. No se duplica la validación en el controlador. |
| B. Guard `destroy` | hecho | `Order::isCancellable()` (`pending`/`confirmed`) y guard en `OrderController::destroy` con `ValidationException` (422). |
| C. Tests | hecho | 4 tests nuevos: destroy `shipped` → 422, destroy `delivered` → 422, destroy `confirmed` → 204, flujo feliz completo `pending → confirmed → shipped → delivered`. OrderTest: 15/15. |
| D. Docs | hecho | `src/docs/ORDERS_API.md`: política de borrado, validación de transición y decisión sobre `cancelled`. |
| E. Decisión `cancelled` | documentada | No se implementa: agregar `STATUS_CANCELLED` exige transiciones nuevas y migración; es scope de un SDD nuevo, no de este ODD. |
| F. Regresión | hecho | Suite completa: 75 tests, 74 passed, 1 failed (`RegistrationTest::test_new_users_can_register`, preexistente). |

## RED observado

Antes del guard, con los tests nuevos:
- `test_destroy_rejects_shipped_order`: esperado 422, recibido 204.
- `test_destroy_rejects_delivered_order`: esperado 422, recibido 204.

Después del guard: 15/15 verdes.

## Cambios

- `app/Models/Order.php`: método `isCancellable()`.
- `app/Http/Controllers/OrderController.php`: guard en `destroy` + import `Illuminate\Validation\ValidationException`.
- `tests/Feature/OrderTest.php`: 4 tests nuevos.
- `docs/ORDERS_API.md`: política documentada.

## Decisiones

- Task A no se re-implementa: la regla del FormRequest ya garantiza 422 con tests; duplicarla en el controlador sería validación redundante (simplicidad primero).
- `destroy` se permite solo en `pending`/`confirmed`; `shipped`/`delivered` se rechazan con 422 porque son estados finales y borrar perdería historial.

## Blockers / notas

- `phpunit.xml` fuerza sqlite `:memory:` y este PHP no tiene `pdo_sqlite`. La suite se corrió con overrides de entorno:
  `DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5434 DB_DATABASE=saas_demo_test DB_USERNAME=saas DB_PASSWORD=secret php artisan test`
  contra un Postgres de prueba temporal (`docker run -d --name u4t1-test-pg -e POSTGRES_DB=saas_demo_test -e POSTGRES_USER=saas -e POSTGRES_PASSWORD=secret -p 5434:5432 postgres:18-alpine`), removido al terminar.
