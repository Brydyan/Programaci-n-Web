# Spec — Indexing & Query Optimization

**SDD3**: 2026-12-04-performance-async  
**Responsable**: D4 (Eager loading)

---

## Index Strategy

### Orders Tabla

```sql
-- Índices de SDD1
CREATE INDEX idx_orders_tenant_id ON orders(tenant_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_created_at ON orders(created_at DESC);
CREATE INDEX idx_orders_tenant_status ON orders(tenant_id, status, created_at DESC);
```

**Uso**:
```php
// Usa composite index
Order::where('tenant_id', 1)
     ->where('status', 'confirmed')
     ->latest('created_at')
     ->paginate(50);
// Query plan: Index Range Scan (rápido)
```

---

### Reservations Tabla

```sql
-- Índices de SDD2 + ODD-003
CREATE INDEX idx_reservations_tenant_id ON reservations(tenant_id);
CREATE INDEX idx_reservations_date ON reservations(date);
CREATE INDEX idx_reservations_status ON reservations(status);
CREATE INDEX idx_reservations_conflict_lookup
    ON reservations(tenant_id, date, time, status);
CREATE UNIQUE INDEX idx_reservations_no_conflict
    ON reservations(tenant_id, date, time)
    WHERE status IN ('draft', 'confirmed');
```

**Cobertura de conflictos**:
- `idx_reservations_no_conflict` rechaza colisiones exactas de inicio (`tenant_id`, `date`, `time`) para reservas `draft`/`confirmed`.
- Los solapamientos parciales (ej. 14:30–15:30 vs 14:45–15:45) no se pueden expresar con un índice; los serializa el lock `FOR UPDATE` sobre la fila del tenant dentro de la transacción de `store` y de la confirmación (`updateStatus`).
- `CheckReservationAvailability` se ejecuta dentro de esa transacción, antes del `insert`/`update`.
- MySQL no soporta índices parciales; ahí el lock de aplicación sigue siendo la defensa.

---

## Eager Loading Pattern (D4)

### Scope Reutilizable

```php
// app/Models/Traits/WithRelations.php
trait WithRelations
{
    public function scopeWithRelations($query)
    {
        return $query->with(['tenant']); // + otras según modelo
    }
}

// app/Models/Order.php
class Order extends Model
{
    use WithRelations;
}

// app/Models/Reservation.php
class Reservation extends Model
{
    use WithRelations;
}
```

### Controllers (Siempre usar)

```php
// NUNCA:
Order::paginate(50); // N+1: 1 + 50 queries

// SIEMPRE:
Order::withRelations()->paginate(50); // 2 queries
Reservation::withRelations()->paginate(50); // 2 queries
```

---

## Query Analysis

### EXPLAIN Query Plan

```sql
-- Sin índice
EXPLAIN SELECT * FROM orders 
    WHERE tenant_id = 1 AND status = 'confirmed' 
    ORDER BY created_at DESC LIMIT 50;

-- Expected output (SIN índice):
-- type: ALL
-- rows: 100000  (full scan)
-- ❌ Lento

-- Con índice composite
-- type: range
-- key: idx_orders_tenant_status
-- rows: 50  (index range scan)
-- ✅ Rápido
```

---

## Benchmarks

| Scenario | Sin Índices | Con Índices | Mejora |
|----------|-----------|-----------|--------|
| GET /orders (1000 registros) | 500ms | 10ms | 50x |
| GET /orders (100k registros) | 2000ms | 10ms | 200x |
| N+1 fix (lazy vs eager) | 1000ms (51 queries) | 50ms (2 queries) | 20x |

---

## Verification Checklist

```bash
# Verificar índices presentes
mysql> SHOW INDEXES FROM orders;
-- idx_orders_tenant_id ✓
-- idx_orders_status ✓
-- idx_orders_created_at ✓
-- idx_orders_tenant_status ✓

psql> \d reservations
-- idx_reservations_tenant_id ✓
-- idx_reservations_date ✓
-- idx_reservations_status ✓
-- idx_reservations_conflict_lookup ✓
-- idx_reservations_no_conflict ✓ (unique partial)
```

---

## Tools

### Laravel Debugbar (Desarrollo)

```php
// config/debugbar.php
'enabled' => env('DEBUG_MODE', false),

// En controller: ver query count
// En response: pestañas de Debugbar
```

### MySQL Slow Query Log

```bash
# /etc/mysql/mysql.conf.d/mysqld.cnf
slow-query-log = 1
slow-query-log-file = /var/log/mysql/slow.log
long-query-time = 1  # queries > 1 segundo

# Monitor
tail -f /var/log/mysql/slow.log
```

---

**Próximos**: tasks.md, apply-progress.md
