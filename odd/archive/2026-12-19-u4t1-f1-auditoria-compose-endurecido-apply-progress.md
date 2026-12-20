# Apply Progress — U4 T1 Fase 1: Auditoría y compose endurecido

**ODD**: `odd/tasks/2026-12-19-u4t1-f1-auditoria-compose-endurecido.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `docker compose config` + verificación operativa con Docker (proyecto aislado `u4t1-verify`)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Diagnóstico Antes vs Después | hecho | Tabla en README + hallazgos abajo con evidencia `archivo:línea` del estado previo. |
| B. compose declarativo | hecho | `docker-compose.yml` con `services`, `networks`, `volumes` y `env_file`. |
| C. Secretos externalizados | parcial (bloqueado por policy) | `env_file` en todos los servicios y cero credenciales inline en el compose. No se pudo crear `.env.example`/`.env`: la policy del runtime deniega read/edit sobre `.env.*`. Plantilla exacta abajo. |
| D. Volúmenes + sin bind mounts | hecho | `pgdata` y `redisdata` nombrados; bind mounts movidos a `docker-compose.dev.yml`. El Dockerfile copia el código y `vendor/` a la imagen para que el perfil base funcione sin mounts. |
| E. Red bridge aislada | hecho | Red `backend` (bridge); DNS interno verificado (`redis` resuelve `db` → 172.23.0.3). |
| F. Docs | hecho | README: diagrama de servicios, tabla de puertos, overlay dev y tabla Antes vs Después. |

## Hallazgos (Antes)

| Hallazgo | Evidencia (antes) | Corrección |
|---|---|---|
| Bind mount de código | `docker-compose.yml`: `./src:/var/www/html` en `app`, `queue-worker`, `vite` | código dentro de la imagen; bind solo en overlay dev |
| Credenciales inline | `POSTGRES_PASSWORD: secret`, `DB_PASSWORD: secret` | `env_file: .env` (gitignored) |
| Sin red declarada | red default de Compose | red `backend` bridge |
| Redis sin persistencia | sin volumen en `redis` | volumen `redisdata` |
| Vite siempre levantado | servicio `vite` en el stack base | movido al overlay dev |
| Puertos de datos expuestos | `5434:5432`, `6379:6379` | pendiente en U4T1-03 (fuera de alcance de F1) |

## RED observado

N/A: cambio de configuración/infraestructura. TDD se sustituye por verificación estructural y operativa:
`docker compose config` (ambos perfiles), build de imagen, persistencia tras `down`/`up` y resolución DNS.

## Evidencia de verificación

```
docker compose config                                  -> BASE CONFIG OK (db, redis, app, queue-worker)
docker compose -f docker-compose.yml -f docker-compose.dev.yml config -> DEV OVERLAY CONFIG OK (+ vite)

docker compose build app                               -> Image unidad3-app:local Built

# Proyecto aislado u4t1-verify con overlay temporal de variables no secretas:
psql: create table u4t1_persist; insert 42
redis: nslookup db                                     -> Address: 172.23.0.3
docker compose down && docker compose up -d db
psql: select count(*) from u4t1_persist                 -> 1   (volumen pgdata sobrevive)

# Stack completo: migrate --force OK (todas las migraciones DONE)
curl http://localhost:8000/up                           -> 200
docker compose ps                                      -> app Up, db healthy, redis Up, queue-worker Up
insert tenant + order; down; up -d db
psql: select count(*) from orders where customer_name='Persist Check' -> 1
```

Nota: el primer arranque del worker falló con `Class "Redis" not found` porque mi overlay de verificación no definía `REDIS_CLIENT=predis` (el `.env.example` sí lo define). No es un defecto del repo.

Limpieza: proyecto `u4t1-verify` eliminado con `down -v` (contenedores, red y volúmenes temporales); overlay `/tmp/opencode/u4t1-verify.yml` eliminado. La imagen `unidad3-app:local` quedó reconstruida.

## Cambios

- `docker-compose.yml`: reescrito como perfil endurecido (env_file, red `backend`, `redisdata`, sin bind mounts ni Vite, `restart` en `app`).
- `docker-compose.dev.yml`: nuevo overlay de desarrollo (bind mounts, volúmenes `vendor`/`node_modules`, Vite).
- `docker/app/Dockerfile`: `COPY src/` + `composer install --no-dev --optimize-autoloader` (necesario para correr sin bind mounts; el multi-stage es U4T1-02).
- `README.md`: arquitectura, puertos, overlay dev, Antes vs Después, y pasos de entorno actualizados.

## Bloqueo de policy: `.env.example`

El runtime deniega read/edit sobre `.env.*`, así que el archivo debe crearse manualmente en `unidad3-saas-demo/.env.example` (y luego `cp .env.example .env`):

```dotenv
# Compose environment for unidad3-saas-demo.
# Copy and adjust real values:  cp .env.example .env
# .env is gitignored; never commit real secrets.

# --- Laravel app ---
APP_NAME=unidad3-saas-demo
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_PORT=8000

# --- PostgreSQL ---
POSTGRES_DB=saas_demo
POSTGRES_USER=saas
POSTGRES_PASSWORD=change-me
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=saas_demo
DB_USERNAME=saas
DB_PASSWORD=change-me

# --- Redis (cache + queue) ---
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=null
REDIS_CLIENT=predis
CACHE_STORE=redis
QUEUE_CONNECTION=redis

# --- HTTP worker tuning ---
PHP_CLI_SERVER_WORKERS=4
```

## Decisiones

- Se mantienen `ports:` de `db`/`redis` en F1: el cierre formal es U4T1-03 (ODD separado), para no mezclar alcances.
- `env_file` usa `required: false` para que `docker compose config` funcione en un clon limpio antes de crear `.env`; si falta, PostgreSQL falla cerrado por credenciales ausentes.
- El hot-reload se conserva con un overlay explícito (`-f docker-compose.dev.yml`) en vez de `override` automático: así un revisor que corra `docker compose up -d --build` obtiene el perfil endurecido, no el de desarrollo.
- Sin commit: la tarea no lo pidió y la rama tiene cambios ajenos sin commitear.

## Blockers / notas

- `.env.example`/`.env` no creables por policy (arriba queda la plantilla exacta).
- Puertos 5434/6379 aún publicados al host: se cierran en U4T1-03.
- La imagen sigue en una sola etapa y como root: U4T1-02.
