# Design — Sistema de Procesamiento de Pedidos y Reservas

**SDD**: 2026-12-04-pedidos-workflow  
**Decisiones**: D1-D7 (cada una con alternativa y justificación)

---

## D1 — Estructura de Entidad: Order vs OrderLine

### Decisión Tomada
Una **tabla única `orders`** con campos:
```
id, tenant_id, customer_name, quantity, total, status, created_at, updated_at
```
Sin tabla separada de `order_items`.

### Alternativa Rechazada
Modelo normalizado:
- `orders` (id, tenant_id, customer, created_at)
- `order_items` (id, order_id, product_id, quantity, price)

**Razón**: 
- El caso de uso inicial es **simple**: un pedido = un producto/cantidad/total
- Desglose de items requiere tabla adicional, FK, eager loading en queries
- Out of scope para Unidad 3
- **Si es necesario después**, migration es reversible (denormalizar a items)

### Tradeoff
- ✅ Simplicidad, menos queries
- ❌ No soporta múltiples items por pedido (escalable después)

---

## D2 — Campo Status: Enum vs String

### Decisión Tomada
Campo `status` como **VARCHAR con validación declarativa**:
```php
// En Order model
protected $casts = [
    'status' => 'string',
];

// En FormRequest
'status' => ['required', 'string', Rule::in(['pending', 'confirmed', 'shipped', 'delivered'])]
```

### Alternativa Rechazada
Usar **enum PGSQL**:
```sql
CREATE TYPE order_status AS ENUM ('pending', 'confirmed', 'shipped', 'delivered');
ALTER TABLE orders ADD COLUMN status order_status;
```

**Razón**:
- Enum PGSQL es inflexible: agregar estado requiere ALTER TYPE + migración pesada
- Laravel Enum es nativo (PHP 8.1+), pero string es más portable
- Validación en FormRequest es clara y reutilizable

### Tradeoff
- ✅ Flexible, cambios sin migración
- ❌ Responsabilidad del desarrollador de validar

---

## D3 — Transiciones de Estado (Workflow)

### Decisión Tomada
Gráfo dirigido de transiciones válidas:

```
pending ──► confirmed ──► shipped ──► delivered
   ▲                         │
   └─────────────────────────┘ (rollback solo admin)
```

Reglas:
- **pending → confirmed**: cualquiera (default al crear)
- **confirmed → shipped**: solo after payment/approval
- **shipped → delivered**: solo after receipt
- **Rollback** (cualquier → pending): solo tenant admin

Validación en UpdateOrderRequest:
```php
'status' => [
    'required',
    'string',
    function ($attribute, $value, $fail) {
        $current = Order::find($this->order)->status;
        $validTransitions = $this->validTransitions($current);
        if (!in_array($value, $validTransitions)) {
            $fail("Transición inválida: $current → $value");
        }
    }
]
```

### Alternativa Rechazada
**Cualquier transición permitida** (no validar).

**Razón**:
- Riesgo de inconsistencia (shipped → pending sin audit)
- Requisito académico: demostrar validación de reglas de negocio

### Tradeoff
- ✅ Consistencia, audit trail claro
- ❌ Lógica de validación más compleja

---

## D4 — Aislamiento Multi-Tenant

### Decisión Tomada
**Reutilizar BelongsToTenant trait existente** en modelo Order.

```php
// app/Models/Order.php
use App\Models\Concerns\BelongsToTenant;

class Order extends Model {
    use BelongsToTenant;
    // ...
}
```

Comportamiento:
- Global scope filtra automáticamente `where tenant_id = current`
- En create(), auto-asigna tenant_id del contexto
- Middleware ResolveTenant ya carga tenant de subdominio

### Alternativa Rechazada
**Validar tenant_id en controller**:
```php
public function update(Order $order) {
    if ($order->tenant_id !== auth()->user()->tenant_id) {
        abort(403);
    }
}
```

**Razón**:
- Duplica lógica (ya existe en BelongsToTenant)
- Riesgo de olvidar validación en algún endpoint
- Patrón SDD anterior (saas-pedidos-api) ya usó este aislamiento

### Tradeoff
- ✅ DRY, seguridad estructural
- ❌ Magic scope (menos visible en queries)

---

## D5 — Optimización de N+1 Queries

### Decisión Tomada

**Eager loading en listados:**
```php
// OrderController@index
public function index() {
    $orders = Order::with(['tenant', 'user'])
        ->latest('created_at')
        ->paginate(50);
    return view('orders.index', compact('orders'));
}
```

**Database indexes:**
```sql
CREATE INDEX idx_orders_tenant_id ON orders(tenant_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_created_at ON orders(created_at DESC);
```

