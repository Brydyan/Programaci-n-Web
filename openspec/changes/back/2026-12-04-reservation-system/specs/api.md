# Spec — API: Reservation CRUD

**SDD2**: 2026-12-04-reservation-system

---

## Endpoints

### GET /reservations
Listar reservas activas del tenant.

**Query params**: page (default 1), per_page (default 50, max 100), date_from, date_to, status  
**Response**: 200 OK + paginado

```json
{
  "data": [
    {
      "id": 1,
      "tenant_id": 1,
      "customer_name": "Juan",
      "date": "2026-12-15",
      "time": "14:30",
      "duration": 60,
      "quantity": 2,
      "status": "confirmed",
      "created_at": "2026-12-04T10:00:00Z"
    }
  ],
  "pagination": { "current_page": 1, "total": 50 }
}
```

**Controller**:
```php
public function index(Request $request) {
    $query = Reservation::with('tenant')->active();
    
    if ($request->filled('date_from')) {
        $query->where('date', '>=', $request->date_from);
    }
    
    return response()->json($query->latest('date')->paginate(50));
}
```

---

### GET /reservations/{id}
Obtener detalles de una reserva.

**Response**: 200 OK | 404 Not Found

---

### POST /reservations
Crear reserva (status = draft).

**Body**:
```json
{
  "customer_name": "María",
  "email": "maria@example.com",
  "phone": "+34 123 456 789",
  "date": "2026-12-15",
  "time": "14:30",
  "duration": 60,
  "quantity": 2,
  "notes": "Preferencia de asiento"
}
```

**FormRequest** (D6):
```php
// StoreReservationRequest
public function rules(): array {
    return [
        'customer_name' => ['required', 'string', 'max:255'],
        'email' => ['nullable', 'email'],
        'phone' => ['nullable', 'string'],
        'date' => ['required', 'date', 'after_or_equal:today', new ValidReservationDate()],
        'time' => ['required', 'date_format:H:i'],
        'duration' => ['required', 'numeric', 'gt:0', 'max:480'],
        'quantity' => ['required', 'numeric', 'gt:0', 'max:100'],
    ];
}
```

**Response**: 201 Created | 422 Unprocessable Entity (conflicto de horario, fecha inválida, etc.)

---

### PUT /reservations/{id}/status
Cambiar estado (confirm, complete, cancel).

**Body**:
```json
{
  "status": "confirmed"
}
```

**Validación**: solo admin puede cambiar confirmed → completed  
**Response**: 200 OK | 422 (transición inválida)

---

### DELETE /reservations/{id}
Cancelar reserva (soft delete).

**Validación**: solo `draft`/`confirmed` pueden pasar a `cancelled`.  
**Response**: 204 No Content (draft/confirmed o ya cancelled) | 422 (estado final `completed`)

---

## Códigos HTTP

| Código | Escenario |
|--------|-----------|
| 200 | GET, PUT éxito |
| 201 | POST éxito |
| 204 | DELETE éxito (draft/confirmed o ya cancelled) |
| 404 | Reserva no existe |
| 422 | Validación falló (conflicto, fecha inválida, estado final, etc.) |

---

**Próximos**: specs/availability.md
