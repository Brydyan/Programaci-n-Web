<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aislamiento por tenant: filtra todas las consultas por el tenant
 * del contexto y asigna tenant_id automáticamente al crear registros.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query): void {
            $id = app(TenantManager::class)->id();

            if ($id !== null) {
                $query->where($query->getModel()->getTable().'.tenant_id', $id);

                return;
            }

            // Fail closed on HTTP requests without tenant context. Console/queue
            // jobs may query without a manager when they filter by tenant_id.
            if (! app()->runningInConsole()) {
                $query->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model): void {
            if (! $model->tenant_id && ($id = app(TenantManager::class)->id())) {
                $model->tenant_id = $id;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
