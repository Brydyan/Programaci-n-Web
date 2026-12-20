# Arquitectura del Sistema

## Stack tecnológico

| Componente | Imagen / Versión | Propósito |
|---|---|---|
| **app** | `php:8.4-cli-alpine` (multi-stage) | Laravel 13 — API + renderizado Blade/Livewire |
| **queue-worker** | misma imagen que `app` | `php artisan queue:work redis` — procesa jobs en background |
| **db** | `postgres:16-alpine` | Base de datos relacional |
| **redis** | `redis:7-alpine` | Caché taggable + backend de colas |
| **vite** (solo dev) | `node:22-alpine` | Dev server con HMR — solo en overlay `docker-compose.dev.yml` |

---

## Diagrama de servicios Docker

```
                        HOST MACHINE
                             │
              ┌──────────────┤
              │ :8000 (único │
              │   puerto HTTP)│
              └──────┬───────┘
                     │
      ┌──────────────▼──────────────────────────────────┐
      │              red: backend (bridge)               │
      │                                                  │
      │  ┌─────────────┐       ┌──────────────────────┐ │
      │  │     app     │◄─────►│   queue-worker       │ │
      │  │  (Laravel)  │       │ (artisan queue:work) │ │
      │  └──────┬──────┘       └──────────┬───────────┘ │
      │         │                         │              │
      │         ▼                         ▼              │
      │  ┌─────────────┐       ┌──────────────────────┐ │
      │  │     db      │       │       redis          │ │
      │  │ PostgreSQL  │       │   cache + queues     │ │
      │  │  :5432      │       │      :6379           │ │
      │  │ (expose)    │       │   (expose)           │ │
      │  └──────┬──────┘       └──────────┬───────────┘ │
      │         │                         │              │
      │  volumen pgdata           volumen redisdata      │
      └─────────────────────────────────────────────────┘

NOTA: db y redis usan solo expose — NO publican puertos al host.
      Solo app publica :8000.
```

> Versión interactiva de este diagrama (abrir en el navegador): [diagramas/01-arquitectura-despliegue.html](diagramas/01-arquitectura-despliegue.html).
> El resto de flujos está en [diagramas/](diagramas/): request multitenant (02), tarea + toast (03), FSM de pedidos/reservas (04) y modelo de datos ERD (05).

---

## Modelo Multi-Tenant (Subdomain-Based)

### Cómo funciona

1. El middleware `ResolveTenant` (en cada request) extrae el slug del subdominio:
   - `acme.localhost` → slug `acme` → Tenant Acme Corp
   - `globex.localhost` → slug `globex` → Tenant Globex
   - `localhost` (sin subdominio) → dominio central (welcome, login)

2. El tenant resuelto se guarda en `TenantManager` (singleton por request).

3. El trait `BelongsToTenant` aplica un **global scope** `WHERE tenant_id = ?` en todos los modelos de datos, garantizando aislamiento completo.

4. Si un usuario autenticado de Acme intenta acceder al subdominio de Globex, es redirigido a su propio subdominio.

### Modelos con aislamiento de tenant

| Modelo | Tabla | Tiene `BelongsToTenant` |
|---|---|---|
| `Project` | `projects` | ✅ |
| `Task` | `tasks` | ✅ |
| `Contact` | `contacts` | ✅ |
| `Reservation` | `reservations` | ✅ |
| `Order` | `orders` | ✅ |
| `User` | `users` | ❌ (tiene `tenant_id` pero maneja la relación distinto) |

---

## Pipeline de Middleware (request HTTP)

```
Request
  │
  ├── web middleware group (Bootstrap + Session + CSRF + Auth)
  │     └── ResolveTenant (todos los requests)
  │
  └── Rutas protegidas (auth)
        └── EnsureTenantContext (solo rutas de datos: /projects, /tasks, etc.)
              │
              ├── tenant resuelto → pasa al controlador
              └── sin tenant → JSON 400 / HTML redirect al subdominio del user
```

---

## Esquema de Base de Datos

### Tablas principales

