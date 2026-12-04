# Spec — Performance: Optimizaciones de Latencia

**SDD**: 2026-12-04-pedidos-workflow  
**Versión**: 1.0  
**Responsable**: D5 (N+1 queries), D7 (Caching Fase 2)

---

## 1. Problemas de Latencia Identificados

### Problema 1: N+1 Queries en Listados
**Scenario**: `GET /orders` lista 50 pedidos
```
1 query:  SELECT * FROM orders WHERE tenant_id = 1
50 queries: SELECT * FROM tenants WHERE id = ? (para cada orden)
─────────────────────────────────────────────────
Total: 51 queries
Latencia: ~500-1000ms (dependiendo de RTO)
```

### Problema 2: Falta de Índices
```sql
-- Sin índices
SELECT * FROM orders WHERE tenant_id = 1 AND status = 'pending' ORDER BY created_at DESC
── Full table scan (si orders > 10k registros)
── Latencia: 500ms+
```

### Problema 3: Ausencia de Caching
```
Cada GET /orders consulta BD directamente
Si 100 usuarios piden listado, 100 queries iguales a BD
Desperdicio: 99 queries innecesarias
```

---

## 2. Soluciones: Fase 1 (Obligatorio)

### Solución 1: Eager Loading (D5)

**Problema**: N+1 en listado de órdenes

**Implementación**:
```php
// app/Http/Controllers/OrderController.php

public function index(Request $request)
{
    // ❌ MAL: N+1 queries
    // $orders = Order::paginate(50);

    // ✅ BIEN: Eager loading
    $orders = Order::with('tenant')  // Cargar relación en 1 query adicional
        ->latest('created_at')
        ->paginate(50);

    return response()->json($orders);
}

public function show(Order $order)
{
    // ✅ Si Order ya está cargado vía Route Model Binding, no hay query extra
    return response()->json($order->load('tenant'));
}
```

**Resultado**:
```
Antes: 51 queries (~1000ms)
Después: 2 queries (~50ms)
Mejora: 20x más rápido
```

### Solución 2: Database Indexes (D5)

**Problema**: Búsquedas sin índices = full table scan

**Implementación** (en Migration):
```sql
CREATE INDEX idx_orders_tenant_id 
    ON orders(tenant_id);

CREATE INDEX idx_orders_status 
    ON orders(status);

CREATE INDEX idx_orders_created_at 
    ON orders(created_at DESC);

-- Composite index para filtros comunes
CREATE INDEX idx_orders_tenant_status 
    ON orders(tenant_id, status, created_at DESC);
```

**Uso en queries**:
```php
// Usa composite index
Order::where('tenant_id', $tenantId)
     ->where('status', 'pending')
     ->latest('created_at')
     ->paginate(50);
// Query plan: Index Range Scan (rápido)
```

**Verificar índices en MySQL**:
```sql
SHOW INDEXES FROM orders;
-- Verificar que están presentes
```

**Resultado**:
```
Búsqueda sin índice: ~500ms (full scan 100k registros)
Búsqueda con índice: ~5ms (index range scan)
Mejora: 100x más rápido
```

### Solución 3: Select Columnas Necesarias (Optimization)

```php
// ❌ MAL: selecciona todas las columnas
Order::get();

// ✅ BIEN: selecciona solo lo necesario
Order::select('id', 'tenant_id', 'customer_name', 'quantity', 'total', 'status', 'created_at')
     ->paginate(50);
```

---

## 3. Fase 2: Caching (Opcional, D7)

### Problema: Lectura Repetida

```
100 usuarios → GET /orders en paralelo
↓
100 queries idénticas a BD
↓
Latencia: 100ms (si BD tarda 1ms cada una)
Desperdicio: 99 queries innecesarias
```

### Solución: Cache-Aside Pattern

