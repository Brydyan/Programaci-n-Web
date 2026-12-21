# ODD — MEDIUM: Evitar doble reserva por concurrencia

**Severidad**: MEDIUM
**Padre SDD**: `openspec/changes/back/2026-12-04-reservation-system/` + `2026-12-04-performance-async/specs/indexing.md`
**Ámbito**: `unidad3-saas-demo/src` (rule de disponibilidad, controller, migración, tests)
**Origen**: Verificación 2026-12-09.

## Problema

`CheckReservationAvailability` valida leyendo y luego el controller inserta (`ReservationController.php:68-78`), sin transacción/lock ni índice único. Dos requests simultáneos al mismo slot pasan ambos → doble reserva. Además `specs/indexing.md` prometía índice único parcial, pero la migración creó un índice NO único con `status` (`2026_12_04_000000_create_reservations_table.php:28`). Spec ≠ implementación.

## Scope (A-F)

- **A. Atomicidad**: envolver check+insert en `DB::transaction` con `lockForUpdate()` tenant-scoped (Postgres) para serializar chequeos del mismo tenant/día.
- **B. Defensa en DB**: agregar índice único parcial para colisión exacta de slot (`draft`/`confirmed`) y documentar que el solapamiento parcial lo cubre el lock; o justificar por escrito si no se agrega.
- **C. Re-chequeo en confirmación**: aplicar el mismo lock/transacción al pasar a `confirmed` (`updateStatus`).
- **D. Test de concurrencia**: dos inserts overlapping → exactamente uno persiste (dos conexiones/transacciones o test determinista del lock).
- **E. Alinear spec**: corregir `indexing.md` para reflejar lo realmente implementado.
- **F. Regresión/perf**: verificar que el camino normal de `store` no degrada (queries y ms).

## Checklist

- [x] A transacción + lock
- [x] B protección DB
- [x] C re-chequeo en confirmación
- [x] D test de concurrencia
- [x] E spec alineada
- [x] F sin regresión de perf

## Criterio de aceptación

- Reservas solapadas concurrentes: 1 éxito, 1 rechazo `422`/`409`.
- Migración y spec coherentes.
- Tests de reservas existentes verdes.

## Reference

- `app/Rules/CheckReservationAvailability.php`
- `app/Http/Controllers/ReservationController.php:68-97`
- `database/migrations/2026_12_04_000000_create_reservations_table.php:28`

## Apply Progress

| Task | Estado | Evidencia |
|------|--------|-----------|
| A | ✅ | `ReservationController`: `DB::transaction` + `Tenant::lockForUpdate()` en `store`; chequeo movido dentro de la transacción. |
| B | ✅ | `2026_12_09_000000_add_unique_reservation_slot_index.php`: `idx_reservations_no_conflict` único parcial `(tenant_id,date,time) WHERE status IN ('draft','confirmed')`. |
| C | ✅ | `updateStatus`: mismo lock + re-chequeo de disponibilidad antes de confirmar. |
| D | ✅ | `ReservationConcurrencyTest` (lock con segunda conexión, timeout 55P03) + 3 tests en `ReservationTest` (overlap, confirm, unique DB). |
| E | ✅ | `performance-async/specs/indexing.md` y `reservation-system/specs/availability.md` alineados. |
| F | ✅ | Probe temporal: `STORE_QUERIES=4`, `STORE_MS=36.07`; suite 66/67 (único fallo `RegistrationTest`, preexistente). |
