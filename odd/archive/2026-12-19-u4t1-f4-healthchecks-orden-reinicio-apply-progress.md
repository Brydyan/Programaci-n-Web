# Apply Progress — U4 T1 Fase 4: Healthchecks, orden y reinicio

**ODD**: `odd/tasks/2026-12-19-u4t1-f4-healthchecks-orden-reinicio.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `docker compose config` + verificación operativa con Docker (proyecto aislado `u4t1-f4-verify`)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Healthcheck PostgreSQL | ya estaba | `pg_isready -U $${POSTGRES_USER} -d $${POSTGRES_DB}` (5s/5s/10). |
| B. Healthcheck Redis | hecho | `redis-cli ping` (5s/3s/5). |
| C. Healthcheck API | hecho | `wget -q -O /dev/null http://127.0.0.1:8000/up` (10s/5s/5, `start_period: 15s`). |
| D. `depends_on: service_healthy` | hecho | app y queue-worker ahora esperan `redis` healthy (antes `service_started`); `db` ya era healthy. |
| E. `restart:` + caída simulada | hecho | `unless-stopped` en app/worker/db/redis; caída del proceso servidor reiniciada por Docker (`RestartCount=1`, vuelve a healthy). |
| F. Docs | hecho | Este documento con la evidencia. |

## RED observado

N/A: cambio de configuración/infraestructura. Verificación estructural y operativa en su lugar.

## Evidencia de verificación

```
docker compose config                          -> CONFIG_OK
docker compose ps (proyecto u4t1-f4-verify)     ->
  app           Up 25 seconds (healthy)
  db            Up 31 seconds (healthy)
  redis         Up 30 seconds (healthy)
  queue-worker  Up 25 seconds

# Caída simulada (matar el servidor hijo dentro del contenedor):
docker exec u4t1-f4-app sh -c 'kill -9 <pid de php -S>'
docker inspect u4t1-f4-app
  -> State=running RestartCount=1
  -> Health=healthy   (Docker reinició el contenedor automáticamente)
```

Nota técnica: `docker kill` **no** dispara la política de reinicio (se trata como parada manual; verificado también con una sonda aislada). La simulación válida de caída es matar el proceso principal/hijo dentro del contenedor, que produce un exit no voluntario y sí reinicia.

Limpieza: proyecto `u4t1-f4-verify` eliminado con `down -v`; overlay temporal eliminado.

## Cambios

- `docker-compose.yml`: healthcheck de `redis` y de `app`; `depends_on` de app/queue-worker con `condition: service_healthy` para Redis.

## Decisiones

- Healthcheck de la API con `wget` (busybox incluido en la imagen Alpine) contra el endpoint nativo `/up` de Laravel: sin agregar dependencias.
- `start_period: 15s` para no marcar unhealthy durante el arranque de `artisan serve`.
- Sin commit: la tarea no lo pidió y la rama tiene cambios ajenos sin commitear.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); la unidad se ejecutó inline por el agente principal.
