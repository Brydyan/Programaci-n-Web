<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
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

    public function test_index_returns_paginated_active_reservations(): void
    {
        [$tenant] = $this->makeTenantContext();
        Reservation::factory()->count(2)->create(['tenant_id' => $tenant->id, 'status' => Reservation::STATUS_DRAFT]);
        Reservation::factory()->create(['tenant_id' => $tenant->id, 'status' => Reservation::STATUS_CANCELLED]);

        $response = $this->getJson('/reservations');

        $response->assertOk()
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonCount(2, 'data');
    }

    public function test_index_caps_per_page(): void
    {
        [$tenant] = $this->makeTenantContext();
        Reservation::factory()
            ->count(101)
            ->sequence(fn ($sequence) => [
                'date' => now()->addDays(10 + $sequence->index)->toDateString(),
            ])
            ->create(['tenant_id' => $tenant->id, 'status' => Reservation::STATUS_DRAFT]);

        $response = $this->getJson('/reservations?per_page=100000');

        $response->assertOk()
            ->assertJsonPath('pagination.per_page', 100)
            ->assertJsonPath('pagination.total', 101)
            ->assertJsonCount(100, 'data');
    }

    public function test_store_creates_draft_reservation(): void
    {
        $this->makeTenantContext();
        $payload = [
            'customer_name' => 'Maria',
            'email' => 'maria@example.com',
            'phone' => '+51 999 111 222',
            'date' => now()->addDay()->toDateString(),
            'time' => '14:30',
            'duration' => 60,
            'quantity' => 2,
            'notes' => 'Ventana',
        ];

        $response = $this->postJson('/reservations', $payload);

        $response->assertCreated()
            ->assertJsonPath('customer_name', 'Maria')
            ->assertJsonPath('status', Reservation::STATUS_DRAFT);

        $this->assertDatabaseHas('reservations', [
            'customer_name' => 'Maria',
            'status' => Reservation::STATUS_DRAFT,
        ]);
    }

    public function test_store_rejects_invalid_quantity_duration_and_past_date(): void
    {
        $this->makeTenantContext();

        $response = $this->postJson('/reservations', [
            'customer_name' => 'X',
            'date' => now()->subDay()->toDateString(),
            'time' => '14:30',
            'duration' => 0,
            'quantity' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['date', 'duration', 'quantity']);
    }

    public function test_store_rejects_conflicting_slot(): void
    {
        [$tenant] = $this->makeTenantContext();
        $date = now()->addDays(2)->toDateString();
        Reservation::factory()->create([
            'tenant_id' => $tenant->id,
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
            'status' => Reservation::STATUS_CONFIRMED,
        ]);

        $response = $this->postJson('/reservations', [
            'customer_name' => 'Otro',
            'date' => $date,
            'time' => '14:45',
            'duration' => 60,
            'quantity' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['availability']);
    }

    public function test_cancelled_reservation_does_not_block_slot(): void
    {
        [$tenant] = $this->makeTenantContext();
        $date = now()->addDays(3)->toDateString();
        Reservation::factory()->cancelled()->create([
            'tenant_id' => $tenant->id,
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
        ]);

        $response = $this->postJson('/reservations', [
            'customer_name' => 'Libre',
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
            'quantity' => 1,
        ]);

        $response->assertCreated();
    }

    public function test_update_status_valid_transitions_and_invalid_transition(): void
    {
        [$tenant] = $this->makeTenantContext();
        $reservation = Reservation::factory()->create(['tenant_id' => $tenant->id, 'status' => Reservation::STATUS_DRAFT]);

        $ok = $this->putJson("/reservations/{$reservation->id}/status", ['status' => Reservation::STATUS_CONFIRMED]);
        $ok->assertOk()->assertJsonPath('status', Reservation::STATUS_CONFIRMED);

        $bad = $this->putJson("/reservations/{$reservation->id}/status", ['status' => Reservation::STATUS_DRAFT]);
        $bad->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_destroy_soft_cancels_reservation(): void
    {
        [$tenant] = $this->makeTenantContext();
        $reservation = Reservation::factory()->confirmed()->create(['tenant_id' => $tenant->id]);

        $response = $this->deleteJson("/reservations/{$reservation->id}");

        $response->assertNoContent();
        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_CANCELLED,
        ]);
    }

    public function test_destroy_rejects_completed_reservation(): void
    {
        [$tenant] = $this->makeTenantContext();
        $reservation = Reservation::factory()->completed()->create(['tenant_id' => $tenant->id]);

        $this->deleteJson("/reservations/{$reservation->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_COMPLETED,
        ]);
    }

    public function test_destroy_is_idempotent_for_cancelled_reservation(): void
    {
        [$tenant] = $this->makeTenantContext();
        $reservation = Reservation::factory()->cancelled()->create(['tenant_id' => $tenant->id]);

        $this->deleteJson("/reservations/{$reservation->id}")->assertNoContent();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_CANCELLED,
        ]);
    }

    public function test_tenant_isolation_blocks_cross_tenant_access(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $ana = User::factory()->create(['tenant_id' => $acme->id]);
        $secret = Reservation::factory()->create(['tenant_id' => $globex->id, 'customer_name' => 'Secret']);

        app(TenantManager::class)->setTenant($acme);
        $this->actingAs($ana);

        $this->getJson("/reservations/{$secret->id}")->assertNotFound();
        $this->getJson('/reservations')->assertOk()->assertDontSee('Secret');
    }

    public function test_completed_is_final_state(): void
    {
        [$tenant] = $this->makeTenantContext();
        $reservation = Reservation::factory()->completed()->create(['tenant_id' => $tenant->id]);

        $response = $this->putJson("/reservations/{$reservation->id}/status", ['status' => Reservation::STATUS_CONFIRMED]);

        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_show_returns_404_for_nonexistent_reservation(): void
    {
        $this->makeTenantContext();

        $response = $this->getJson('/reservations/999999');

        $response->assertNotFound();
    }

    public function test_index_filters_by_date_range(): void
    {
        [$tenant] = $this->makeTenantContext();
        $date1 = now()->addDay()->toDateString();
        $date2 = now()->addDays(5)->toDateString();
        $date3 = now()->addDays(10)->toDateString();

        Reservation::factory()->create(['tenant_id' => $tenant->id, 'date' => $date1]);
        Reservation::factory()->create(['tenant_id' => $tenant->id, 'date' => $date2]);
        Reservation::factory()->create(['tenant_id' => $tenant->id, 'date' => $date3]);

        $response = $this->getJson("/reservations?date_from={$date1}&date_to={$date2}");

        $response->assertOk()
            ->assertJsonPath('pagination.total', 2);
    }

    public function test_store_allows_optional_email_and_phone(): void
    {
        $this->makeTenantContext();

        $response = $this->postJson('/reservations', [
            'customer_name' => 'John Doe',
            'date' => now()->addDay()->toDateString(),
            'time' => '14:30',
            'duration' => 60,
            'quantity' => 1,
        ]);

        $response->assertCreated()
            ->assertJsonPath('customer_name', 'John Doe')
            ->assertJsonPath('email', null);
    }

    public function test_store_rejects_overlapping_request_after_first_persists(): void
    {
        $this->makeTenantContext();
        $date = now()->addDays(4)->toDateString();

        $this->postJson('/reservations', [
            'customer_name' => 'First',
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
            'quantity' => 1,
        ])->assertCreated();

        $this->postJson('/reservations', [
            'customer_name' => 'Second',
            'date' => $date,
            'time' => '14:45',
            'duration' => 60,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['availability']);

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_confirm_rejects_overlap_with_confirmed_reservation(): void
    {
        [$tenant] = $this->makeTenantContext();
        $date = now()->addDays(5)->toDateString();

        Reservation::factory()->create([
            'tenant_id' => $tenant->id,
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
            'status' => Reservation::STATUS_CONFIRMED,
        ]);

        $draft = Reservation::factory()->create([
            'tenant_id' => $tenant->id,
            'date' => $date,
            'time' => '14:45',
            'duration' => 60,
            'status' => Reservation::STATUS_DRAFT,
        ]);

        $this->putJson("/reservations/{$draft->id}/status", [
            'status' => Reservation::STATUS_CONFIRMED,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['availability']);

        $this->assertDatabaseHas('reservations', [
            'id' => $draft->id,
            'status' => Reservation::STATUS_DRAFT,
        ]);
    }

    public function test_database_rejects_duplicate_active_slot(): void
    {
        [$tenant] = $this->makeTenantContext();
        $date = now()->addDays(6)->toDateString();
        $attributes = [
            'tenant_id' => $tenant->id,
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
            'quantity' => 1,
            'status' => Reservation::STATUS_DRAFT,
        ];

        Reservation::factory()->create($attributes);

        try {
            Reservation::factory()->create($attributes);
            $this->fail('Expected a unique slot violation.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('idx_reservations_no_conflict', $exception->getMessage());
        }
    }
}
