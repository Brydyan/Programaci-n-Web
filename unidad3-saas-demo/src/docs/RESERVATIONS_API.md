# Reservations API (SDD 2026-12-04-reservation-system)

Base: `/reservations` (auth required, tenant-scoped via `BelongsToTenant`).

Contract note: routes stay under `/reservations` as web JSON endpoints; tenant isolation is enforced by `EnsureTenantContext` + `BelongsToTenant`, not an `/api/tenant/{id}` prefix.

## Endpoints

| Method | Path | Description | Success |
|---|---|---:|---|
| GET | `/reservations` | List active reservations | 200 |
| GET | `/reservations/{id}` | Show reservation | 200 / 404 |
| POST | `/reservations` | Create draft reservation | 201 / 422 |
| PUT | `/reservations/{id}/status` | Transition status | 200 / 422 / 404 |
| DELETE | `/reservations/{id}` | Soft-cancel (draft/confirmed) | 204 / 422 / 404 |

## Query params (GET /reservations)
- `page` (default 1)
- `per_page` (default 50, max 100; higher values are clamped to 100)
- `status` (`draft|confirmed|completed|cancelled`)
- `date_from`, `date_to` (`Y-m-d`)

## Create body
```json
{
  "customer_name": "María",
  "email": "maria@example.com",
  "phone": "+51 999 111 222",
  "date": "2026-12-15",
  "time": "14:30",
  "duration": 60,
  "quantity": 2,
  "notes": "Optional"
}
```

## Rules
- `date`: `Y-m-d`, today..+365 days.
- `time`: `H:i`; `duration`: 30..480; `quantity`: 1..100.
- Conflict: overlapping active reservations (draft/confirmed) on same tenant/date rejected with 422.

## Workflow
`draft -> confirmed -> completed`, `draft|confirmed -> cancelled`; `completed/cancelled` final.

## Delete behavior
- `draft`/`confirmed` -> `cancelled` (204).
- `completed` -> 422, status unchanged.
- Already `cancelled` -> 204, idempotent.
