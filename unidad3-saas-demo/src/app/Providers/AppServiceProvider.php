<?php

namespace App\Providers;

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

use App\Tenancy\TenantManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        if (app()->isLocal()) {
            DB::listen(function (QueryExecuted $query) {
                // Log::info($query->sql, [
                //     'bindings' => $query->bindings,
                //     'time_ms'  => $query->time,
                // ]);
                Log::info("[{$query->time}ms] " . $query->toRawSql());
            });
        }
    }
}
