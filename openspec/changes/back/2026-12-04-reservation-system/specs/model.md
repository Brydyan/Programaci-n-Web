# Spec — Modelo: Reservation

**SDD2**: 2026-12-04-reservation-system

---

## Schema SQL

```sql
CREATE TABLE reservations (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    tenant_id BIGINT UNSIGNED NOT NULL,
    customer_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULLABLE,
    phone VARCHAR(50) NULLABLE,
    date DATE NOT NULL,
    time TIME NOT NULL,
    duration INT UNSIGNED NOT NULL, -- minutos
    quantity INT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'draft', -- draft|confirmed|completed|cancelled
    notes TEXT NULLABLE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_reservations_tenant_id FOREIGN KEY (tenant_id) 
        REFERENCES tenants(id) ON DELETE CASCADE,
    
    -- Indexes (D5)
    INDEX idx_reservations_tenant_id (tenant_id),
    INDEX idx_reservations_date (date),
    INDEX idx_reservations_status (status),
    
    -- Unique: no conflictos de horarios (D2)
    UNIQUE INDEX idx_reservations_no_conflict 
        (tenant_id, date, time) 
        WHERE status IN ('draft', 'confirmed')
);
```

---

## Modelo Eloquent

```php
// app/Models/Reservation.php
namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'customer_name', 'email', 'phone',
        'date', 'time', 'duration', 'quantity',
        'status', 'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'time' => 'datetime:H:i',
        'quantity' => 'integer',
        'status' => 'string',
    ];

    public function canConfirm(): bool
    {
        return $this->status === 'draft';
    }

    public function canComplete(): bool
    {
        return $this->status === 'confirmed';
    }

    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'cancelled');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', now()->toDateString());
    }
}
```

---

## Factory

```php
// database/factories/ReservationFactory.php
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_name' => $this->faker->name(),
            'email' => $this->faker->email(),
            'phone' => $this->faker->phoneNumber(),
            'date' => $this->faker->dateTimeBetween('+1 day', '+30 days'),
            'time' => $this->faker->time('H:i'),
            'duration' => $this->faker->numberBetween(30, 240), // 30-240 min
            'quantity' => $this->faker->numberBetween(1, 10),
            'status' => 'draft',
        ];
    }

    public function confirmed(): static
    {
        return $this->state(['status' => 'confirmed']);
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }
}
```

---

**Próximos**: specs/api.md, specs/availability.md