```php
// app/Http/Controllers/OrderController.php

public function index(Request $request)
{
    $page = $request->get('page', 1);
    $status = $request->get('status');
    $tenantId = auth()->user()->tenant_id; // O del middleware

    // Generar clave de caché
    $cacheKey = "tenant:{$tenantId}:orders:page:{$page}";
    if ($status) {
        $cacheKey .= ":status:{$status}";
    }

    // Cache-aside: intentar leer del caché
    $orders = Cache::remember(
        $cacheKey,
        3600, // TTL: 1 hora
        function () use ($status) {
            return Order::when($status, function ($query) use ($status) {
                $query->byStatus($status);
            })
                ->with('tenant')
                ->latest('created_at')
                ->paginate(50)
                ->toArray(); // Serializar para caché
        }
    );

    return response()->json($orders);
}
```

**Invalidar en Mutations**:
```php
// app/Models/Order.php

protected static function booted()
{
    // Invalidar caché cuando se crea un pedido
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

**Resultado**:
```
Primera lectura: ~50ms (consulta BD, almacena en caché)
Siguientes lecturas: ~5ms (desde caché Redis)
Mejora: 10x más rápido para hits de caché
Overhead: invalidación en create/update/delete (~5ms)
```

---

## 4. Tabla de Benchmarks

| Scenario | Fase 1 (Índices + Eager Loading) | Fase 2 (+ Caching) |
|----------|-------------|-----------|
| GET /orders (1er hit) | 50ms | 50ms |
| GET /orders (caché hit) | 50ms | 5ms |
| POST /orders | 20ms | 20ms + 5ms (invalidar caché) |
| PUT /orders/{id}/status | 15ms | 15ms + 5ms (invalidar caché) |

---

## 5. Query Analysis & Optimization

### Herramientas de Análisis

```sql
-- Analizar plan de ejecución
EXPLAIN SELECT * FROM orders 
    WHERE tenant_id = 1 AND status = 'pending' 
    ORDER BY created_at DESC 
    LIMIT 50;

-- Expected output (con índices):
-- type: range
-- key: idx_orders_tenant_status
-- rows: 50
-- (muy eficiente)
```

### Laravel Debugbar

```php
// En desarrollo, habilitar:
// config/debugbar.php → 'enabled' => true

// Luego ver:
// - Total de queries
// - Tiempo de cada query
// - Query plans
// - Duplicados (N+1)
```

---

## 6. Recomendaciones de Configuración

### 6.1 — Database Connection Pool

```php
// config/database.php
'mysql' => [
    'driver' => 'mysql',
    'host' => env('DB_HOST'),
    'port' => env('DB_PORT'),
    'database' => env('DB_DATABASE'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'options' => [
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
],
```

### 6.2 — Redis para Caching (Fase 2)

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

### 6.3 — Query Logging (Desarrollo)

```php
// config/logging.php
'channels' => [
    'queries' => [
        'driver' => 'single',
        'path' => storage_path('logs/queries.log'),
        'level' => 'debug',
    ],
],

// En Controller durante desarrollo:
\DB::enableQueryLog();
// ... hacer queries ...
\Log::debug('Queries', \DB::getQueryLog());
```

---

## 7. Monitoreo en Producción

### Métricas a Rastrear

| Métrica | Target | Herramienta |
|---------|--------|-------------|
| Latencia p95 (GET /orders) | < 100ms | APM (New Relic, DataDog) |
| Latencia p95 (POST /orders) | < 50ms | APM |
| Cache hit rate | > 80% | Redis INFO |
| Queries por request | ≤ 5 | Eloquent logger |
| DB connection pool | < 50% utilizado | MySQL SHOW PROCESSLIST |

---

## 8. Checklist de Implementación

**Fase 1 (Obligatorio)**:
- [ ] Crear migration con índices (idx_tenant_id, idx_status, idx_created_at, composite)
- [ ] Implementar eager loading en OrderController@index (with('tenant'))
- [ ] Test: verificar query count ≤ 2 en listado
- [ ] Verificar latencia < 100ms en 1000 registros

**Fase 2 (Opcional)**:
- [ ] Configurar Redis connection
- [ ] Implementar Cache::remember en index()
- [ ] Invalidar caché en created/updated/deleted events
- [ ] Medir cache hit rate
- [ ] Documentar TTL strategy

---

**Próximos**: `tasks.md` (hitos), `apply-progress.md` (template builder)
