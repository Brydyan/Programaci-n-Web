<?php

namespace Tests\Feature;

use App\Jobs\GenerateReport;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantContextTest extends TestCase
{
    use RefreshDatabase;

    private function tenantWithUser(string $name = 'Acme', string $slug = 'acme'): array
    {
        $tenant = Tenant::create(['name' => $name, 'slug' => $slug]);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        return [$tenant, $user];
    }

    public function test_central_domain_json_data_routes_are_blocked_without_tenant_context(): void
    {
        [$tenant, $user] = $this->tenantWithUser();
        Order::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAs($user);

        foreach (['/orders', '/reservations', '/projects', '/contacts'] as $uri) {
            $this->getJson($uri)->assertStatus(400);
        }
    }

    public function test_central_domain_html_data_routes_redirect_to_tenant_subdomain(): void
    {
        [, $user] = $this->tenantWithUser();

        $this->actingAs($user)
            ->get('/orders')
            ->assertRedirect('http://acme.localhost/orders');

        $this->actingAs($user)
            ->get('/reservations?status=pending')
            ->assertRedirect('http://acme.localhost/reservations?status=pending');
    }

    public function test_central_domain_html_data_route_returns_404_for_user_without_tenant(): void
    {
        $user = User::factory()->create(['tenant_id' => null]);

        $this->actingAs($user)->get('/orders')->assertNotFound();
    }

    public function test_subdomain_requests_remain_isolated(): void
    {
        [$acme, $ana] = $this->tenantWithUser('Acme', 'acme');
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);

        Order::factory()->create(['tenant_id' => $acme->id, 'customer_name' => 'Visible']);
        $secret = Order::factory()->create(['tenant_id' => $globex->id, 'customer_name' => 'Secret']);

        $this->actingAs($ana)
            ->getJson('http://acme.localhost/orders')
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertDontSee('Secret');

        $this->actingAs($ana)
            ->getJson("http://acme.localhost/orders/{$secret->id}")
            ->assertNotFound();
    }

    public function test_queue_job_without_tenant_context_queries_by_explicit_tenant_id(): void
    {
        [$tenant] = $this->tenantWithUser();
        Order::factory()->count(2)->create(['tenant_id' => $tenant->id]);

        Storage::fake('local');

        (new GenerateReport($tenant->id, 'orders'))->handle();

        $this->assertNotEmpty(Storage::disk('local')->files('reports'));
    }
}
