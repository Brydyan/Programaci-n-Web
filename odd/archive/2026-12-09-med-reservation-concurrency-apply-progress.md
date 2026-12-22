# Apply Progress — MEDIUM: Evitar doble reserva por concurrencia

**ODD**: `odd/tasks/2026-12-09-med-reservation-concurrency.md`
**Fecha**: 2026-12-09
**Rama**: `feature/reservation-system`
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres `127.0.0.1:5434/saas_demo_test`

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Transacción + lock | ✅ | `ReservationController::store` envuelve lock + chequeo + insert en `DB::transaction`. El lock es `Tenant::whereKey($tenantId)->lockForUpdate()`, ancla portable porque una fila de reserva inexistente no se puede bloquear. |
| B. Protección DB | ✅ | Nueva migración `2026_12_09_000000_add_unique_reservation_slot_index.php`: `idx_reservations_no_conflict` único parcial `(tenant_id, date, time) WHERE status IN ('draft','confirmed')` en Postgres/SQLite. MySQL se omite: no soporta índices parciales; el lock de app cubre ahí. |
| C. Re-chequeo en confirmación | ✅ | `updateStatus` usa la misma transacción + lock y re-ejecuta `CheckReservationAvailability` (excluyendo la reserva actual) antes de pasar a `confirmed`. |
| D. Test de concurrencia | ✅ | `ReservationConcurrencyTest`: dos conexiones Postgres; la segunda recibe `lock_timeout` `55P03` mientras la primera mantiene el lock; al liberar, ve el slot y la regla rechaza el solapamiento. Además 3 tests en `ReservationTest`. |
| E. Spec alineada | ✅ | `performance-async/specs/indexing.md`: índices reales + explicación lock/unique parcial. `reservation-system/specs/availability.md`: nota de implementación ODD-003. |
| F. Regresión/perf | ✅ | Probe temporal (eliminado): `STORE_QUERIES=4`, `STORE_MS=36.07`. El chequeo de disponibilidad se movió dentro de la transacción (no se duplica); se agrega 1 query de lock. |

## Cambios

- `src/app/Http/Controllers/ReservationController.php`
  - `store`: lock de tenant + `assertAvailable` + `Reservation::create` en una transacción.
  - `updateStatus`: lock de tenant + re-chequeo de disponibilidad en confirmación.
  - Helpers privados `lockTenant()` y `assertAvailable()`.
- `src/app/Http/Requests/Reservation/StoreReservationRequest.php`: se quitó el chequeo de disponibilidad del FormRequest; ahora corre dentro de la transacción.
- `src/app/Http/Requests/Reservation/UpdateReservationStatusRequest.php`: se quitó el chequeo de disponibilidad; queda la validación de transición de estado.
- `src/app/Rules/CheckReservationAvailability.php`: docblock actualizado; `whereDate()` → `where('date', ...)` para usar el índice.
- `src/database/migrations/2026_12_09_000000_add_unique_reservation_slot_index.php`: índice único parcial.
- `src/tests/Feature/ReservationTest.php`: +3 tests (overlap tras primer persist, confirm con overlap, unique DB).
- `src/tests/Feature/ReservationConcurrencyTest.php`: test determinista de lock con segunda conexión y cleanup en `tearDown`.
- `openspec/changes/back/2026-12-04-performance-async/specs/indexing.md`
- `openspec/changes/back/2026-12-04-reservation-system/specs/availability.md`

## Tests

Targeted:

```
php artisan test tests/Feature/ReservationTest.php tests/Feature/ReservationConcurrencyTest.php
{"result":"passed","tests":16,"passed":16,"assertions":52,"duration_ms":947}
```

Suite completa:

```
{"result":"failed","tests":67,"passed":66,"assertions":189,"duration_ms":2663}
```

Único fallo: `Tests\Feature\Auth\RegistrationTest::test_new_users_can_register` (`The user is not authenticated`). Es preexistente y ajeno a ODD-003: `RegisteredUserController::store` exige `organization` y redirige a `/login`; el test no envía `organization` y espera sesión autenticada. No se tocó en este ODD.

## Evidencia DB

```
idx_reservations_no_conflict | CREATE UNIQUE INDEX ... (tenant_id, date, "time") WHERE status IN ('draft','confirmed')
idx_reservations_conflict_lookup | CREATE INDEX ... (tenant_id, date, "time", status)
```

## Blockers / notas

1. **RegistrationTest preexistente**: falla por contrato test/controller desalineado; fuera de scope.
2. **Docker**: el stack estaba abajo; se levantó `db` + `redis` para verificar. Contenedores `unidad3-db` y `unidad3-redis` quedaron Up.
3. **No commit**: no solicitado explícitamente.
4. **Skills frontend**: `design-taste-frontend`, `ux-designer`, `modern-web-guidance` son UI/UX/frontend. ODD-003 es concurrencia/DB/tests sin entregable visual; se omitieron por el contrato "no extras" de `02-builder-odd`.
