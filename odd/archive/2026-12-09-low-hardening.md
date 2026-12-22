# ODD — LOW: Hardening (per_page y destroy vs máquina de estados)

**Severidad**: LOW
**Padre SDD**: `2026-12-04-pedidos-workflow` (SDD1) + `2026-12-04-reservation-system` (SDD2)
**Ámbito**: `unidad3-saas-demo/src` (controllers, modelo, tests)
**Origen**: Verificación 2026-12-09.

## Problema

- `per_page` sin tope en `OrderController.php:21` y `ReservationController.php:21`: `per_page=100000` carga y cachea todo → riesgo de latencia/memoria.
- `destroy()` de reserva llama `cancel()` directo (`ReservationController.php:98-105`) sin validar transición: una reserva `completed` (final) pasa a `cancelled`. `Reservation::cancel()` (`Reservation.php:77-80`) no valida.
- Menor/opcional: los endpoints son `web` con JSON, no `/api/tenant/{id}/...` como proponía `proposal.md`. Confirmar si el rubric exige `/api`; si no, documentar el contrato actual.

## Scope (A-F)

- **A. Cap `per_page`**: constante `MAX_PER_PAGE` (ej. 100) en ambos `index`; validar/clampear el input.
- **B. `destroy` respeta FSM**: solo cancelar si `canTransitionTo(cancelled)`; si no, `409`/`422`. Alternativa: `DELETE` solo permitido en `draft`/`confirmed`.
- **C. Tests**: `per_page` alto se clampea; `destroy` de `completed` no la cancela.
- **D. (Opcional) API**: alinear rutas a `/api/...` solo si el rubric lo exige; si no, documentar el contrato actual.
- **E. Docs/OpenAPI** actualizado (si aplica).
- **F. Regresión** de suite existente.

## Checklist

- [x] A cap per_page
- [x] B destroy vs FSM
- [x] C tests
- [x] D decisión API (opcional)
- [x] E docs
- [x] F regresión

## Criterio de aceptación

- `per_page` acotado y testeado.
- `destroy` sobre estado final no muta `status`.
- Suite existente verde.

## Reference

- `app/Http/Controllers/OrderController.php:21`
- `app/Http/Controllers/ReservationController.php:21,98-105`
- `app/Models/Reservation.php:77-80`

## Apply Progress

| Task | Estado | Evidencia |
|------|--------|-----------|
| A | ✅ | `MAX_PER_PAGE = 100` + clamp en `OrderController` y `ReservationController`. |
| B | ✅ | `destroy` usa `canTransitionTo(cancelled)`; `completed` → 422 sin mutar; `cancelled` → 204 idempotente. |
| C | ✅ | `OrderTest` +1, `ReservationTest` +3; targeted 29/29, 92 assertions. |
| D | ✅ | No se migra a `/api`: specs usan `/orders` y `/reservations`; contrato actual documentado. |
| E | ✅ | `ORDERS_API.md`, `RESERVATIONS_API.md`, `openapi-reservations.yaml`, `reservation-system/specs/api.md`. |
| F | ✅ | Suite 71 tests, 70 passed, 204 assertions; único fallo `RegistrationTest` preexistente. |

Apply progress: `odd/tasks/2026-12-09-low-hardening-apply-progress.md`.
