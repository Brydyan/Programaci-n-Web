<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservations_relation_returns_only_the_tenant_reservations(): void
    {
        $acme = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $globex = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);

        $acmeReservations = Reservation::factory()->count(2)->sequence(
            fn ($sequence) => [
                'date' => now()->addDays(10 + $sequence->index)->toDateString(),
                'time' => '10:00',
            ],
        )->create(['tenant_id' => $acme->id]);

        Reservation::factory()->create([
            'tenant_id' => $globex->id,
            'date' => now()->addDays(20)->toDateString(),
            'time' => '10:00',
        ]);

        $related = $acme->reservations()->get();

        $this->assertCount(2, $related);
        $this->assertTrue($related->every(fn ($reservation) => $reservation instanceof Reservation));
        $this->assertEqualsCanonicalizing(
            $acmeReservations->pluck('id')->all(),
            $related->pluck('id')->all(),
        );
    }
}
