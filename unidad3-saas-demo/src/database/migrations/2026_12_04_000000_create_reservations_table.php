<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('email')->nullable();
            $table->string('phone', 50)->nullable();
            $table->date('date');
            $table->time('time');
            $table->unsignedInteger('duration');
            $table->unsignedInteger('quantity');
            $table->string('status', 50)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('date');
            $table->index('status');
            $table->index(['tenant_id', 'date', 'time', 'status'], 'idx_reservations_conflict_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
