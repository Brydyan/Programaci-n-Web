<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;

class ValidReservationDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (\Throwable) {
            $fail('La fecha de reserva no es válida.');

            return;
        }

        if ($date->lt(now()->startOfDay())) {
            $fail('La fecha de reserva debe ser hoy o posterior.');
        }

        if ($date->gt(now()->addDays(365)->startOfDay())) {
            $fail('La fecha de reserva no puede superar 365 días.');
        }
    }
}
