# ODD — BLOCKER: Conectar caché y colas a Redis (completar SDD3)

**Severidad**: BLOCKER
**Padre SDD**: `openspec/changes/back/2026-12-04-performance-async/` (D2, D5, D6)
**Ámbito**: `unidad3-saas-demo/` (config, docker-compose, tests, docs)
**Origen**: Verificación 2026-12-09 — la optimización de latencia no opera.

## Problema

- `.env` y `.env.example`: `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- `docker-compose.yml` levanta `redis` pero no inyecta `CACHE_STORE=redis` ni `QUEUE_CONNECTION=redis`, y no define worker.
- `PerformanceCache::listingStore()` (`app/Support/PerformanceCache.php:13-23`) cae a `Cache::store('array')` → caché por-request; sin beneficio entre peticiones HTTP reales.
- Sin worker, los jobs quedan en la tabla `jobs` y nunca se procesan → async no operativo.
- `PerformanceAsyncTest::test_orders_index_uses_cache_on_second_hit` pasa solo por reutilizar el proceso/array; no representa producción.

## Scope (A-F)

- **A. Config cache/queue → Redis**: `CACHE_STORE=redis` y `QUEUE_CONNECTION=redis` en `.env.example` y en `environment:` del servicio `app` de `docker-compose.yml`. Mantener `CACHE_STORE=array` / `QUEUE_CONNECTION=sync` en `.env.testing`.
- **B. Endurecer `PerformanceCache::listingStore()`**: fallback a `array` SOLO en entorno `testing`; en cualquier otro entorno usar el store configurado. Si el driver no soporta tags, fallar/loguear explícito en vez de fingir caché.
- **C. Worker de colas**: agregar servicio `queue-worker` en `docker-compose.yml` (`php artisan queue:work redis --sleep=3 --tries=3`), `depends_on` db+redis y el mismo volumen `src`.
- **D. Test que no dependa de estado in-process**: cubrir selección de store (`default=redis` → `listingStore()` devuelve redis) y que el fallback `array` quede restringido a `testing`.
- **E. Verificación operativa**: `docker compose up -d`; crear order → job en tabla `jobs` → procesado por worker (log `Order confirmation job processed`); segundo request real de listado devuelve 0 queries (cache hit en redis).
- **F. Docs**: README/apply-progress con env requeridas y comando de worker.

## Checklist

- [~] A env + docker-compose — docker-compose hecho; `.env.example` bloqueado por policy (`.env.*`)
- [x] B PerformanceCache
- [x] C worker service
- [x] D test de store selection (3 passed, 4 assertions)
- [ ] E verificación operativa (bloqueada: sin Docker/DB local)
- [x] F docs

## Criterio de aceptación

- `Cache::getStore()` es `redis` en el entorno docker.
- Job de orden despachado y consumido por el worker (log observable).
- Cache hit real (petición separada) no ejecuta queries de listado.
- `.env.testing` sigue determinista (array/sync) y la suite corre igual.

## Reference

- SDD3: `2026-12-04-performance-async/{proposal,specs/caching,specs/queues}.md`
- Redis ya presente en `unidad3-saas-demo/docker-compose.yml:65-70`; `predis` ya instalado; `config/queue.php` ya tiene driver `redis`.

## Apply Progress

| Task | Estado | Evidencia |
|------|--------|-----------|
| A | 🟡 | `docker-compose.yml` app/queue-worker con `CACHE_STORE=redis` y `QUEUE_CONNECTION=redis`. `.env.example` NO editado: policy `**/.env.*` bloquea read/edit. Patch pendiente abajo. |
| B | ✅ | `app/Support/PerformanceCache.php:13-26`: redis/memcached/array devuelven el store configurado; fallback `array` solo en `testing`; otro driver lanza `RuntimeException`. |
| C | ✅ | `docker-compose.yml`: servicio `queue-worker` (imagen compartida `unidad3-app:local`, volúmenes `src`+`vendor`, `queue:work redis --sleep=3 --tries=3`, `depends_on` db+redis, `restart: unless-stopped`). |
| D | ✅ | `tests/Unit/PerformanceCacheStoreTest.php`: 3 passed, 4 assertions (`php artisan test tests/Unit/PerformanceCacheStoreTest.php`, 172 ms). No toca BD. |
| E | ⬜ | No ejecutable aquí: daemon Docker ausente (`/var/run/docker.sock`) y sin Postgres/`pdo_sqlite`. Pendiente en máquina con Docker. |
| F | ✅ | `README.md`: tabla de servicios, sección "Caché y colas (Redis)", troubleshooting; este archivo + `...-apply-progress.md`. |

### Patch pendiente para `.env.example` (bloqueado por policy)

```diff
-QUEUE_CONNECTION=database
+QUEUE_CONNECTION=redis
...
-CACHE_STORE=database
+CACHE_STORE=redis
```

> `docker-compose.yml` ya inyecta ambos valores en runtime, así que Docker no requiere este patch. Solo afecta a quien copie `.env.example` para correr fuera de Docker.
