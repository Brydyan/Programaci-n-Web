# ODD Index — Correcciones post-verificación (2026-12-09)

Requirement verificado: backend Laravel de flujos de pedidos/reservas + latencia.
Resultado: núcleo correcto; performance/async no operativo; fuga de aislamiento.

| ODD | Severidad | Problema | Archivo |
|-----|-----------|----------|---------|
| 001 | BLOCKER | Caché/colas no conectadas a Redis; sin worker | `2026-12-09-blk-redis-cache-queue.md` |
| 002 | HIGH | Fuga cross-tenant en dominio central (tenant null) | `2026-12-09-high-tenant-isolation-guard.md` |
| 003 | MEDIUM | Doble reserva por concurrencia (read-then-insert) | `2026-12-09-med-reservation-concurrency.md` |
| 004 | LOW | `per_page` sin tope; `destroy` rompe FSM | `2026-12-09-low-hardening.md` |

**Estado 2026-12-09**:
- ODD-001 aplicado (A/B/C/D/F ✅; A parcial por policy `.env.example`; E pendiente: worker/redis operativo no verificado). Evidencia: `2026-12-09-blk-redis-cache-queue-apply-progress.md`.
- ODD-002 aplicado (A/B/C/E/F ✅; D ✅ ahora ejecutado con Postgres: 5/5). Evidencia: `2026-12-09-high-tenant-isolation-guard-apply-progress.md`.
- ODD-003 aplicado (A/B/C/D/E/F ✅; suite 66/67, único fallo `RegistrationTest` preexistente). Evidencia: `2026-12-09-med-reservation-concurrency-apply-progress.md`.
- ODD-004 aplicado (A/B/C/D/E/F ✅; suite 70/71, único fallo `RegistrationTest` preexistente). Evidencia: `2026-12-09-low-hardening-apply-progress.md`.

## Orden de ejecución sugerido

1. ODD-002 (HIGH, seguridad) — cerrar fuga primero.
2. ODD-001 (BLOCKER, latencia/async) — requiere infra docker.
3. ODD-003 (MEDIUM) — concurrencia.
4. ODD-004 (LOW) — hardening.

> ODD-002 puede escalar a SDD si el fix exige rediseñar el modelo de tenancy.
> ODD-001 es completación de SDD3 (`2026-12-04-performance-async`).
