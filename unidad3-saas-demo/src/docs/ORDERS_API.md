# Orders API (SDD 2026-12-04-pedidos-workflow)

Base: `/orders` (auth required, tenant-scoped via `BelongsToTenant`).

Contract note: routes stay under `/orders` as web JSON endpoints; tenant isolation is enforced by `EnsureTenantContext` + `BelongsToTenant`, not an `/api/tenant/{id}` prefix.

## Endpoints

| Method | Path | Description | Success |
|---|---|---:|---|
| GET | `/orders` | List orders (paginated) | 200 |
| GET | `/orders/{id}` | Show order | 200 / 404 |
| POST | `/orders` | Create order | 201 / 422 |
| PUT | `/orders/{id}/status` | Transition status | 200 / 422 / 404 |
| DELETE | `/orders/{id}` | Delete order (only `pending`/`confirmed`) | 204 / 422 / 404 |

## Query params (GET /orders)
- `page` (default 1)
- `per_page` (default 50, max 100; higher values are clamped to 100)
- `status` (`pending|confirmed|shipped|delivered`)

## Create body
```json
{
  "customer_name": "Carlos López",
  "quantity": 10,
  "total": 500.00,
  "status": "pending"
}
```
Validation: `customer_name` required, `quantity` numeric gt:0, `total` numeric gt:0, `status` optional in `pending|confirmed`.

## Status workflow
`pending -> confirmed -> shipped -> delivered` (final). Invalid transition returns 422.

The transition is validated by `UpdateOrderStatusRequest` using the
`ValidOrderStatusTransition` rule (backed by `Order::canTransitionTo`).

## Delete policy
`DELETE /orders/{id}` only removes orders that can still be cancelled:
`pending` or `confirmed` (`Order::isCancellable`). Orders in `shipped` or
`delivered` return 422 because those are final states and deleting them would
erase history.

## Decision on a `cancelled` status
Not implemented. The order FSM is linear and `destroy` is the only "cancel"
mechanism. If the business needs an auditable cancellation (keeping the row), it
requires adding `STATUS_CANCELLED`, its transitions and a migration, which is
new SDD scope, not an ODD increment.

## Errors
- 422 validation/invalid transition/non-deletable state
- 404 not found/cross-tenant hidden by global scope
