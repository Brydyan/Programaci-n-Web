<?php

namespace App\Http\Requests\Reservation;

use App\Models\Reservation;
use App\Rules\CheckReservationAvailability;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReservationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $reservation = $this->route('reservation');
        $tenantId = $reservation?->tenant_id ?? $this->user()?->tenant_id;
        $this->merge([
            'availability' => [
                'date' => $reservation?->date?->format('Y-m-d'),
                'time' => $reservation ? substr((string) $reservation->time, 0, 5) : null,
                'duration' => $reservation?->duration,
                'tenant_id' => $tenantId,
            ],
        ]);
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
            'availability' => [
                function (string $attribute, mixed $value, \Closure $fail) use ($reservation): void {
                    if (! $reservation instanceof Reservation) {
                        return;
                    }
                    if ($this->input('status') !== Reservation::STATUS_CONFIRMED) {
                        return;
                    }
                    $rule = new CheckReservationAvailability($reservation->id);
                    $rule->validate($attribute, $value, $fail);
                },
            ],
        ];
    }
}
