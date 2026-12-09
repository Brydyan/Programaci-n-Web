# Design — Performance & Async

**Decisiones**: D1-D7

---

## D1 — Cache Invalidation: Pessimistic vs Smart

**Decisión**: **Pessimistic** (invalidar todo el listing).

```php
// app/Models/Order.php
protected static function booted()
{
    static::created(function ($order) {
        // Invalidar TODAS las páginas/filtros de este tenant
        Cache::tags(["tenant:{$order->tenant_id}:orders"])->flush();
    });

    static::updated(function ($order) {
        Cache::tags(["tenant:{$order->tenant_id}:orders"])->flush();
    });

    static::deleted(function ($order) {
        Cache::tags(["tenant:{$order->tenant_id}:orders"])->flush();
    });
}
```

**Alternativa rechazada**: Smart invalidation (solo invalidar página 1 si orden nueva).

**Razón**: 
- Fase 1: simplicidad > complejidad
- 3-5 segundos de invalidación es acceptable
- Smart invalidation requiere dependency tracking (overkill)

**Tradeoff**:
- ✅ Simple
- ❌ Invalidar más de lo necesario

---

## D2 — Queue Driver: Redis vs Database

**Decisión**: **Redis**.

```php
// config/queue.php
'default' => env('QUEUE_CONNECTION', 'redis'),

'redis' => [
    'driver' => 'redis',
    'connection' => 'default',
    'queue' => 'default',
    'retry_after' => 90,
    'block_for' => null,
],
```

**Alternativa rechazada**: Database (pesado, mejor para prod distribuido).

**Razón**:
- Redis está en memoria → super rápido
- Fácil debugging (redis-cli KEYS)
- Suficiente para ~100 jobs/min

**Tradeoff**:
- ✅ Rápido, simple
- ❌ Pierden jobs si Redis crashes (usar DB en prod)

---

## D3 — Job Retry: Auto-retry vs Fail-fast

**Decisión**: **Auto-retry 3 veces** con backoff exponencial.

```php
// app/Jobs/SendConfirmationEmail.php
class SendConfirmationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [1, 10, 60]; // segundos: 1s, 10s, 60s

    public function handle()
    {
        try {
            Mail::send(...);
        } catch (Exception $e) {
            if ($this->attempts() < 3) {
                $this->release($this->backoff[$this->attempts() - 1]);
            } else {
                // Dead letter: guardar en log
                Log::error('Email job failed after 3 retries', ['order_id' => $this->order->id]);
                // O enviar a Slack, etc.
            }
        }
    }
}
```

**Alternativa rechazada**: Fail-fast (email no enviado, usuario no se entera).

**Razón**: 
- Emails importantes (confirmación de pedido, etc.)
- Reintentos automáticos con backoff = robusto
- Dead letter log para investigación

---

## D4 — Eager Loading Everywhere

**Decisión**: Crear **scope** reutilizable para auto eager-loading.

```php
// app/Models/Concerns/WithTenantRelation.php
trait WithTenantRelation
{
    public function scopeWithRelations($query)
    {
        return $query->with(['tenant']); // + otras según modelo
    }
}

// En OrderController
public function index()
{
    return Order::withRelations()->paginate(50);
}
```

**Alternativa rechazada**: Lazy load (N+1 risk).

**Razón**: 
- 1 query para orders + 1 query para tenants = 2 total (rápido)
- Lazy loading = 1 + 50 = 51 queries (lento)

---

## D5 — Caching TTL

**Decisión**: 
- **Listados**: 1 hora (rara cambios frecuentes)
- **Dashboard**: 10 minutos (menos critico)
- **Detalle individual**: 30 minutos

```php
$ttl = match($type) {
    'listing' => 3600,       // 1h
    'dashboard' => 600,      // 10min
    'detail' => 1800,        // 30min
};

Cache::remember("key", $ttl, fn() => query);
```

**Alternativa rechazada**: 
- No caché (latencia alta)
- Caché permanent (invalidación compleja)

---

## D6 — Background Job Processor

**Decisión**: **Supervisor** (manual, simple).

```bash
# /etc/supervisor/conf.d/laravel-worker.conf
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work redis --sleep=3 --tries=3
autostart=true
autorestart=true
stopwaitsecs=3600
stderr_logfile=/path/logs/worker.err.log
stdout_logfile=/path/logs/worker.out.log
```

**Alternativa rechazada**: Horizon (fancy, visual, overhead).

**Razón**: 
- Fase 1: Supervisor suficiente
- Horizon en SDD3 Fase 2 si needed
- Supervisor = manual pero controlable

---

## D7 — Monitoring

**Decisión**: Logs básicos en archivo + Slack alerts.

```php
// app/Listeners/JobFailedListener.php
class JobFailedListener
{
    public function handle(JobFailed $event)
    {
        Log::error('Job failed', [
            'job' => $event->job->resolveName(),
            'exception' => $event->exception->getMessage(),
        ]);

        // Alertar a Slack (Fase 2)
        // Notification::route('slack', env('SLACK_WEBHOOK'))->notify(...);
    }
}
```

**Alternativa rechazada**: New Relic (caro, overkill Fase 1).

**Razón**: 
- Logs básicos en Fase 1
- APM (New Relic, DataDog) en Fase 2 si necesario

---

## Matriz D1-D7

| D | Decisión | Tradeoff |
|---|----------|----------|
| D1 | Pessimistic invalidation | Simple vs overhead |
| D2 | Redis queue | Rápido vs persistence |
| D3 | Auto-retry 3x | Robusto vs complexity |
| D4 | Eager loading scope | DRY vs magic |
| D5 | TTL 1h/10min/30min | Responsive vs invalidation |
| D6 | Supervisor | Manual vs Horizon features |
| D7 | Logs + alerts | Simple vs APM |

---

**Próximos**: specs/caching.md, specs/queues.md, specs/indexing.md
