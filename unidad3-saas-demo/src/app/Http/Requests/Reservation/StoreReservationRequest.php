<?php

namespace App\Http\Requests\Reservation;

use App\Rules\CheckReservationAvailability;
use App\Rules\ValidReservationDate;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $tenantId = $this->user()?->tenant_id ?? app(\App\Tenancy\TenantManager::class)->id();
        $this->merge([
            'availability' => [
                'date' => $this->input('date'),
                'time' => $this->input('time'),
                'duration' => $this->input('duration'),
                'tenant_id' => $tenantId,
            ],
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'date' => ['required', 'date_format:Y-m-d', new ValidReservationDate()],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'between:30,480'],
            'quantity' => ['required', 'integer', 'between:1,100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'availability' => [new CheckReservationAvailability()],
        ];
    }
}
