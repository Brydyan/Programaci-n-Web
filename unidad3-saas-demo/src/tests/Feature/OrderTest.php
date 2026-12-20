<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenantContext(): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);

        return [$tenant, $user];
    }

    public function test_index_returns_paginated_orders(): void
    {
        [$tenant] = $this->makeTenantContext();
        Order::factory()->count(3)->create(['tenant_id' => $tenant->id]);

        $response = $this->getJson('/orders');

        $response->assertOk()
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonCount(3, 'data');
    }

    public function test_index_caps_per_page(): void
    {
        [$tenant] = $this->makeTenantContext();
        Order::factory()->count(101)->create(['tenant_id' => $tenant->id]);

        $response = $this->getJson('/orders?per_page=100000');

        $response->assertOk()
            ->assertJsonPath('pagination.per_page', 100)
            ->assertJsonPath('pagination.total', 101)
            ->assertJsonCount(100, 'data');
    }

    public function test_index_filters_by_status(): void
    {
        [$tenant] = $this->makeTenantContext();
        Order::factory()->pending()->create(['tenant_id' => $tenant->id, 'customer_name' => 'Pending One']);
        Order::factory()->confirmed()->create(['tenant_id' => $tenant->id, 'customer_name' => 'Confirmed One']);

        $response = $this->getJson('/orders?status=pending');

        $response->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('data.0.customer_name', 'Pending One');
    }

    public function test_show_returns_order(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->create(['tenant_id' => $tenant->id]);

        $this->getJson("/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('id', $order->id);
    }

    public function test_store_creates_order(): void
    {
        $this->makeTenantContext();

        $response = $this->postJson('/orders', [
            'customer_name' => 'Carlos López',
            'quantity' => 10,
            'total' => 500.00,
            'status' => Order::STATUS_PENDING,
        ]);

        $response->assertCreated()
            ->assertJsonPath('customer_name', 'Carlos López')
            ->assertJsonPath('status', Order::STATUS_PENDING);

        $this->assertDatabaseHas('orders', ['customer_name' => 'Carlos López', 'status' => Order::STATUS_PENDING]);
    }

    public function test_store_validates_quantity_and_total(): void
    {
        $this->makeTenantContext();

        $this->postJson('/orders', [
            'customer_name' => 'Bad',
            'quantity' => 0,
            'total' => 0,
            'status' => Order::STATUS_PENDING,
        ])->assertStatus(422)->assertJsonValidationErrors(['quantity', 'total']);
    }

    public function test_update_status_valid_transition(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->pending()->create(['tenant_id' => $tenant->id]);

        $this->putJson("/orders/{$order->id}/status", ['status' => Order::STATUS_CONFIRMED])
            ->assertOk()
            ->assertJsonPath('status', Order::STATUS_CONFIRMED);
    }

    public function test_update_status_rejects_invalid_transition(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->pending()->create(['tenant_id' => $tenant->id]);

        $this->putJson("/orders/{$order->id}/status", ['status' => Order::STATUS_SHIPPED])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => Order::STATUS_PENDING]);
    }

    public function test_destroy_deletes_order(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->create(['tenant_id' => $tenant->id]);

        $this->deleteJson("/orders/{$order->id}")->assertNoContent();
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_tenant_isolation_blocks_cross_tenant_access(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $ana = User::factory()->create(['tenant_id' => $acme->id]);
        $secret = Order::factory()->create(['tenant_id' => $globex->id, 'customer_name' => 'Secret']);

        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);

        $this->getJson("/orders/{$secret->id}")->assertNotFound();
        $this->getJson('/orders')->assertOk()->assertDontSee('Secret');
    }

    public function test_delivered_is_final(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->delivered()->create(['tenant_id' => $tenant->id]);

        $this->putJson("/orders/{$order->id}/status", ['status' => Order::STATUS_PENDING])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_destroy_rejects_shipped_order(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->shipped()->create(['tenant_id' => $tenant->id]);

        $this->deleteJson("/orders/{$order->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_destroy_rejects_delivered_order(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->delivered()->create(['tenant_id' => $tenant->id]);

        $this->deleteJson("/orders/{$order->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_destroy_allows_confirmed_order(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->confirmed()->create(['tenant_id' => $tenant->id]);

        $this->deleteJson("/orders/{$order->id}")->assertNoContent();

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_full_status_flow_pending_to_delivered(): void
    {
        [$tenant] = $this->makeTenantContext();
        $order = Order::factory()->pending()->create(['tenant_id' => $tenant->id]);

        foreach ([Order::STATUS_CONFIRMED, Order::STATUS_SHIPPED, Order::STATUS_DELIVERED] as $status) {
            $this->putJson("/orders/{$order->id}/status", ['status' => $status])
                ->assertOk()
                ->assertJsonPath('status', $status);
        }
    }
}
