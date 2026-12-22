# Endurecimiento Docker — Fases F1-F4

> Evidencia técnica del hardening aplicado sobre `docker-compose.yml` y `docker/app/Dockerfile`.
> Cada fase incluye qué se cambió, por qué, y los comandos de verificación con resultado esperado.

---

## Resumen de cambios (Antes vs. Después)

| Aspecto | Antes (original) | Después (endurecido) |
|---|---|---|
| Credenciales | Inline en `docker-compose.yml` | Externalizadas en `.env` vía `env_file` |
| Código fuente | Bind mount `./src` en prod | Solo en overlay dev; imagen contiene el código |
| Red | Red default de Compose | Red `backend` bridge con DNS por servicio |
| Puerto PostgreSQL | `5434:5432` (publicado al host) | Solo `expose: ["5432"]` (interno) |
| Puerto Redis | `6379:6379` (publicado al host) | Solo `expose: ["6379"]` (interno) |
| Vite dev server | Siempre levantado | Solo en `docker-compose.dev.yml` |
| Dockerfile | Single-stage, usuario root, ~412 MB | Multi-stage (builder/assets/runtime), `appuser`, ~261 MB |
| Healthchecks | Solo PostgreSQL | PostgreSQL + Redis + API Laravel (`/up`) |
| Arranque ordenado | `condition: service_started` | `condition: service_healthy` |
| Política de reinicio | Solo en algunos servicios | `restart: unless-stopped` en todos |

---

## Fase 1 — Secretos, Red y Volúmenes

### Qué se hizo

- Todas las credenciales movidas a `.env` referenciado con `env_file` en cada servicio.
- Creada red `backend` con driver `bridge`; todos los servicios la usan.
- Código fuente en imagen (no en bind mount de producción).
- Vite y bind mounts solo en `docker-compose.dev.yml` (overlay de desarrollo).
- Volúmenes nombrados `pgdata` y `redisdata` para persistencia de datos.

### Verificar — cero credenciales inline

```bash
# Debe devolver 0 (ninguna credencial escrita directamente en el compose)
grep -c "password\|secret\|POSTGRES_PASSWORD" unidad3-saas-demo/docker-compose.yml
```
**Esperado**: `0`

### Verificar — DNS interno funcional

```bash
# Desde dentro del contenedor: app ve a db y redis por nombre
docker compose exec app sh -c "nc -zv db 5432 && echo 'db OK' && nc -zv redis 6379 && echo 'redis OK'"
```
**Esperado**:
```
Connection to db 5432 port [tcp/postgresql] succeeded!
db OK
Connection to redis 6379 port [tcp/redis] succeeded!
redis OK
```

### Verificar — persistencia entre reinicios

```bash
# Contar registros antes
docker compose exec app php artisan tinker --execute="echo App\Models\Contact::count();"
# Reiniciar
docker compose down && docker compose up -d
# Contar después — debe ser el mismo número
docker compose exec app php artisan tinker --execute="echo App\Models\Contact::count();"
```

---

## Fase 2 — Dockerfile Multi-Stage y Non-Root

### Qué se hizo

- **Etapa `builder`**: instala extensiones PHP + `composer install --no-dev --optimize-autoloader`
- **Etapa `assets`**: compila Vite (`npm run build`) → genera `public/build/`
- **Etapa `runtime`**: imagen minimalista que copia solo el resultado; sin `git`, `composer`, `npm`
- **Usuario `appuser`** (uid 1001): dueño de `storage/` y `bootstrap/cache/`; `USER appuser` antes del `CMD`

### Verificar — usuario no privilegiado

```bash
docker compose exec app id
```
**Esperado**: `uid=1001(appuser) gid=1001(appgroup) groups=1001(appgroup)`

```bash
docker compose exec app whoami
```
**Esperado**: `appuser`

### Verificar — sin herramientas de compilación en runtime

```bash
# Composer NO debe estar en el runtime
docker compose exec app which composer 2>&1 || echo "composer not found"
# Esperado: "composer not found"

# Git NO debe estar
docker compose exec app which git 2>&1 || echo "git not found"
# Esperado: "git not found"

# Node/npm NO deben estar
docker compose exec app which node 2>&1 || echo "node not found"
# Esperado: "node not found"
```

### Verificar — extensiones PHP del runtime

```bash
docker compose exec app php -m | grep -E "pdo_pgsql|intl|zip|opcache"
```
**Esperado** (una por línea): `intl`, `opcache`, `pdo_pgsql`, `zip`