```
tenants
├── id (PK)
├── name           "Acme Corp"
├── slug           "acme"  ← se usa como subdominio
└── timestamps

users
├── id (PK)
├── name
├── email (unique)
├── password
├── tenant_id (FK → tenants)
├── is_owner (bool, default false)  ← puede eliminar recursos del tenant
└── timestamps

projects
├── id (PK)
├── name
├── description (nullable)
├── tenant_id (FK → tenants)
├── deleted_at (nullable)  ← soft delete
└── timestamps

tasks
├── id (PK)
├── title
├── project_id (FK → projects)
├── user_id (FK → users)        ← quien la creó
├── assigned_to (FK → users, nullable, ON DELETE SET NULL)  ← asignada a
├── due_date (date, nullable)
├── priority (enum: low|medium|high, default medium)
├── is_done (bool, default false)
├── tenant_id (FK → tenants)
├── deleted_at (nullable)  ← soft delete
└── timestamps

contacts
├── id (PK)
├── name
├── email (nullable)
├── phone (nullable)
├── company (nullable)
├── notes (nullable, max 2000)
├── tenant_id (FK → tenants)
├── deleted_at (nullable)  ← soft delete
└── timestamps

reservations
├── id (PK)
├── tenant_id (FK → tenants)
├── user_id (FK → users)
├── reserved_for (string)
├── slot_start (datetime)
├── slot_end (datetime)
├── status (enum: pending|confirmed|cancelled)
├── notes (nullable)
└── timestamps
UNIQUE(tenant_id, slot_start, slot_end) ← previene doble reservación

orders
├── id (PK)
├── tenant_id (FK → tenants)
├── user_id (FK → users)
├── item_name
├── quantity (int)
├── total (decimal 10,2)
├── status (enum: draft|confirmed|shipped|delivered)
└── timestamps
```

---

## Caché y Colas (Redis)

### Caché

- Driver: `redis` (taggable) — requerido para invalidar listas por tenant.
- Tags usados: `["orders.{tenant_id}"]`, `["reservations.{tenant_id}"]`.
- Si se usa `CACHE_STORE=database`, la app lanza `RuntimeException` al intentar invalidar.

### Colas

- Driver: `redis`
- Worker: `php artisan queue:work redis --sleep=3 --tries=3`
- Jobs que usa: generación de reportes en background (ej. `GenerateReport`).

```bash
# Ver estado del worker
docker compose logs -f queue-worker

# Jobs fallidos
docker compose exec app php artisan queue:failed

# Reintentar todos los jobs fallidos
docker compose exec app php artisan queue:retry all
```

---

## Dockerfile — Multi-Stage Build

El Dockerfile en `docker/app/Dockerfile` tiene 3 etapas:

| Etapa | Base | Qué hace |
|---|---|---|
| `builder` | `php:8.4-cli-alpine` | Instala extensiones + `composer install --no-dev --optimize-autoloader` |
| `assets` | `node:22-alpine` | `npm ci && npm run build` (genera `public/build/`) |
| `runtime` | `php:8.4-cli-alpine` | Copia `/app` del builder + `public/build` de assets; crea `appuser` (uid 1001) |

**Resultado**: imagen final de ~261 MB sin `git`, `composer`, `node`, ni `npm`.

---

## Seguridad de la Aplicación

| Mecanismo | Implementación |
|---|---|
| Aislamiento tenant | `BelongsToTenant` global scope + `EnsureTenantContext` middleware |
| Control de propietario | `User::isOwner()` + `abort_if(!isOwner, 403)` / `throw_if(!isOwner, ...)` |
| Soft Deletes | `SoftDeletes` trait en Project, Task, Contact |
| FSM de órdenes | `Order::validTransitions()` — solo transiciones válidas permitidas |
| CSV injection | `Csv::safe()` — prefija con `'` si empieza con `=`, `+`, `-`, `@` |
| Logout otras sesiones | `Auth::logoutOtherDevices($password)` en `ProfileController` |
| Único puerta HTTP | Solo `app:8000` publicado; db y redis solo en red interna |
| Non-root container | `USER appuser` (uid 1001) en Dockerfile |
