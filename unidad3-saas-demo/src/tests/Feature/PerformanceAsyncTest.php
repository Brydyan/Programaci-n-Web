<?php

namespace Tests\Feature;

use App\Jobs\GenerateReport;
use App\Jobs\SendConfirmationEmail;
use App\Jobs\SendReservationConfirmation;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PerformanceCache;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceAsyncTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenantContext(string $slug = 'acme'): array
    {
        $tenant = Tenant::create(['name' => ucfirst($slug), 'slug' => $slug]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);

        return [$tenant, $user];
    }

    public function test_orders_index_uses_cache_on_second_hit(): void
    {
        [$tenant] = $this->makeTenantContext();
        Order::factory()->count(2)->create(['tenant_id' => $tenant->id]);

        config(['cache.default' => 'array']);
        Cache::flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/orders?page=1&per_page=50')->assertOk();
        $firstCount = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/orders?page=1&per_page=50')->assertOk();
        $secondCount = count(DB::getQueryLog());

        $this->assertGreaterThan(0, $firstCount);
        $this->assertSame(0, $secondCount);
    }

    public function test_order_create_invalidates_listing_cache(): void
    {
        [$tenant] = $this->makeTenantContext();
        config(['cache.default' => 'array']);
        Cache::flush();

        $this->getJson('/orders?page=1&per_page=50')->assertOk();
        $key = PerformanceCache::orderIndexKey($tenant->id, 1, 50, null);
        $this->assertTrue(Cache::store('array')->tags(["tenant:{$tenant->id}:orders"])->get($key) !== null);

        Order::factory()->create(['tenant_id' => $tenant->id]);
        $this->assertNull(Cache::store('array')->tags(["tenant:{$tenant->id}:orders"])->get($key));
    }

    public function test_order_store_dispatches_confirmation_job(): void
    {
        $this->makeTenantContext();
        Bus::fake();

        $this->postJson('/orders', [
            'customer_name' => 'John Doe',
            'quantity' => 2,
            'total' => 100.00,
        ])->assertCreated();

        Bus::assertDispatched(SendConfirmationEmail::class);
    }

    public function test_reservation_confirmation_dispatches_job_on_confirmed_status(): void
    {
        [$tenant] = $this->makeTenantContext();
        $reservation = Reservation::factory()->draft()->create(['tenant_id' => $tenant->id]);
        Bus::fake();

        $this->putJson("/reservations/{$reservation->id}/status", ['status' => Reservation::STATUS_CONFIRMED])
            ->assertOk();

        Bus::assertDispatched(SendReservationConfirmation::class);
    }

    public function test_generate_report_job_writes_file(): void
    {
        [$tenant] = $this->makeTenantContext();
        Order::factory()->count(2)->create(['tenant_id' => $tenant->id]);

        $job = new GenerateReport($tenant->id, 'orders');
        $job->handle();

        $files = \Illuminate\Support\Facades\Storage::disk('local')->files('reports');
        $this->assertNotEmpty($files);
    }

    public function test_orders_index_query_count_is_bounded(): void
    {
        [$tenant] = $this->makeTenantContext();
        Order::factory()->count(5)->create(['tenant_id' => $tenant->id]);
        config(['cache.default' => 'array']);
        Cache::flush();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/orders?page=1&per_page=50')->assertOk();
        $queries = DB::getQueryLog();

        $this->assertLessThanOrEqual(3, count($queries));
    }
}
