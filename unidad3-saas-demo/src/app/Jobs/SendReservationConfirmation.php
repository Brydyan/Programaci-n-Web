<?php

namespace App\Jobs;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendReservationConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [1, 10, 60];

    public function __construct(public Reservation $reservation)
    {
    }

    public function handle(): void
    {
        Log::info('Reservation confirmation job processed', [
            'reservation_id' => $this->reservation->id,
            'tenant_id' => $this->reservation->tenant_id,
            'status' => $this->reservation->status,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('Reservation confirmation job permanently failed', [
            'reservation_id' => $this->reservation->id ?? null,
            'exception' => $exception->getMessage(),
        ]);
    }
}
