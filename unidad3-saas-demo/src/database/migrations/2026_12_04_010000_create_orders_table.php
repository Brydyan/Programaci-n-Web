<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('customer_name');
            $table->unsignedInteger('quantity');
            $table->decimal('total', 10, 2);
            $table->string('status', 50)->default('pending');
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('status');
            $table->index('created_at');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_orders_tenant_status_created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
