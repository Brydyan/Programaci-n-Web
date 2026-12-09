<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->supportsPartialIndexes()) {
            return;
        }

        DB::statement(
            "CREATE UNIQUE INDEX idx_reservations_no_conflict
             ON reservations (tenant_id, date, time)
             WHERE status IN ('draft', 'confirmed')"
        );
    }

    public function down(): void
    {
        if (! $this->supportsPartialIndexes()) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS idx_reservations_no_conflict');
    }

    private function supportsPartialIndexes(): bool
    {
        // MySQL has no partial indexes; the app-level lock remains the guard there.
        return in_array(DB::connection()->getDriverName(), ['pgsql', 'sqlite'], true);
    }
};
