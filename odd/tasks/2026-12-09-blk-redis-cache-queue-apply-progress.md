# Apply Progress — BLOCKER: Conectar caché y colas a Redis

**ODD**: `odd/tasks/2026-12-09-blk-redis-cache-queue.md`
**Fecha**: 2026-12-09
**Rama**: `feature/reservation-system`
**Runner**: `php artisan test` (Laravel/PHPUnit)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Config Redis | 🟡 parcial | `docker-compose.yml` inyecta `CACHE_STORE=redis` y `QUEUE_CONNECTION=redis` en `app` y `queue-worker`. `.env.example` no se pudo editar: la policy del runtime bloquea read/edit sobre `.env.*`; patch exacto documentado en el ODD. |
| B. `PerformanceCache` | ✅ | `app/Support/PerformanceCache.php`: stores taggables (`redis`, `memcached`, `array`) se usan tal cual; fallback a `array` solo en `testing`; cualquier otro driver lanza `RuntimeException` en vez de fingir caché. |
| C. Worker | ✅ | `docker-compose.yml`: nuevo servicio `queue-worker` con `php artisan queue:work redis --sleep=3 --tries=3`, volúmenes `src`+`vendor`, `depends_on` db (healthy) + redis, `restart: unless-stopped`. Imagen compartida `unidad3-app:local`. |
| D. Test | ✅ | `tests/Unit/PerformanceCacheStoreTest.php`: 3 tests, 4 assertions, 172 ms. Cubre redis configurado, fallback en testing y excepción fuera de testing. No requiere BD. |
| E. Verificación operativa | ⬜ | No ejecutable en este entorno. Ver "Blockers". |
| F. Docs | ✅ | `README.md`: tabla de servicios, sección "Caché y colas (Redis)", troubleshooting. |

## Tests

```
php artisan test tests/Unit/PerformanceCacheStoreTest.php
{"result":"passed","tests":3,"passed":3,"assertions":4,"duration_ms":172}
```

Suite completa: no ejecutable (ver blockers).

## Blockers

1. **Sin Docker**: `dial unix /var/run/docker.sock: no such file or directory` → no se puede `docker compose up -d` ni verificar worker/consumer (Task E).
2. **Sin BD local**: `php artisan test` completo falla con `could not find driver (sqlite)` (no `pdo_sqlite`) y no hay Postgres en `127.0.0.1:5432/5434`.
3. **Policy `.env.*`**: `read`/`edit` bloqueados para `.env.example`; patch entregado en el ODD para aplicación manual.

## Evidencia operativa pendiente (Task E)

En una máquina con Docker:

```bash
docker compose up -d
docker compose ps                      # queue-worker Up
docker compose exec -T app php artisan migrate
# crear order → job en tabla jobs
docker compose exec -T db psql -U saas -d saas_demo -c "select count(*) from jobs;"
docker compose logs -f queue-worker    # "Order confirmation job processed"
# segundo request de listado → 0 queries (cache hit redis)
```