**Composite index para filtros comunes:**
```sql
CREATE INDEX idx_orders_tenant_status ON orders(tenant_id, status, created_at DESC);
```

### Alternativa Rechazada
**Cache-aside completo** en Redis:
```php
$orders = Cache::remember(
    "tenant:{$tenantId}:orders",
    60,
    fn() => Order::get()
);
```

**Razón**:
- Overkill para listado pagina 50 items
- Invalidación compleja en multi-tenant
- Implementar eager loading first, caching después si needed

### Tradeoff
- ✅ Simple, efecto inmediato
- ❌ No cubre writes frecuentes (caché sí)

**Plan futuro (D7):**
Si latencia sigue alta, implementar cache-aside con invalidación en events.

---

## D6 — Validación de Reglas de Negocio

### Decisión Tomada

**FormRequest + Laravel Validator (declarativo):**

```php
// StoreOrderRequest.php
public function rules(): array {
    return [
        'customer_name' => ['required', 'string', 'max:255'],
        'quantity' => ['required', 'numeric', 'gt:0'], // greater than 0
        'total' => ['required', 'numeric', 'gt:0'],
        'status' => ['required', Rule::in(['pending', 'confirmed'])],
    ];
}

// UpdateOrderRequest.php
public function rules(): array {
    return [
        'status' => ['required', 'string', 'in:pending,confirmed,shipped,delivered'],
        // validación de transición en custom rule
    ];
}
```

**Respuesta en error:**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "quantity": ["The quantity must be greater than 0."],
    "total": ["The total must be greater than 0."]
  }
}
// HTTP 422
```

### Alternativa Rechazada
**Validación en modelo (via events):**
```php
// Order model
protected static function booted() {
    static::creating(function ($order) {
        if ($order->quantity <= 0) throw new Exception('...');
    });
}
```

**Razón**:
- Respuesta HTTP menos clara (500 en vez de 422)
- Lógica dispersa en modelo + controller
- FormRequest es estándar Laravel, reutilizable

### Tradeoff
- ✅ Respuesta HTTP correcta, reutilizable
- ❌ Más líneas de código

---

## D7 — Caching de Listados (Optional Phase 2)

### Decisión Tomada (Implementación Fase 2)

**Cache-aside con invalidación en eventos:**

```php
// OrderController@index
$cacheKey = "tenant:{$tenantId}:orders:page:{$page}";
$orders = Cache::remember(
    $cacheKey,
    3600, // 1 hora
    fn() => Order::with(['tenant', 'user'])->paginate(50)
);
```

**Invalidación en create/update/delete:**
```php
// Order model
protected static function booted() {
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

### Alternativa Rechazada
**Querys de lectura sin caching** (completar D1-D6, después evaluar necesidad).

**Razón**:
- Datos de pedidos no cambian muy frecuentemente
- Si performance es OK con índices + eager loading, caching es overhead
- **Implementar solo si measurements muestran latencia >200ms**

### Tradeoff
- ✅ Latencia ultra-baja (<10ms) para reads
- ❌ Overhead de invalidación, complexity en multi-tenant

**Decisión**: Marcar como Phase 2, implementar si tiempo y métricas lo justifican.

---

## Matriz de Decisiones

| D | Tema | Decisión | Alt Rechazada | Tradeoff |
|---|------|----------|---------------|----------|
| D1 | Estructura | Order única tabla | Order + OrderItems | Simple vs extensible |
| D2 | Status | String + validación | Enum PGSQL | Flexible vs type-safe |
| D3 | Workflow | Gráfo dirigido | Libre | Consistencia vs libertad |
| D4 | Multi-tenant | BelongsToTenant trait | Validar en controller | DRY vs visible |
| D5 | N+1 | Eager loading + índices | Cache-aside | Rápido vs caché |
| D6 | Validación | FormRequest | Eventos modelo | Clara vs dispersa |
| D7 | Cache | Phase 2 optional | Cache desde inicio | Control vs overhead |

---

## Verificación de Decisiones

Cada decisión será validada en `/03-verify-sdd`:

✅ D1 — Tabla `orders` creada sin `order_items`  
✅ D2 — Campo `status` VARCHAR; validación Rule::in()  
✅ D3 — Transición invalid = 422; válida = 200  
✅ D4 — Order usa BelongsToTenant; tenant_id auto-filtrado  
✅ D5 — Índices presentes; with(['tenant', 'user']) en index()  
✅ D6 — FormRequest retorna 422 en violación  
✅ D7 — (Marked for Phase 2; skip en Verify si no implementado)

---

**Próximos**: Leer `specs/model.md`, `specs/api.md`, `specs/performance.md`
