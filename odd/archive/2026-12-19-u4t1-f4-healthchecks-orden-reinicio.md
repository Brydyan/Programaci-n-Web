# ODD — U4 T1 Fase 4: Healthchecks, arranque ordenado y reinicio automático

**Severidad**: MEDIUM (resiliencia)
**Padre**: `docs/U4T1/TAEOSBLDC.md` + `docs/U4T1/Guía de Trabajo Autónomo.pdf` (Fase 4)
**Ámbito**: `unidad3-saas-demo/docker-compose.yml`
**Origen**: sondas incompletas y arranque desordenado.

## Problema (hallazgos con evidencia)

- `docker-compose.yml:93-97`: PostgreSQL tiene `pg_isready`, pero Redis no tiene `healthcheck` y `app`/`queue-worker` dependen de `condition: service_started` (`docker-compose.yml:51-53`, `60-63`).
- El servicio `app` no declara `restart:` (solo `queue-worker`, `db` y `redis` tienen `unless-stopped`).
- No hay healthcheck de la API Laravel (endpoint `/up` de Laravel o `/api/health`).
- No hay evidencia de recuperación ante caída abrupta.

## Scope (A-F)

- **A. Healthcheck PostgreSQL**: `pg_isready -U $POSTGRES_USER -d $POSTGRES_DB` con intervalo/timeout/retries coherentes.
- **B. Healthcheck Redis**: `redis-cli ping`.
- **C. Healthcheck API**: endpoint ligero (`GET /up` de Laravel o `/api/health`) asociado al bloque `healthcheck` del servicio `app`.
- **D. Arranque ordenado**: `depends_on` de `app` y `queue-worker` con `condition: service_healthy` para `db` y `redis`.
- **E. Políticas de reinicio**: `restart: unless-stopped` (u `on-failure`) en todos los servicios críticos, y demostración: `docker kill <app>` → Docker lo reinicia y el servicio se recupera.
- **F. Docs**: evidencia de `docker compose ps` con estado `healthy` y del reinicio automático.

## Checklist

- [ ] A. Healthcheck PostgreSQL verificado.
- [ ] B. Healthcheck Redis verificado.
- [ ] C. Healthcheck API verificado.
- [ ] D. `service_healthy` en API y worker para db y redis.
- [ ] E. `restart:` en todos los servicios + prueba de caída simulada.
- [ ] F. Capturas `ps` (healthy) y reinicio en el informe.

## Criterio de aceptación

- `docker compose ps` muestra `(healthy)` en `db`, `redis` y `app`.
- Si Redis no está sano, `app` no arranca (orden garantizado).
- Tras `docker kill`, el contenedor vuelve a `Up` sin intervención manual.

## Verificación

```bash
cd unidad3-saas-demo
docker compose up -d
docker compose ps
docker kill unidad3-app
sleep 10
docker compose ps        # app de nuevo Up/healthy
curl -fsS http://localhost:8000/up
```