### Verificar — tamaño de imagen

```bash
docker images | grep unidad3
```
**Esperado**: imagen `unidad3-app:local` con tamaño ≤ 300 MB (actualmente ~261 MB)

---

## Fase 3 — Cierre de Puertos de Datos

### Qué se hizo

- `db` (PostgreSQL): eliminado `ports:`, reemplazado por `expose: ["5432"]`
- `redis`: eliminado `ports:`, reemplazado por `expose: ["6379"]`
- `vite` movido a `docker-compose.dev.yml` (no levanta en perfil endurecido)
- Único puerto publicado al host: `app:8000`

### Verificar — puertos de datos cerrados al host

```bash
nc -zv localhost 5432 2>&1 | grep -i "refused\|failed"
# Esperado: Connection refused

nc -zv localhost 6379 2>&1 | grep -i "refused\|failed"
# Esperado: Connection refused
```

### Verificar — docker compose ps no muestra puertos de datos

```bash
docker compose ps
```
**Esperado** — solo `app` tiene `0.0.0.0:8000->8000/tcp`:
```
NAME            PORTS
unidad3-app     0.0.0.0:8000->8000/tcp   ← único puerto al host
unidad3-db      5432/tcp                 ← solo expose
unidad3-queue   (vacío)
unidad3-redis   6379/tcp                 ← solo expose
```

### Verificar — API sigue funcionando (conexión interna operativa)

```bash
curl -fsS http://localhost:8000/up | grep -o "Application up"
# Esperado: Application up
```

---

## Fase 4 — Healthchecks, Arranque Ordenado y Reinicio Automático

### Qué se hizo

**Healthchecks declarados en `docker-compose.yml`:**

| Servicio | Comando | Intervalo / Timeout / Retries |
|---|---|---|
| `db` | `pg_isready -U $POSTGRES_USER -d $POSTGRES_DB` | 5s / 5s / 10 |
| `redis` | `redis-cli ping` | 5s / 3s / 5 |
| `app` | `wget -q -O /dev/null http://127.0.0.1:8000/up` | 10s / 5s / 5 |

**Arranque ordenado:**
- `app` y `queue-worker` tienen `depends_on.db.condition: service_healthy` y `depends_on.redis.condition: service_healthy`
- Si `db` o `redis` no están sanos, `app` no arranca

**Restart policy:**
- `restart: unless-stopped` en `app`, `queue-worker`, `db`, `redis`

### Verificar — estado healthy

```bash
docker compose ps
```
**Esperado** en columna STATUS: `Up X minutes (healthy)` para `app`, `db`, `redis`

### Verificar — reinicio automático tras caída

```bash
# 1. Simular caída abrupta
docker kill unidad3-app

# 2. Esperar ~15 segundos (start_period del healthcheck)
sleep 15

# 3. Verificar que Docker reinició el contenedor
docker compose ps
# Esperado: app de nuevo "Up" (puede mostrar "starting" brevemente, luego "healthy")

# 4. Confirmar que la app responde
curl -fsS http://localhost:8000/up | grep -o "Application up"
# Esperado: Application up
```

### Verificar — arranque ordenado

```bash
# Parar y volver a levantar
docker compose down
docker compose up -d

# Monitorear el arranque: app espera a que db y redis estén healthy
docker compose logs --follow
# Esperado: app no levanta hasta que db y redis muestren "healthy"
```

---

## Checklist Rápido para el Revisor

Marcar ✅ cada ítem tras verificarlo:

### Fase 1
- [ ] `grep -c "password\|secret" docker-compose.yml` → `0`
- [ ] `docker compose ps` → db/redis sin puertos al host
- [ ] DNS interno: `nc -zv db 5432` desde el contenedor → funciona
- [ ] Datos persisten tras `down`/`up`

### Fase 2
- [ ] `docker compose exec app id` → `uid=1001(appuser)`
- [ ] `docker compose exec app which composer` → no encontrado
- [ ] `docker compose exec app which node` → no encontrado
- [ ] `docker images | grep unidad3` → ≤ 300 MB

### Fase 3
- [ ] `nc -zv localhost 5432` → Connection refused
- [ ] `nc -zv localhost 6379` → Connection refused
- [ ] `curl http://localhost:8000/up` → "Application up"

### Fase 4
- [ ] `docker compose ps` → `app`, `db`, `redis` en estado `(healthy)`
- [ ] `docker kill unidad3-app` → Docker lo reinicia automáticamente en < 30s
- [ ] App responde después del reinicio
