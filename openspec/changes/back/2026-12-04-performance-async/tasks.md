# Tasks — SDD3: Performance & Async

**Total**: A-F (6 hitos, ~5 horas)  
**Dependencia**: SDD1 + SDD2 completados (MVP funcional)

---

## Task A — Redis Setup + Cache Config

**Output**: Redis running, cache driver configured  
**Checklist**:
- [ ] Redis instalado/running: `redis-server`
- [ ] config/cache.php: driver = redis
- [ ] config/queue.php: driver = redis
- [ ] .env: REDIS_HOST, REDIS_PORT
- [ ] `php artisan config:cache` ✓
- [ ] Test: `\Cache::put('test', 'value', 3600); echo \Cache::get('test');` → 'value'

---

## Task B — Eager Loading + Traits

**Output**: WithRelations trait, controllers updated  
**Checklist**:
- [ ] Crear app/Models/Traits/WithRelations.php
- [ ] Usar en Order y Reservation
- [ ] OrderController: `Order::withRelations()->paginate(50)`
- [ ] ReservationController: `Reservation::withRelations()->paginate(50)`
- [ ] Query log check: ≤ 2 queries en listado ✓

---

## Task C — Cache Implementation (Caching.md)

**Output**: Cache::remember() en listados, eventos invalidación  
**Checklist**:
- [ ] OrderController@index: Cache::remember('tenant:...:orders:...', 3600, fn() => ...)
- [ ] ReservationController@index: Cache::remember('tenant:...:reservations:...', 600, fn() => ...)
- [ ] Order model: event listeners (created, updated, deleted) → invalidate cache
- [ ] Reservation model: event listeners idem
- [ ] Test: 1er hit BD, 2do hit caché ✓

---

## Task D — Queue Jobs (Queues.md)

**Output**: 3 jobs (SendConfirmationEmail, SendReservationConfirmation, GenerateReport)  
**Checklist**:
- [ ] Crear app/Jobs/SendConfirmationEmail.php ($tries=3, $backoff=[...])
- [ ] Crear app/Jobs/SendReservationConfirmation.php idem
- [ ] Crear app/Jobs/GenerateReport.php
- [ ] OrderController@store: dispatch SendConfirmationEmail (no bloquea)
- [ ] ReservationController@updateStatus: dispatch SendReservationConfirmation si status='confirmed'
- [ ] Listener: JobFailed → Log::error()
- [ ] Test: Bus::fake() ✓

---

## Task E — Worker Setup (Supervisor) + Testing

**Output**: Supervisor config, workers running, tests  
**Checklist**:
- [ ] Crear /etc/supervisor/conf.d/laravel-worker.conf
- [ ] `supervisorctl reread && supervisorctl update`
- [ ] `supervisorctl start laravel-worker:*` (4 workers)
- [ ] `supervisorctl status` → running ✓
- [ ] Test: Dispatch job, ver en queue, procesar, logged
- [ ] `php artisan queue:work --max-jobs=1000 --max-time=3600`
- [ ] Logs en storage/logs/laravel.log

---

## Task F — Verification + Benchmarks

**Output**: Índices confirmados, benchmarks documentados  
**Checklist**:
- [ ] SHOW INDEXES FROM orders → 4 índices ✓
- [ ] SHOW INDEXES FROM reservations → 4 índices ✓
- [ ] Query count: `GET /orders` ≤ 2 queries ✓
- [ ] Latencia sin cache: ~50ms (con índices)
- [ ] Latencia con cache (hit): ~5ms ✓
- [ ] Cache hit rate: > 80% ✓
- [ ] Job throughput: > 100 jobs/min ✓

---

## Timeline

| Task | Est. | Hito |
|------|------|------|
| A | 0.5h | Redis setup |
| B | 1h | Eager loading |
| C | 1.5h | Caching + invalidation |
| D | 1.5h | Jobs + workers |
| E | 0.5h | Supervisor |
| F | 1h | Benchmarks |
| **Total** | **5.5h** | **Performance OK** |

---

## Handoff

Después de completar A-F:
- [ ] SDD1 (Orders) PASS ✓
- [ ] SDD2 (Reservations) PASS ✓
- [ ] SDD3 (Performance) PASS ✓
- [ ] Integración: órdenes + reservas + cache + queues

**→ `/03-verify-sdd` para validación final**

---

**Estado**: 🟡 Listo para Builder (después SDD1 + SDD2)
