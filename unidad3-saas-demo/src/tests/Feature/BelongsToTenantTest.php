<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionProperty;
use Tests\TestCase;

class BelongsToTenantTest extends TestCase
{
    use RefreshDatabase;

    public function test_queries_are_scoped_to_current_tenant(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        Order::factory()->create(['tenant_id' => $acme->id, 'customer_name' => 'Acme order']);
        Order::factory()->create(['tenant_id' => $globex->id, 'customer_name' => 'Globex order']);

        app(TenantManager::class)->setTenant($acme);

        $this->assertSame(1, Order::count());
        $this->assertSame('Acme order', Order::first()->customer_name);
    }

    public function test_without_tenant_context_http_queries_fail_closed(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        Order::factory()->create(['tenant_id' => $tenant->id]);

        // The trait only fail-closes outside console; emulate an HTTP request.
        $consoleFlag = new ReflectionProperty($this->app, 'isRunningInConsole');
        $consoleFlag->setValue($this->app, false);

        try {
            $this->assertSame(0, Order::count());
        } finally {
            $consoleFlag->setValue($this->app, true);
        }
    }

    public function test_creating_assigns_current_tenant_id(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        app(TenantManager::class)->setTenant($tenant);

        $order = Order::factory()->create(['tenant_id' => null]);

        $this->assertSame($tenant->id, $order->tenant_id);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'tenant_id' => $tenant->id]);
    }
}
