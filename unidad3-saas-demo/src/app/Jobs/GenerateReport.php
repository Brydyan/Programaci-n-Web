<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $tenantId, public string $type)
    {
    }

    public function handle(): void
    {
        $data = match ($this->type) {
            'orders' => Order::query()->where('tenant_id', $this->tenantId)->get()->toArray(),
            'reservations' => Reservation::query()->where('tenant_id', $this->tenantId)->get()->toArray(),
            default => throw new \InvalidArgumentException("Unsupported report type: {$this->type}"),
        };

        $fileName = sprintf('reports/report-%s-%d-%s.json', $this->type, $this->tenantId, now()->format('Y-m-d-His'));
        Storage::disk('local')->put($fileName, json_encode([
            'tenant_id' => $this->tenantId,
            'type' => $this->type,
            'generated_at' => now()->toIso8601String(),
            'count' => count($data),
            'data' => $data,
        ], JSON_PRETTY_PRINT));

        Log::info('Report generated', ['file' => $fileName, 'tenant_id' => $this->tenantId, 'type' => $this->type]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('Report generation job failed', [
            'tenant_id' => $this->tenantId,
            'type' => $this->type,
            'exception' => $exception->getMessage(),
        ]);
    }
}
