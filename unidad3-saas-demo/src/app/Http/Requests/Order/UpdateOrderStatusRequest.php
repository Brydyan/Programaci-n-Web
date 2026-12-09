<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use App\Rules\ValidOrderStatusTransition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $order = $this->route('order');

        return [
            'status' => array_filter([
                'required',
                'string',
                Rule::in(Order::STATUSES),
                $order instanceof Order ? new ValidOrderStatusTransition($order) : null,
            ]),
        ];
    }
}
