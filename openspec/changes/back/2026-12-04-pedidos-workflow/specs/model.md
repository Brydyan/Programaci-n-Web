# Spec — Modelo de Datos: Order

**SDD**: 2026-12-04-pedidos-workflow  
**Versión**: 1.0  
**Responsable**: Decision D1, D4

---

## 1. Schema SQL

### Tabla `orders`

```sql
CREATE TABLE orders (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'pending', -- pending|confirmed|shipped|delivered
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign keys
    CONSTRAINT fk_orders_tenant_id FOREIGN KEY (tenant_id) 
        REFERENCES tenants(id) ON DELETE CASCADE,
    
    -- Indexes (D5 — Performance)
    INDEX idx_orders_tenant_id (tenant_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_created_at (created_at DESC),
    INDEX idx_orders_tenant_status (tenant_id, status, created_at DESC)
);
```

### Validaciones en Nivel DB

| Campo | Tipo | Nulo | Default | Constraint |
|-------|------|------|---------|------------|
| id | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PRIMARY KEY |
| tenant_id | BIGINT UNSIGNED | NO | — | FK → tenants(id) |
| customer_name | VARCHAR(255) | NO | — | — |
| quantity | INT UNSIGNED | NO | — | > 0 (garantizado por UNSIGNED) |
| total | DECIMAL(10, 2) | NO | — | > 0 (validación en app) |
| status | VARCHAR(50) | NO | pending | CHECK (en app via validation) |
| created_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | — |
| updated_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | — |

---

## 2. Modelo Eloquent

### Archivo: `app/Models/Order.php`

```php
<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    // D4 — Aislamiento multi-tenant automático
    use BelongsToTenant;

    protected $fillable = [
        'customer_name',
        'quantity',
        'total',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'total' => 'decimal:2',
        'status' => 'string', // D2 — varchar, no enum
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // D1 — Relación a Tenant (aunque BelongsToTenant ya lo proporciona)
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    // Status helper (D3 — Validación de transiciones)
    public function canTransitionTo(string $newStatus): bool
    {
        $validTransitions = [
            'pending' => ['confirmed'],
            'confirmed' => ['shipped'],
            'shipped' => ['delivered'],
            'delivered' => [], // estado final
        ];

        return in_array($newStatus, $validTransitions[$this->status] ?? []);
    }

    // Helper: obtener órdenes por estado
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    // Helper: órdenes recientes
    public function scopeRecent($query)
    {
        return $query->latest('created_at');
    }
}
```

---

## 3. Relaciones

### Order → Tenant (many-to-one)
```
Tenant {id: 1, slug: 'acme'} 
  ↑
  └── Orders (tenant_id: 1)
      ├── id: 1
      ├── id: 2
      └── id: 3
```

**En modelo:**
```php
Order::with('tenant')->get();
// Eager load para evitar N+1 (D5)
```

---

## 4. Validaciones en Modelo (Opcionales, primarias en FormRequest)

```php
class Order extends Model
{
    // Validaciones de negocio en boot() si es necesario
    protected static function booted()
    {
        static::creating(function ($order) {
            // Validación de reglas de negocio (alternativa a FormRequest)
            // En este SDD, delegado a FormRequest (D6)
        });
    }
}
```

---

## 5. Eventos (Fase 2 — D7: Caching)

```php
protected static function booted()
{
    // Fase 2: invalidar caché en create/update/delete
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

---

## 6. Migraciones

### Archivo: `database/migrations/YYYY_MM_DD_HHmmss_create_orders_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')
                ->constrained('tenants')
                ->cascadeOnDelete();
            $table->string('customer_name');
            $table->unsignedInteger('quantity');
            $table->decimal('total', 10, 2);
            $table->string('status')->default('pending');
            $table->timestamps();

            // Indexes (D5)
            $table->index('tenant_id');
            $table->index('status');
            $table->index('created_at');
            $table->index(['tenant_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
```

---

## 7. Factory (para tests y seeding)

### Archivo: `database/factories/OrderFactory.php`

```php
<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_name' => $this->faker->name(),
            'quantity' => $this->faker->numberBetween(1, 100),
            'total' => $this->faker->randomFloat(2, 10, 1000),
            'status' => $this->faker->randomElement(['pending', 'confirmed', 'shipped', 'delivered']),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'pending']);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => 'confirmed']);
    }
}
```

---

## 8. Resumen de Cambios de BD

| Acción | Archivo | Notas |
|--------|---------|-------|
| Crear tabla | migration `create_orders_table.php` | Incluye indexes (D5) |
| Crear modelo | `app/Models/Order.php` | Usa BelongsToTenant (D4) |
| Crear factory | `database/factories/OrderFactory.php` | Para tests |

---

**Próximos**: `specs/api.md` (endpoints CRUD), `specs/workflow.md` (transiciones)
