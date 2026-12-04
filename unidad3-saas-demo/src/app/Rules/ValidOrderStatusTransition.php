<?php

namespace App\Rules;

use App\Models\Order;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidOrderStatusTransition implements ValidationRule
{
    public function __construct(private readonly Order $order)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (! $this->order->canTransitionTo($value)) {
            $fail("Transición inválida desde {$this->order->status} hacia {$value}.");
        }
    }
}
