# Design — Sistema de Reservas

**Decisiones**: D1-D7

---

## D1 — Estructura: Reservation única tabla

**Decisión**: tabla `reservations` con qty + duración (no Reservation + ReservationSlot).

**Alternativa rechazada**: normalizar en ReservationSlot (cada slot = 1 fila).

**Razón**: simplificar Fase 1; slots se pueden desglosar después si necesario.

---

## D2 — Validación de Conflictos: App vs DB

**Decisión**: validar en FormRequest (custom rule) + unique index en DB.

```php
// app/Rules/CheckReservationAvailability.php
class CheckReservationAvailability implements ValidationRule {
    public function validate($attribute, $value, $fail) {
        // $value = fecha
        // Validar: no hay otra reserva en mismo horario + tenant
        $exists = Reservation::where('tenant_id', auth()->user()->tenant_id)
            ->where('date', $value['date'])
            ->where('time', $value['time'])
            ->where('status', '!=', 'cancelled')
            ->exists();
        
        if ($exists) {
            $fail('Horario no disponible.');
        }
    }
}

// DB: unique index
CREATE UNIQUE INDEX idx_reservations_no_conflict 
    ON reservations(tenant_id, date, time) 
    WHERE status != 'cancelled';
```

**Alternativa rechazada**: solo trigger PGSQL (menos testeable, menos portable).

**Razón**: validación en app es más clara + testeable en FormRequest.

---

## D3 — Workflow: Simple vs Complejo

**Decisión**: 
```
draft ──► confirmed ──► completed
  └─────────────────► cancelled
```

**Alternativa rechazada**:
```
draft → pending → confirmed → processing → completed
```

**Razón**: simplificar para Fase 1; workflow de 4 estados es suficiente.

---

## D4 — Multi-tenant Aislamiento

**Decisión**: reutilizar BelongsToTenant trait (igual que Order SDD1).

**Ventaja**: 
- Global scope filtra automáticamente
- Mismo patrón en todo proyecto
- Seguridad estructural

**Tradeoff**: magic scope (menos visible que validación explícita).

---

## D5 — Performance: Índices + Eager Loading

**Decisión**:
```sql
CREATE INDEX idx_reservations_tenant_id ON reservations(tenant_id);
CREATE INDEX idx_reservations_date ON reservations(date);
CREATE INDEX idx_reservations_status ON reservations(status);
CREATE UNIQUE INDEX idx_reservations_no_conflict 
    ON reservations(tenant_id, date, time) 
    WHERE status != 'cancelled';
```

Controller:
```php
Reservation::with('tenant')
    ->where('date', '>=', now())
    ->latest('date')
    ->paginate(50);
```

**Resultado**: queries ≤ 2, latencia < 100ms.

---

## D6 — Validación de Disponibilidad

**Decisión**: FormRequest rule custom (CheckReservationAvailability).

```php
// StoreReservationRequest
public function rules(): array {
    return [
        'date' => ['required', 'date', 'after_or_equal:today', new ValidReservationDate()],
        'time' => ['required', 'date_format:H:i'],
        'duration' => ['required', 'numeric', 'gt:0', 'max:480'], // max 8 horas
        'quantity' => ['required', 'numeric', 'gt:0', 'max:100'],
        'customer_name' => ['required', 'string', 'max:255'],
    ];
}

// Custom rules en app/Rules/:
// - ValidReservationDate (no pasado, dentro horario)
// - CheckReservationAvailability (no conflictos)
```

---

## D7 — Cancelación y Rollback

**Decisión**: soft delete con flag `status = 'cancelled'` (preservar histórico).

```php
// En model
public function cancel() {
    $this->update(['status' => 'cancelled']);
}

// En query: excluir cancelled por defecto
public function scopeActive($query) {
    return $query->where('status', '!=', 'cancelled');
}
```

**Alternativa rechazada**: hard delete (pierde histórico, difícil audit).

**Razón**: multi-tenant requiere audit trail; soft delete permite rastrear cancelaciones.

---

## Matriz D1-D7

| D | Decisión | Tradeoff |
|---|----------|----------|
| D1 | Tabla única | Simple vs extensible |
| D2 | Validar en app | Testeable vs duplicado con DB |
| D3 | Workflow simple | Simplicidad vs flexibilidad |
| D4 | BelongsToTenant | DRY vs visible |
| D5 | Índices + eager | Rápido vs overhead |
| D6 | Rule custom | Claro vs complejo |
| D7 | Soft delete | Audit vs data bloat |

---

**Próximos**: specs/model.md, specs/api.md, specs/availability.md, specs/workflow.md
