# Apply Progress — U4 T1 Fase 2: Multi-stage build y non-root

**ODD**: `odd/tasks/2026-12-19-u4t1-f2-multistage-nonroot.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `docker compose build` + verificación operativa con Docker (proyecto aislado `u4t1-f2-verify`)
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Dockerfile multi-etapa | hecho | Etapa `builder` (Composer `--no-dev --optimize-autoloader`, extensiones pdo_pgsql/intl/zip/opcache) y etapa `runtime` minimalista que copia solo `/app`. |
| B. `.dockerignore` completo | hecho | Excluye `.git`, vendor/node_modules del host, `.env*`, tests, docs y artefactos. |
| C. Usuario `appuser` | hecho | Grupo/usuario de sistema `appgroup/appuser` (uid 1001); `chown` solo de `storage` y `bootstrap/cache`. |
| D. API y worker non-root | hecho | `USER appuser` antes del `CMD`; ambos servicios corren con la misma imagen sin privilegios. |
| E. Verificación | hecho | `whoami`/`id` non-root, HTTP 200, migraciones OK, sin tooling de build. Tamaño 412MB → 261MB. |
| F. Docs | hecho | Este documento con la tabla de reducción y la evidencia. |

## Tamaño de imagen

| Antes | Después | Reducción |
|-------|---------|-----------|
| 412MB | 261MB | 151MB (~37%) |

## RED observado

N/A: cambio de infraestructura. Verificación estructural y operativa en su lugar (build, ejecución, identidad de usuario, HTTP).

## Evidencia de verificación

```
docker compose build app                          -> Image unidad3-app:local Built
docker run --rm unidad3-app:local whoami           -> appuser
docker run --rm unidad3-app:local id               -> uid=1001(appuser) gid=1001(appgroup)
docker run --rm unidad3-app:local sh -c \
  'command -v node npm git composer'               -> sin salida (EXIT:127)

# Proyecto aislado u4t1-f2-verify con overlay temporal de variables no secretas:
docker compose ... up -d                          -> app Up, db healthy, redis Up, queue-worker Up
docker compose exec -T app php artisan migrate --force   -> migraciones DONE
docker compose exec -T app whoami                  -> appuser
docker compose exec -T queue-worker id             -> uid=1001(appuser)
curl http://localhost:8000/up                      -> 200
```

Limpieza: proyecto `u4t1-f2-verify` eliminado con `down -v`; overlay temporal eliminado.

## Cambios

- `docker/app/Dockerfile`: reescrito en dos etapas (`builder`/`runtime`), sin tooling de compilación en la imagen final y con `USER appuser`.
- `.dockerignore`: ampliado (env, vendor/node_modules del host, tests, docs, artefactos).

## Decisiones

- Se mantiene `opcache.validate_timestamps=1` para no romper el hot-reload del overlay de desarrollo, que usa la misma imagen.
- `CMD` por defecto `php artisan serve`; el compose sigue inyectando `command:` explícito para app y worker.
- Sin `composer`/`git`/`node` en runtime: Composer queda solo en `builder`.
- Sin commit: la tarea no lo pidió y la rama tiene cambios ajenos sin commitear.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); la unidad se ejecutó inline por el agente principal.
