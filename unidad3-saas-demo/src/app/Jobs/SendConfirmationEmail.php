<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendConfirmationEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [1, 10, 60];

    public function __construct(public Order $order)
    {
    }

    public function handle(): void
    {
        Log::info('Order confirmation job processed', [
            'order_id' => $this->order->id,
            'tenant_id' => $this->order->tenant_id,
            'status' => $this->order->status,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('Order confirmation job permanently failed', [
            'order_id' => $this->order->id ?? null,
            'exception' => $exception->getMessage(),
        ]);
    }
}
