# ODD — U4 T1 Fase 2: Multi-stage build y ejecución non-root

**Severidad**: HIGH (seguridad del contenedor)
**Padre**: `docs/U4T1/TAEOSBLDC.md` + `docs/U4T1/Guía de Trabajo Autónomo.pdf` (Fase 2)
**Ámbito**: `unidad3-saas-demo/docker/app/Dockerfile`, `.dockerignore`
**Origen**: imagen actual single-stage ejecutada como root.

## Problema (hallazgos con evidencia)

- `docker/app/Dockerfile:1`: una sola etapa `FROM php:8.4-cli-alpine`.
- Sin directiva `USER`: API y worker corren como root.
- `Dockerfile:19`: el runtime instala `nodejs npm` (dependencias de desarrollo) además de `git unzip` y Composer.
- No se ejecuta `composer install --no-dev --optimize-autoloader` en build: el `vendor/` se monta desde volumen.
- `.dockerignore` con solo 4 entradas.
- Sin control de tamaño de imagen (todas las herramientas de compilación quedan en la imagen final).

## Scope (A-F)

- **A. Dockerfile multi-etapa**: etapa `builder` (Composer `--no-dev --optimize-autoloader`, extensiones `pdo_pgsql`, `redis`/`predis`, `intl`, `zip`, `opcache`, assets) y etapa `runtime` minimalista (php-fpm/alpine o frankenphp) que copia solo `vendor/` y el código ejecutable.
- **B. `.dockerignore` completo**: `.git`, `src/vendor`, `src/node_modules`, `src/.env*` (excepto `.env.example` si aplica), tests, docs, storage, logs, `.playwright-mcp`.
- **C. Usuario dedicado**: crear grupo/usuario `appuser`, dueño solo de `storage/` y `bootstrap/cache/`, `USER appuser` antes del `CMD`.
- **D. API y worker non-root**: el servicio `app` y `queue-worker` usan la misma imagen endurecida sin privilegios.
- **E. Verificación**: `whoami`/`id` en API y worker; medir tamaño de imagen antes y después (`docker images`).
- **F. Docs**: registrar la reducción de tamaño y el resultado de `id` en el apply-progress.

## Checklist

- [ ] A. Dockerfile con etapas `builder` + `runtime` y `composer install --no-dev`.
- [ ] B. `.dockerignore` completo y verificado.
- [ ] C. `appuser` con permisos mínimos sobre `storage/` y `bootstrap/cache/`.
- [ ] D. `USER appuser` antes del `CMD` en API y worker.
- [ ] E. Evidencia `whoami` = `appuser`, `id` sin uid 0; tamaño antes/después registrado.
- [ ] F. Docs con la tabla de reducción.

## Criterio de aceptación

- `docker compose exec app whoami` → usuario no privilegiado.
- `docker compose exec queue-worker id` → sin `uid=0`.
- La imagen final no contiene `npm`, `node`, `git` ni Composer de compilación.
- `docker compose up -d --build` levanta API y worker funcionales.

## Verificación

```bash
cd unidad3-saas-demo
docker images | grep unidad3          # tamaño previo
docker compose build
docker images | grep unidad3          # tamaño final
docker compose up -d
docker compose exec app whoami && docker compose exec app id
docker compose exec queue-worker whoami && docker compose exec queue-worker id
```
