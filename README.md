# MultiCatálogo · Backend Go/Fiber + PostgreSQL + Redis

API RESTful transaccional (multi-nivel) con frontend SPA, PostgreSQL como
persistencia y Redis como caché. Este README documenta el despliegue
**endurecido con Docker Compose** (Unidad 4).

## Arquitectura endurecida

```
                              ┌─────────────────────────────────────────────┐
                              │                   HOST                       │
                              │                                              │
  navegador / cliente ──────► │  :3000  ┌──────────────┐                       │
                              │  ─────► │   backend    │  API Go/Fiber         │
                              │         │  (usuario    │  uid 100 · no root   │
                              │         │   app)       │                       │
                              │         └──────┬───────┘                       │
                              │        app_net │        data_net (internal)    │
                              │      ┌─────────┴──────────┐                    │
                              │      ▼                    ▼                    │
                              │  ┌──────────┐    ┌──────────────┐  ┌────────┐  │
                              │  │ frontend │    │  postgres    │  │ redis  │  │
                              │  │ :5173    │    │  :5432       │  │ :6379  │  │
                              │  └──────────┘    └──────────────┘  └────────┘  │
                              │   (perfil staging)   ▲ sin puertos al host ▲   │
                              └──────────────────────────────────────────────┘
```

- **Único puerto publicado al host:** `3000` (API). El frontend (`5173`) y
  nginx TLS (`443`) sólo se publican con el perfil `staging`.
- **PostgreSQL y Redis no tienen `ports:`**: viven en `data_net`, una red
  `bridge` marcada como `internal: true`, sin salida hacia fuera del host.
- La API se resuelve por DNS de servicio: `postgres:5432`, `redis:6379`.

## Servicios

| Servicio | Imagen | Puerto interno | Puerto en host | Volumen |
|---|---|---|---|---|
| `backend` | build `backend/Dockerfile` | 3000 | `3000` | — |
| `postgres` | `postgres:16-alpine` | 5432 | — | `multicatalogo_pgdata` |
| `redis` | `redis:7-alpine` | 6379 | — | `multicatalogo_redisdata` |
| `frontend` | build `frontend/Dockerfile` | 5173 | `5173` (perfil `staging`) | — |
| `nginx` | `nginx:alpine` | 443 | `443` (perfil `staging`) | `./certs:ro` |

## Despliegue limpio en una máquina nueva

Requisitos: Docker Engine + plugin Compose (no hace falta Go, Node ni PostgreSQL
instalados en el host).

```bash
# 1. Clonar
git clone https://github.com/Brydyan/Programaci-n-Web.git
cd Programaci-n-Web

# 2. Configurar variables (sin secretos en el repo)
cp .env.example .env
#    editar .env: POSTGRES_PASSWORD y JWT_SECRET (openssl rand -base64 64)

# 3. Construir y levantar
docker compose up -d --build

# 4. Verificar
docker compose ps                 # postgres, redis y backend en (healthy)
curl -s http://localhost:3000/api/health
```

Las migraciones SQL se aplican en el primer arranque del volumen de PostgreSQL
(`/docker-entrypoint-initdb.d`). Para reaplicarlas sobre un volumen existente:
`make db-migrate` o `make db-reset` (destructivo).

### Perfil staging (frontend + nginx TLS)

```bash
make certs                              # genera certs/cert.pem y certs/key.pem (no se versionan)
docker compose --profile staging up -d --build
```

### Acceso a la base de datos en desarrollo

La entrega endurecida no publica PostgreSQL ni Redis. Para usar `psql` o tests
del host se aplica un overlay explícito de desarrollo (sólo loopback):

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d postgres redis
```

## Endurecimiento aplicado

| Control | Antes | Después |
|---|---|---|
| Puertos PostgreSQL/Redis | `5433:5432`, `6379:6379` al host | `expose` únicamente, red interna |
| Usuario de la API | `root` (uid 0) | `app` (uid 100) |
| Credenciales | `admin/secret` en compose/Makefile | `.env` (ignorado por git) + `.env.example` |
| Red | red por defecto | `app_net` + `data_net` (internal) |
| Persistencia Redis | sin volumen | `multicatalogo_redisdata` (AOF) |
| Healthchecks | postgres y backend | postgres, redis y backend |
| Arranque | redis `service_started` | ambos `service_healthy` |
| Restart | parcial (`on-failure`) | `unless-stopped` en todos |
| `.dockerignore` | ausente | raíz y `backend/` |
| Claves TLS | `certs/key.pem` versionada | ignorada por git (`make certs`) |
| Imagen backend | 60.5 MB, root | 47.4 MB (−21.7 %), non-root |

## Comandos útiles

```bash
docker compose ps                 # estado y salud
docker compose logs -f backend    # logs
docker compose stats              # consumo
docker compose exec backend sh   # shell en la API (usuario app)
docker compose down               # detener (los volúmenes persisten)
make help                         # atajos de base de datos y calidad
```

## Estructura

```
backend/            API Go/Fiber (handlers, dominio, repositorio, tests)
frontend/           SPA (Vite/React)
database/           migraciones SQL y seeds
deploy/             compose de producción (Caddy + Cloudflared)
docs/               documentación e informes
docker-compose.yml  orquestación endurecida
docker-compose.dev.yml  overlay de desarrollo (loopback)
backend/Dockerfile  build multi-etapa sin root
Dockerfile          imagen "todo en uno" (API + SPA) usada por heroku.yml
```
