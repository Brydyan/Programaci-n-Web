# ODD — U4 T1 Fase 1: Auditoría y compose endurecido (red, volúmenes, secretos)

**Severidad**: HIGH (seguridad de despliegue)
**Padre**: `docs/U4T1/TAEOSBLDC.md` + `docs/U4T1/Guía de Trabajo Autónomo.pdf` (Fase 1)
**Ámbito**: `unidad3-saas-demo/` (`docker-compose.yml`, `.env.example`, docs)
**Origen**: estado actual del compose es un setup de desarrollo.

## Problema (hallazgos con evidencia)

- `docker-compose.yml`: bind mount de código fuente `./src:/var/www/html` en `app`, `queue-worker` y `vite`.
- `docker-compose.yml:88`: credenciales inline `POSTGRES_PASSWORD: secret` y repetidas en `environment:` de `app` y `queue-worker` (`DB_PASSWORD: secret`).
- `docker-compose.yml:89-90` y `103-104`: `ports:` publicados para PostgreSQL (`5434:5432`) y Redis (`6379:6379`).
- No hay bloque `networks:` ni red personalizada: todo corre en la red default de Compose.
- `vite` (node dev server) forma parte del stack levantado por defecto.
- `src/.env` existe en disco pero NO está versionado (correcto); `src/.env.testing` sí está versionado (aceptable).
- `.dockerignore` mínimo (4 líneas).

## Scope (A-F)

- **A. Diagnóstico documentado**: tabla Antes vs Después con cada hallazgo, evidencia `archivo:línea` y corrección propuesta.
- **B. Estructura declarativa**: `docker-compose.yml` (perfil endurecido) con bloques explícitos `services:`, `networks:`, `volumes:`, `env_file:`.
- **C. Secretos externalizados**: todas las credenciales (APP_KEY, PostgreSQL, Redis, JWT/Sanctum) desde `.env` vía `env_file`; nada inline en compose; `.env.example` documentado sin secretos reales; `.env` en `.gitignore`.
- **D. Persistencia**: volúmenes nombrados gestionados por Docker para PostgreSQL (`pgdata`) y Redis (`redisdata`); eliminar bind mounts de código en el perfil endurecido (dejar hot-reload solo en un perfil `dev`).
- **E. Red aislada**: red custom `driver: bridge` (ej. `backend`); API, worker, PostgreSQL y Redis se resuelven por nombre de servicio (DNS interno); ningún servicio de datos con `ports:`.
- **F. Docs**: README con diagrama de arquitectura de red/puertos y sección "Antes vs Después".

## Checklist

- [ ] A. Tabla de hallazgos (Antes vs Después) con evidencia en el apply-progress.
- [ ] B. `compose.yaml` con `services`, `networks`, `volumes`, `env_file`.
- [ ] C. `env_file` en todos los servicios; cero credenciales inline (`grep` sobre el compose vacío).
- [ ] D. Volúmenes nombrados; `docker compose down && up -d` conserva tenants, pedidos e ítems.
- [ ] E. Red bridge custom; API/worker conectan a `db` y `redis` por nombre DNS.
- [ ] F. README actualizado con diagrama y tabla comparativa.

## Criterio de aceptación

- `docker compose config` resuelve sin advertencias de credenciales inline.
- Tras `down`/`up -d`, los registros creados por la API persisten.
- Desde el host no hay puertos de PostgreSQL/Redis (eso se cierra formalmente en ODD-003).
- Tabla Antes vs Después completa con capturas legibles para la Sección A del informe.

## Verificación

```bash
cd unidad3-saas-demo
docker compose config
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan tinker   # crear un Order
docker compose down && docker compose up -d
docker compose exec app php artisan tinker   # el Order sigue
```
