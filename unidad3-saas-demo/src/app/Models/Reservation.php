<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Traits\WithRelations;
use App\Support\PerformanceCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use WithRelations;

    protected static function booted(): void
    {
        static::created(function (Reservation $reservation): void {
            PerformanceCache::flushTenantReservations((int) $reservation->tenant_id);
        });

        static::updated(function (Reservation $reservation): void {
            PerformanceCache::flushTenantReservations((int) $reservation->tenant_id);
        });

        static::deleted(function (Reservation $reservation): void {
            PerformanceCache::flushTenantReservations((int) $reservation->tenant_id);
        });
    }

    protected $fillable = [
        'customer_name',
        'email',
        'phone',
        'date',
        'time',
        'duration',
        'quantity',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'duration' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public const STATUS_DRAFT = 'draft';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public function canTransitionTo(string $newStatus): bool
    {
        $transitions = [
            self::STATUS_DRAFT => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED],
            self::STATUS_CONFIRMED => [self::STATUS_COMPLETED, self::STATUS_CANCELLED],
            self::STATUS_COMPLETED => [],
            self::STATUS_CANCELLED => [],
        ];

        return in_array($newStatus, $transitions[$this->status] ?? [], true);
    }

    public function cancel(): void
    {
        $this->update(['status' => self::STATUS_CANCELLED]);
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', self::STATUS_CANCELLED);
    }

    public function scopeUpcoming($query)
    {
        return $query->whereDate('date', '>=', now()->toDateString());
    }
}
