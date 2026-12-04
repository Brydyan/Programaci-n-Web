<?php

namespace App\Providers;

use App\Listeners\LogFailedJob;
use App\Tenancy\TenantManager;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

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
        Event::listen(JobFailed::class, LogFailedJob::class);

        if (app()->isLocal()) {
            DB::listen(function (QueryExecuted $query) {
                Log::info("[{$query->time}ms] ".$query->toRawSql());
            });
        }
    }
}
