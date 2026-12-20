<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Traits\WithRelations;
use App\Support\PerformanceCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use WithRelations;

    protected static function booted(): void
    {
        static::created(function (Order $order): void {
            PerformanceCache::flushTenantOrders((int) $order->tenant_id);
        });

        static::updated(function (Order $order): void {
            PerformanceCache::flushTenantOrders((int) $order->tenant_id);
        });

        static::deleted(function (Order $order): void {
            PerformanceCache::flushTenantOrders((int) $order->tenant_id);
        });
    }

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_SHIPPED = 'shipped';
    public const STATUS_DELIVERED = 'delivered';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_CONFIRMED,
        self::STATUS_SHIPPED,
        self::STATUS_DELIVERED,
    ];

    protected $fillable = [
        'customer_name',
        'quantity',
        'total',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'total' => 'decimal:2',
            'status' => 'string',
        ];
    }

    public function canTransitionTo(string $newStatus): bool
    {
        $validTransitions = [
            self::STATUS_PENDING => [self::STATUS_CONFIRMED],
            self::STATUS_CONFIRMED => [self::STATUS_SHIPPED],
            self::STATUS_SHIPPED => [self::STATUS_DELIVERED],
            self::STATUS_DELIVERED => [],
        ];

        return in_array($newStatus, $validTransitions[$this->status] ?? [], true);
    }

    /**
     * An order can be removed only before it leaves the warehouse.
     * shipped/delivered are final states: deleting them would erase history.
     */
    public function isCancellable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeRecent($query)
    {
        return $query->latest('created_at');
    }
}
