<?php

namespace App\Http\Requests\Reservation;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReservationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reservation = $this->route('reservation');

        return [
            'status' => [
                'required',
                'string',
                Rule::in(Reservation::STATUSES),
                function (string $attribute, mixed $value, \Closure $fail) use ($reservation): void {
                    if (! $reservation instanceof Reservation) {
                        return;
                    }
                    if (! $reservation->canTransitionTo((string) $value)) {
                        $fail("Transición inválida desde {$reservation->status} hacia {$value}.");
                    }
                },
            ],
        ];
    }
}
