# Spec — Flujo de Trabajo: Estados y Transiciones

**SDD**: 2026-12-04-pedidos-workflow  
**Versión**: 1.0  
**Responsable**: D3 (Workflow validación)

---

## 1. Estados del Pedido

| Estado | Significado | Cuándo ocurre |
|--------|------------|---------------|
| **pending** | Pedido creado, pendiente de confirmación | POST /orders (default) |
| **confirmed** | Pedido confirmado, listo para envío | PUT /orders/{id}/status → confirmed |
| **shipped** | Pedido enviado al cliente | PUT /orders/{id}/status → shipped |
| **delivered** | Pedido entregado y completado | PUT /orders/{id}/status → delivered |

---

## 2. Diagrama de Transiciones (Gráfo Dirigido)

```
┌─────────┐
│ pending │  (inicial)
└────┬────┘
     │
     │ [user confirms order]
     ▼
┌──────────┐
│confirmed │
└────┬─────┘
     │
     │ [payment processed, ready to ship]
     ▼
┌──────────┐
│ shipped  │
└────┬─────┘
     │
     │ [customer receives order]
     ▼
┌───────────┐
│delivered  │  (final)
└───────────┘
```

**Transiciones Válidas**:
```
pending  → confirmed
confirmed → shipped
shipped  → delivered
delivered → (no transitions, final state)
```

**Transiciones Inválidas (422)**:
```
pending  → shipped (skip confirmation)
pending  → delivered (skip intermediate states)
confirmed → pending (rollback, solo admin)
shipped  → confirmed (rollback, solo admin)
...
```

---

## 3. Tabla de Transiciones Permitidas

| Desde | Hacia | Permitido | Notas |
|-------|-------|-----------|-------|
| pending | confirmed | ✅ | Usuario estándar |
| pending | shipped | ❌ | 422 "Invalid transition" |
| pending | delivered | ❌ | 422 "Invalid transition" |
| confirmed | pending | ⚠️ | Rollback; solo admin |
| confirmed | shipped | ✅ | Usuario estándar |
| confirmed | delivered | ❌ | 422 "Invalid transition" |
| shipped | confirmed | ⚠️ | Rollback; solo admin |
| shipped | delivered | ✅ | Usuario estándar |
| shipped | pending | ❌ | 422 "Invalid transition" |
| delivered | * | ❌ | Estado final, no transiciones |

---

## 4. Validación en Código (D3)

### 4.1 — Método en Modelo Order

```php
// app/Models/Order.php

public function canTransitionTo(string $newStatus): bool
{
    $validTransitions = [
        'pending' => ['confirmed'],
        'confirmed' => ['shipped'],
        'shipped' => ['delivered'],
        'delivered' => [], // final state
    ];

    return in_array($newStatus, $validTransitions[$this->status] ?? []);
}
```

### 4.2 — Custom Validation Rule

```php
// app/Rules/ValidOrderStatusTransition.php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidOrderStatusTransition implements ValidationRule
{
    private $order;

    public function __construct($order)
    {
        $this->order = $order;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->order->canTransitionTo($value)) {
            $fail("Transición inválida desde {$this->order->status} hacia {$value}.");
        }
    }
}
```

### 4.3 — FormRequest con Validación

```php
// app/Http/Requests/UpdateOrderStatusRequest.php

namespace App\Http\Requests;

use App\Rules\ValidOrderStatusTransition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // O lógica de autorización (admin only rollback)
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in(['pending', 'confirmed', 'shipped', 'delivered']),
                new ValidOrderStatusTransition($this->route('order')), // Validar transición
            ],
        ];
    }
}
```

---

## 5. Casos de Uso y Respuestas

### Caso 1: Transición Válida (pending → confirmed)

**Request**:
```json
PUT /orders/1/status HTTP/1.1
Content-Type: application/json

{
  "status": "confirmed"
}
```

**Estado actual**: pending  
**Validación**: canTransitionTo('confirmed') → true

**Response (200 OK)**:
```json
{
  "id": 1,
  "customer_name": "Juan Pérez",
  "status": "confirmed",
  "created_at": "2026-12-04T10:30:00Z",
  "updated_at": "2026-12-04T13:45:00Z"
}
```

---

### Caso 2: Transición Inválida (pending → shipped)

**Request**:
```json
PUT /orders/1/status HTTP/1.1
Content-Type: application/json

{
  "status": "shipped"
}
```

**Estado actual**: pending  
**Validación**: canTransitionTo('shipped') → false (no está en [confirmed])

**Response (422 Unprocessable Entity)**:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "status": ["Transición inválida desde pending hacia shipped."]
  }
}
```

---

### Caso 3: Estado Inválido (typo)

**Request**:
```json
PUT /orders/1/status HTTP/1.1
Content-Type: application/json

{
  "status": "processing"
}
```

**Validación**: Rule::in([...]) → false (status no está en enum)

**Response (422 Unprocessable Entity)**:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "status": ["The selected status is invalid."]
  }
}
```

---

## 6. Fase 2: Rollback para Admin (Opcional)

**Descripción**: Permitir que solo admins reviertan estados (ej: confirmed → pending).

```php
// app/Rules/ValidOrderStatusTransition.php (versión 2)

class ValidOrderStatusTransition implements ValidationRule
{
    private $order;
    private $user;

    public function __construct($order)
    {
        $this->order = $order;
        $this->user = auth()->user();
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Forward transitions (normal flow)
        $validForward = [
            'pending' => ['confirmed'],
            'confirmed' => ['shipped'],
            'shipped' => ['delivered'],
            'delivered' => [],
        ];

        // Backward transitions (admin only)
        $validBackward = [
            'confirmed' => ['pending'],
            'shipped' => ['confirmed'],
            'delivered' => ['shipped'],
            'pending' => [],
        ];

        $isForward = in_array($value, $validForward[$this->order->status] ?? []);
        $isBackward = in_array($value, $validBackward[$this->order->status] ?? []) 
                      && $this->user->hasRole('admin');

        if (!$isForward && !$isBackward) {
            $fail("Transición inválida desde {$this->order->status} hacia {$value}.");
        }
    }
}
```

---

## 7. Tests de Validación

```php
// tests/Feature/OrderWorkflowTest.php

class OrderWorkflowTest extends TestCase
{
    public function test_pending_to_confirmed()
    {
        $order = Order::factory()->pending()->create();
        
        $response = $this->putJson("/orders/{$order->id}/status", [
            'status' => 'confirmed',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_pending_to_shipped_fails()
    {
        $order = Order::factory()->pending()->create();
        
        $response = $this->putJson("/orders/{$order->id}/status", [
            'status' => 'shipped',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('status');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending', // no cambió
        ]);
    }

    public function test_delivered_is_final()
    {
        $order = Order::factory()
            ->state(['status' => 'delivered'])
            ->create();
        
        $response = $this->putJson("/orders/{$order->id}/status", [
            'status' => 'pending',
        ]);

        $response->assertStatus(422);
    }
}
```

---

## 8. Resumen de Reglas (D3)

| Regla | Implementación |
|-------|-----------------|
| Transiciones válidas | Model: canTransitionTo() |
| Validación en request | Custom Rule: ValidOrderStatusTransition |
| Error 422 | FormRequest validation |
| Audit trail (Fase 2) | Model: event (created/updated) |
| Rollback admin (Fase 2) | Role check en rule |

---

**Próximos**: `specs/performance.md` (optimizaciones), `tasks.md` (hitos)
