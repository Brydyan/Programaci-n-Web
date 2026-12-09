# Spec — Caching: Redis Cache-Aside

**SDD3**: 2026-12-04-performance-async  
**Responsable**: D1, D5

---

## Setup Redis

```php
// config/cache.php
'default' => env('CACHE_DRIVER', 'redis'),

'redis' => [
    'cluster' => false,
    'default' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', 6379),
        'database' => env('REDIS_CACHE_DB', 1),
    ],
],
```

```bash
# .env
CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=null
REDIS_CACHE_DB=1
```

---

## Implementation: Cache-Aside Pattern

### Orders Listing

```php
// app/Http/Controllers/OrderController.php
public function index(Request $request)
{
    $page = $request->get('page', 1);
    $status = $request->get('status');
    $tenantId = auth()->user()->tenant_id;

    // Cache key
    $cacheKey = "tenant:{$tenantId}:orders:page:{$page}";
    if ($status) {
        $cacheKey .= ":status:{$status}";
    }

    // Cache-aside
    $orders = Cache::remember($cacheKey, 3600, function () use ($status) {
        return Order::with('tenant')
            ->when($status, fn($q) => $q->byStatus($status))
            ->latest('created_at')
            ->paginate(50)
            ->toArray();
    });

    return response()->json($orders);
}
```

### Reservations Listing

```php
// app/Http/Controllers/ReservationController.php
public function index(Request $request)
{
    $date = $request->get('date');
    $tenantId = auth()->user()->tenant_id;

    $cacheKey = "tenant:{$tenantId}:reservations";
    if ($date) {
        $cacheKey .= ":date:{$date}";
    }

    $reservations = Cache::remember($cacheKey, 600, function () use ($date) { // 10min TTL
        return Reservation::with('tenant')
            ->when($date, fn($q) => $q->where('date', $date))
            ->active()
            ->latest('date')
            ->paginate(50)
            ->toArray();
    });

    return response()->json($reservations);
}
```

---

## Invalidation: Event Listeners (D1)

### Order Events

```php
// app/Models/Order.php
protected static function booted()
{
    static::created(function ($order) {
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

### Reservation Events

```php
// app/Models/Reservation.php
protected static function booted()
{
    static::created(function ($reservation) {
        Cache::tags(["tenant:{$reservation->tenant_id}:reservations"])->flush();
    });

    static::updated(function ($reservation) {
        Cache::tags(["tenant:{$reservation->tenant_id}:reservations"])->flush();
    });

    static::deleted(function ($reservation) {
        Cache::tags(["tenant:{$reservation->tenant_id}:reservations"])->flush();
    });
}
```

---

## TTL Strategy (D5)

| Tipo | TTL | Uso |
|------|-----|-----|
| Listing page | 1h | GET /orders, /reservations |
| Dashboard | 10min | Conteos, resúmenes |
| Detalles | 30min | GET /orders/{id} |

```php
$ttl = match(request()->path()) {
    '/orders' => 3600,
    '/dashboard' => 600,
    default => 1800,
};
```

---

## Tests

```php
class CachingTest extends TestCase
{
    public function test_orders_listing_cached() {
        // 1er hit: de BD
        $response1 = $this->getJson('/orders?page=1');
        $this->assertEquals(200, $response1->status());

        // 2do hit: desde caché
        $response2 = $this->getJson('/orders?page=1');
        $this->assertEquals(200, $response2->status());
        
        // Verificar misma data
        $this->assertEquals($response1->json(), $response2->json());
    }

    public function test_cache_invalidates_on_create() {
        // Listar (caché hit)
        $this->getJson('/orders?page=1');
        
        // Crear nueva orden
        $this->postJson('/orders', [...]);
        
        // Siguiente hit debe ser de BD (caché invalidada)
        // Verificar con query log o Cache::get()
    }
}
```

---

**Próximos**: specs/queues.md, specs/indexing.md
