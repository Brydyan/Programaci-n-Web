# Apply Progress — SDD3: Performance & Async

**Estado**: ✅ Completado (adaptado a repo Laravel/pgsql/docker)  
**Rama**: `feature/reservation-system`  
**Dependencia**: SDD1 + SDD2 completados

## Tasks

| Task | Estado | Evidencia / Notas |
|------|--------|-------|
| A | ✅ | Redis agregado a `unidad3-saas-demo/docker-compose.yml` (`redis:7-alpine`, port 6379, env `REDIS_*`, predis). `predis/predis` instalado. Smoke redis/predis OK (`Cache::store redis` via predis; container `PONG`). `.env.testing` local recibió `REDIS_CLIENT=predis` (uncommitted). |
| B | ✅ | `WithRelations` trait creado (`app/Models/Traits/WithRelations.php`), usado en `Order` y `Reservation`. Controllers usan `withRelations()` en listados. Tests existentes Order/Reservation siguen verdes. |
| C | ✅ | `PerformanceCache` helper: cache tags tenant-scoped, TTL orders 3600 / reservations 600. `OrderController@index` y `ReservationController@index` usan `Cache::remember`. Invalidación pessimista por eventos model `created/updated/deleted`. Benchmark: first hit 3 queries, second hit 0 queries (array cache tags). |
| D | ✅ | Jobs: `SendConfirmationEmail`, `SendReservationConfirmation` (`tries=3`, `backoff=[1,10,60]`), `GenerateReport` (`tries=1`). Dispatch: order store -> email; reservation confirmed -> confirmation. `LogFailedJob` listener registrado en `AppServiceProvider` para `JobFailed`. |
| E | ⚠️ Parcial/Adaptado | Repo usa Docker, no Supervisor host. Se agregó servicio Redis y dependencia predis; no se añadió Supervisor conf de host. Worker puede ejecutarse con `php artisan queue:work redis --sleep=3 --tries=3` en contenedor/app. No se levantó worker persistente en este cierre. |
| F | ✅ | Índices verificados en pgsql `saas_demo_test`: orders/reservations tienen índices tenant/status/created_at/date + conflict lookup/pk. Query count listado orders cache miss: 3; cache hit: 0. Latencia microbench array cache: cold ~18.12ms, warm ~5.12ms. Tests: `PerformanceAsyncTest` 6/6 pass, `OrderTest` 10/10, `ReservationTest` 12/12. |

## Verification

- `php -l` OK en archivos SDD3.
- `php artisan test --env=testing tests/Feature/PerformanceAsyncTest.php` => 6 passed, 15 assertions.
- `php artisan test --env=testing --filter OrderTest` => 10 passed, 31 assertions.
- `php artisan test --env=testing --filter ReservationTest` => 12 passed, 36 assertions.
- Redis container: `unidad3-redis` up, `redis-cli ping` = PONG.

## Desvíos / Gaps

- **D2/D6 adaptado**: Redis disponible via docker/predis; Supervisor host config no creada (entorno docker). Documentado para ejecutar worker por comando/container.
- **Cache tags**: usados como pide SDD; `PerformanceCache` cae a `array` store si driver default no soporta tags, para no romper tests. Producción debe usar `CACHE_STORE=redis`.
- **Mail real**: jobs loguean en vez de enviar mail real (alineado a entorno demo; SDD permitía log/default).
- **.env.testing** modificado localmente (redis client) pero no commiteado.

## Commits

- `7a9e4ef` `feat(perf): implement SDD3 caching and async jobs`
- `65352df` `chore(perf): add redis service and predis dependency`
