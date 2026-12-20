# Apply Progress — U4 T1 Fase 3: Cierre de puertos

**ODD**: `odd/tasks/2026-12-19-u4t1-f3-cierre-puertos-datos.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `docker compose config` + verificación operativa con Docker (proyecto aislado `u4t1-f3-verify`)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. PostgreSQL solo `expose` | hecho | `ports: 5434:5432` eliminado; `expose: 5432`. |
| B. Redis solo `expose` | hecho | `ports: 6379:6379` eliminado; `expose: 6379`. |
| C. Único punto de entrada | hecho | Solo `app` publica `${APP_PORT:-8000}:8000`. |
| D. `vite` en perfil dev | ya estaba (U4T1-01) | `vite` vive en `docker-compose.dev.yml`; el perfil base no lo levanta. |
| E. Prueba de cierre + conexión interna | hecho | Host: conexión rechazada a 5434 y 6379. Interno: `db:5432` y `redis:6379` abiertos por DNS. |
| F. Diagrama de puertos | hecho | README actualizado (tabla de servicios y Antes vs Después). |

## RED observado

N/A: cambio de configuración/infraestructura. Verificación estructural y operativa en su lugar.

## Evidencia de verificación

```
docker compose config                                  -> CONFIG OK
docker compose ps --format '{{.Service}} {{.Ports}}'    ->
  app          0.0.0.0:8000->8000/tcp
  db           5432/tcp          (expose, sin publicación)
  redis        6379/tcp          (expose, sin publicación)
  queue-worker 8000/tcp          (EXPOSE de imagen, interno)

# Desde el host:
nc -zv 127.0.0.1 5434   -> Connection refused
nc -zv 127.0.0.1 6379   -> Connection refused

# Desde el contenedor app (red backend, por DNS):
nc -zv db 5432         -> db (172.23.0.2:5432) open
nc -zv redis 6379      -> redis (172.23.0.3:6379) open
php artisan migrate --force -> MIGRATE OK
curl http://localhost:8000/up -> HTTP 200
```

Limpieza: proyecto `u4t1-f3-verify` eliminado con `down -v`; overlay temporal eliminado. No se tocaron los contenedores `unidad3-db`/`unidad3-redis` del usuario.

## Cambios

- `docker-compose.yml`: `db` y `redis` pasan de `ports:` a `expose:`; comentarios de red interna.
- `README.md`: tabla de servicios y diagrama de puertos actualizados (sin 5434/6379 en el host).

## Decisiones

- Se conserva el puerto HTTP de la app (`${APP_PORT:-8000}`) como único punto de entrada, como exige la guía.
- El tooling local que necesite psql/redis-cli debe usar `docker compose exec` (documentado en README) o un contenedor de prueba propio.
- Sin commit: la tarea no lo pidió y la rama tiene cambios ajenos sin commitear.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); la unidad se ejecutó inline por el agente principal.
