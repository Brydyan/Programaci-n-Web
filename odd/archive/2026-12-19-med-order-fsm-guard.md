# ODD — MEDIUM: Order FSM guard (updateStatus y destroy)

**Severidad**: MEDIUM
**Padre SDD**: `2026-12-04-pedidos-workflow` (SDD1)
**Ámbito**: `unidad3-saas-demo/src/app/Http/Controllers/OrderController.php`, `src/app/Models/Order.php`, tests
**Origen**: codegraph review 2026-12-19 — ODD-004 fijó Reservation::destroy pero no Order.

## Problema

- `OrderController::updateStatus` (línea 70): llama `$order->update($request->validated())` directamente. Sin `canTransitionTo` check. Un `delivered` puede volver a `pending` si el request lo pide. `ReservationController::updateStatus` sí valida antes de confirmar.
- `OrderController::destroy` (línea 75): llama `$order->delete()` sin verificar estado. Un `delivered` o `shipped` se borra directo. `ReservationController::destroy` usa `canTransitionTo` antes de cancelar.
- `Order` no tiene estado `cancelled` — la máquina de estados es lineal (`pending → confirmed → shipped → delivered`). `destroy` es el único mecanismo de "cancelar". Esto es una decisión de diseño que debe hacerse explícita.

## Scope (A-F)

- **A. Guard en `updateStatus`**: verificar `canTransitionTo($newStatus)` antes de `update()`; retornar 422 con mensaje de transición inválida si falla. Consistente con `ReservationController::updateStatus`.
- **B. Guard en `destroy`**: definir política explícita — ¿solo se puede destruir un Order en `pending`? ¿o en `pending`/`confirmed`? Implementar guard según decisión; 422 si ya está en `shipped`/`delivered`.
- **C. Tests**: `updateStatus` con transición inválida → 422; `destroy` de `delivered` → 422; regresión de flujo feliz completo.
- **D. Docs**: actualizar `ORDERS_API.md` con la política de transición y el comportamiento de `destroy`.
- **E. (Opcional) Estado `cancelled`**: si la decisión de diseño cambia a "orders también se cancelan", agregar `STATUS_CANCELLED` a `Order` y `canTransitionTo`; requiere migración — sería SDD, no este ODD.
- **F. Regresión**: suite completa verde (excepto `RegistrationTest` preexistente).

## Checklist

- [ ] A. `updateStatus` rechaza transición inválida con 422
- [ ] B. `destroy` rechaza estados no cancelables con 422
- [ ] C. Tests de guard + regresión de flujo feliz
- [ ] D. `ORDERS_API.md` actualizado
- [ ] E. Decisión sobre `cancelled` documentada (aunque no se implemente)
- [ ] F. Suite completa verde

## Criterio de aceptación

- `PATCH /orders/{id}/estado` con transición inválida (`delivered` → `pending`) → 422.
- `DELETE /orders/{id}` sobre `delivered` o `shipped` → 422.
- Flujo feliz completo (`pending → confirmed → shipped → delivered`) sigue verde.
- Decisión sobre `destroy` documentada en `ORDERS_API.md`.

## Reference

- `src/app/Http/Controllers/OrderController.php:68-80`
- `src/app/Models/Order.php:60-69` (canTransitionTo existente)
- `src/app/Http/Controllers/ReservationController.php:98-129` (patrón a replicar)
- `src/tests/Feature/OrderTest.php`
