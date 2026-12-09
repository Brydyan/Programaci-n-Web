<?php

namespace App\Rules;

use App\Models\Reservation;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

class CheckReservationAvailability implements ValidationRule
{
    public function __construct(private ?int $excludeId = null)
    {
    }

    /**
     * Validar disponibilidad de horario (D2: mitigación de portabilidad).
     *
     * Debe invocarse dentro de la transacción que bloquea el tenant
     * (`lockForUpdate`), antes del insert/confirm. El índice único parcial
     * cubre colisiones exactas de inicio; el lock cubre solapamientos
     * parciales que un índice no puede expresar.
     * Lógica de solapamiento: start < existingEnd && end > existingStart.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        $date = $value['date'] ?? null;
        $time = $value['time'] ?? null;
        $duration = $value['duration'] ?? null;
        $tenantId = $value['tenant_id'] ?? null;

        if (! $date || ! $time || ! $duration || ! $tenantId) {
            return;
        }

        try {
            $start = Carbon::createFromFormat('Y-m-d H:i', $date.' '.$this->normalizeTime($time));
        } catch (\Throwable) {
            return;
        }

        $end = $start->copy()->addMinutes((int) $duration);

        $conflict = Reservation::query()
            ->where('tenant_id', $tenantId)
            ->where('date', $date)
            ->whereNotIn('status', [Reservation::STATUS_CANCELLED, Reservation::STATUS_COMPLETED])
            ->when($this->excludeId, fn ($q) => $q->where('id', '!=', $this->excludeId))
            ->get(['id', 'date', 'time', 'duration'])
            ->contains(function (Reservation $reservation) use ($start, $end): bool {
                $existingStart = Carbon::createFromFormat('Y-m-d H:i:s', $reservation->date->format('Y-m-d').' '.$this->normalizeTime((string) $reservation->time, true));
                $existingEnd = $existingStart->copy()->addMinutes((int) $reservation->duration);

                return $start->lt($existingEnd) && $end->gt($existingStart);
            });

        if ($conflict) {
            $fail("Horario no disponible en {$date} entre {$start->format('H:i')}-{$end->format('H:i')}.");
        }
    }

    private function normalizeTime(string $time, bool $withSeconds = false): string
    {
        $time = trim($time);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            return $withSeconds ? $time.':00' : $time;
        }
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            return $withSeconds ? $time : substr($time, 0, 5);
        }

        return $withSeconds ? '00:00:00' : '00:00';
    }
}
