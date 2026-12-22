# Apply Progress — LOW: Hardening (`per_page` y `destroy` vs FSM)

**ODD**: `odd/tasks/2026-12-09-low-hardening.md`
**Fecha**: 2026-12-09
**Rama**: `feature/reservation-system`
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres `127.0.0.1:5434/saas_demo_test`
**Skill**: `02-builder-odd` (A–F, sin extras)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Cap `per_page` | ✅ | `OrderController` y `ReservationController` usan `private const MAX_PER_PAGE = 100` y `min(MAX_PER_PAGE, max(1, ...))`. El cache key recibe el valor ya clampeado. |
| B. `destroy` vs FSM | ✅ | `ReservationController::destroy` solo llama `cancel()` si `canTransitionTo(cancelled)`. `completed` devuelve 422 y no muta; `cancelled` sigue siendo 204 idempotente. |
| C. Tests | ✅ | `OrderTest` +1, `ReservationTest` +3: 101 registros y `per_page=100000` devuelve 100; `destroy` de `completed` 422 sin mutación; `destroy` de `cancelled` 204 idempotente. |
| D. Decisión API | ✅ | No se migra a `/api/tenant/{id}`: los specs vigentes usan `Base: /orders` y `/reservations`; no se encontró rubric que exija `/api`. Contrato actual documentado en ambos docs. |
| E. Docs/OpenAPI | ✅ | `ORDERS_API.md`, `RESERVATIONS_API.md`, `openapi-reservations.yaml` y `reservation-system/specs/api.md` actualizados. OpenAPI parsea: `openapi 3.0.0`, 3 paths. |
| F. Regresión | ✅ | Targeted 29/29; suite completa 70/71. Único fallo: `RegistrationTest` preexistente. |

## RED observado (antes de A/B)

Targeted: 26/29 passed, 3 fallos:

- `OrderTest::test_index_caps_per_page`: `100000` vs `100`.
- `ReservationTest::test_index_caps_per_page`: `100000` vs `100`.
- `ReservationTest::test_destroy_rejects_completed_reservation`: esperado 422, recibido 204.

`test_destroy_is_idempotent_for_cancelled_reservation` ya pasaba y se conservó.

## Cambios

- `src/app/Http/Controllers/OrderController.php`
  - `MAX_PER_PAGE = 100`; `per_page` clampeado antes de `PerformanceCache::orderIndexKey()`.
- `src/app/Http/Controllers/ReservationController.php`
  - `MAX_PER_PAGE = 100`; `per_page` clampeado antes de `PerformanceCache::reservationIndexKey()`.
  - `destroy`: early return 204 para `cancelled`; guard `canTransitionTo(cancelled)`; 422 con error de validación `status` para estados finales.
- `src/tests/Feature/OrderTest.php`: `test_index_caps_per_page` (101 pedidos, `per_page=100000` → 100).
- `src/tests/Feature/ReservationTest.php`: `test_index_caps_per_page`, `test_destroy_rejects_completed_reservation`, `test_destroy_is_idempotent_for_cancelled_reservation`.
- `src/docs/ORDERS_API.md`: `per_page` max 100; nota de contrato web `/orders`.
- `src/docs/RESERVATIONS_API.md`: query params, `per_page` max 100, DELETE 422/204, nota de contrato web `/reservations`.
- `openapi-reservations.yaml`: `page`, `per_page` con `minimum/maximum`, DELETE 204/404/422.
- `openspec/changes/back/2026-12-04-reservation-system/specs/api.md`: query params y validación DELETE alineados.

## Tests

Targeted:

```
php artisan test tests/Feature/OrderTest.php tests/Feature/ReservationTest.php
{"result":"passed","tests":29,"passed":29,"assertions":92,"duration_ms":875}
```

Suite completa:

```
{"result":"failed","tests":71,"passed":70,"assertions":204,"duration_ms":2850}
```

Único fallo: `Tests\Feature\Auth\RegistrationTest::test_new_users_can_register` (`The user is not authenticated`). Preexistente, fuera de ODD-004; no se tocó.

## Decisiones

1. **Sin migración a `/api`**: `specs/api.md` de pedidos declara `Base URL: /orders`; reservas usa `/reservations`. El `proposal.md` menciona `/api/tenant/{id}/orders`, pero no hay rubric que lo exija. Se documentó el contrato actual en los docs.
2. **DELETE idempotente en `cancelled`**: ya está en el estado destino; devolver 204 evita romper clientes que reintentan. `completed` sí es una transición inválida y devuelve 422.
3. **Código HTTP**: 422 con `errors.status`, consistente con el resto de transiciones inválidas del proyecto.

## Blockers / notas

1. **RegistrationTest preexistente**: falla por contrato test/controller desalineado; ajeno a ODD-004.
2. **No commit**: no solicitado explícitamente; el usuario controla la entrega.
3. **Skills frontend**: `design-taste-frontend`, `ux-designer`, `modern-web-guidance` son UI/UX/frontend. ODD-004 es backend/API sin entregable visual; se omitieron por el contrato "no extras" de `02-builder-odd`.
