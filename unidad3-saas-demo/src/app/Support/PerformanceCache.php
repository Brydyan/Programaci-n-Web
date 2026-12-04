<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class PerformanceCache
{
    public const ORDERS_TTL = 3600;
    public const RESERVATIONS_TTL = 600;
    public const DETAIL_TTL = 1800;

    public static function listingStore()
    {
        $default = config('cache.default');
        $driver = config("cache.stores.{$default}.driver", $default);

        if (in_array($driver, ['redis', 'memcached'], true)) {
            return Cache::store($default);
        }

        return Cache::store('array');
    }

    public static function orderIndexKey(int $tenantId, int $page, int $perPage, ?string $status): string
    {
        $statusPart = $status !== null && $status !== '' ? $status : 'all';

        return "tenant:{$tenantId}:orders:page:{$page}:per_page:{$perPage}:status:{$statusPart}";
    }

    public static function reservationIndexKey(int $tenantId, int $page, int $perPage, ?string $status, ?string $dateFrom, ?string $dateTo): string
    {
        $statusPart = $status ?: 'all';
        $fromPart = $dateFrom ?: 'any';
        $toPart = $dateTo ?: 'any';

        return "tenant:{$tenantId}:reservations:page:{$page}:per_page:{$perPage}:status:{$statusPart}:from:{$fromPart}:to:{$toPart}";
    }

    public static function flushTenantOrders(int $tenantId): void
    {
        static::listingStore()->tags(["tenant:{$tenantId}:orders"])->flush();
    }

    public static function flushTenantReservations(int $tenantId): void
    {
        static::listingStore()->tags(["tenant:{$tenantId}:reservations"])->flush();
    }
}
