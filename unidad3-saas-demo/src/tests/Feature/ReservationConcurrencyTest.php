<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Rules\CheckReservationAvailability;
use App\Tenancy\TenantManager;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDefaultConnection() !== 'pgsql') {
            $this->markTestSkipped('Requires PostgreSQL — SQLite :memory: cannot share schema between connections.');
        }

        config([
            'database.connections.pgsql_second' => config('database.connections.pgsql'),
        ]);

        DB::purge('pgsql_second');
    }

    protected function tearDown(): void
    {
        DB::purge('pgsql_second');
        $this->truncateDatabaseTables();

        parent::tearDown();
    }

    public function test_overlapping_writes_serialize_and_only_one_slot_persists(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        app(TenantManager::class)->setTenant($tenant);
        $this->actingAs($user);

        $date = now()->addDay()->toDateString();
        $first = DB::connection();
        $second = DB::connection('pgsql_second');

        // Request 1: lock the tenant, verify the slot, insert and hold.
        $first->beginTransaction();
        $first->table('tenants')->where('id', $tenant->id)->lockForUpdate()->first();
        $this->assertFalse($this->activeSlotExists($first, $tenant->id, $date, '14:30'));

        $first->table('reservations')->insert([
            'tenant_id' => $tenant->id,
            'customer_name' => 'First',
            'date' => $date,
            'time' => '14:30',
            'duration' => 60,
            'quantity' => 1,
            'status' => Reservation::STATUS_DRAFT,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Request 2: it cannot acquire the same tenant lock while request 1 is open.
        $second->statement("SET lock_timeout = '300ms'");
        $second->beginTransaction();
        $blocked = false;

        try {
            $second->table('tenants')->where('id', $tenant->id)->lockForUpdate()->first();
        } catch (QueryException $exception) {
            $blocked = true;
            $this->assertStringContainsString('55P03', $exception->getMessage());
        } finally {
            if ($second->transactionLevel() > 0) {
                $second->rollBack();
            }
        }

        $this->assertTrue($blocked, 'The second writer must wait for the tenant lock.');
        $first->commit();

        // Once unblocked, the second request sees the committed slot and rejects.
        $this->assertTrue($this->activeSlotExists($second, $tenant->id, $date, '14:30'));

        $message = null;
        (new CheckReservationAvailability())->validate(
            'availability',
            [
                'date' => $date,
                'time' => '14:45',
                'duration' => 60,
                'tenant_id' => $tenant->id,
            ],
            function (string $failMessage) use (&$message): void {
                $message = $failMessage;
            },
        );

        $this->assertNotNull($message);
        $this->assertSame(1, Reservation::query()->count());
    }

    private function activeSlotExists($connection, int $tenantId, string $date, string $time): bool
    {
        return $connection->table('reservations')
            ->where('tenant_id', $tenantId)
            ->where('date', $date)
            ->where('time', $time)
            ->whereIn('status', [Reservation::STATUS_DRAFT, Reservation::STATUS_CONFIRMED])
            ->exists();
    }
}
