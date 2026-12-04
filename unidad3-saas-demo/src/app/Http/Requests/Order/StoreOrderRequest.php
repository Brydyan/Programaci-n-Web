<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'total' => ['required', 'numeric', 'gt:0'],
            'status' => ['sometimes', 'required', 'string', Rule::in([Order::STATUS_PENDING, Order::STATUS_CONFIRMED])],
        ];
    }
}
