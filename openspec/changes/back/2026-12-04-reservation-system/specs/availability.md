# Spec — Validación de Disponibilidad (Conflict Resolution)

**SDD2**: 2026-12-04-reservation-system  
**Responsable**: D2, D6

---

## Reglas de Disponibilidad

### 1. Fecha Válida
- Debe ser >= hoy
- Debe estar dentro de rango permitido (ej: 365 días adelante)
- Formato: YYYY-MM-DD

**Validación**:
```php
'date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:' . now()->addDays(365)]
```

---

### 2. Horario Válido
- Dentro de horario de operación (ej: 09:00-20:00)
- Duración válida (ej: 30-480 minutos)
- No solapamiento con otras reservas

**Validación**:
```php
'time' => ['required', 'date_format:H:i'],
'duration' => ['required', 'numeric', 'between:30,480'],
```

---

### 3. No Conflictos (D2 — CRÍTICO)
Dos reservas **NO pueden ocupar el mismo horario** en un tenant.

**Definición de conflicto**:
```
Reservation A: 2026-12-15 14:30-15:30
Reservation B: 2026-12-15 14:45-15:45
├─ Se solapan → CONFLICTO
├─ 422: "Horario no disponible en 2026-12-15 entre 14:30-15:45"
```

**Implementación** (D2 — Validar en app):

```php
// app/Rules/CheckReservationAvailability.php
class CheckReservationAvailability implements ValidationRule
{
    public function __construct(private $excludeId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // $value = ['date' => '2026-12-15', 'time' => '14:30', 'duration' => 60]
        $date = $value['date'] ?? null;
        $time = $value['time'] ?? null;
        $duration = $value['duration'] ?? null;

        if (!$date || !$time || !$duration) {
            return; // Otros validadores manejan missing fields
        }

        $tenantId = auth()->user()->tenant_id;
        
        // Parsear horario de inicio y fin
        $start = Carbon::createFromFormat('H:i', $time);
        $end = $start->copy()->addMinutes($duration);

        // Buscar conflictos
        $conflict = Reservation::where('tenant_id', $tenantId)
            ->where('date', $date)
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->when($this->excludeId, fn($q) => $q->where('id', '!=', $this->excludeId))
            ->whereRaw(
                "CAST(CONCAT(date, ' ', time) AS DATETIME) < ? 
                 AND CAST(CONCAT(DATE_ADD(date, INTERVAL duration MINUTE), ' ', time) AS DATETIME) > ?",
                [$date . ' ' . $end->format('H:i'), $date . ' ' . $start->format('H:i')]
            )
            ->exists();

        if ($conflict) {
            $fail("Horario no disponible en {$date} entre {$start->format('H:i')}-{$end->format('H:i')}.");
        }
    }
}
```

**Uso en FormRequest**:
```php
class StoreReservationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'numeric', 'between:30,480'],
            // ✅ Validar disponibilidad
            'availability' => [new CheckReservationAvailability()],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'availability' => [
                'date' => $this->date,
                'time' => $this->time,
                'duration' => $this->duration,
            ],
        ]);
    }
}
```

---

### 4. Límite de Quantity
Máximo X personas por reserva (ej: 100).

```php
'quantity' => ['required', 'numeric', 'between:1,100'],
```

---

## Casos de Prueba (Tests)

### Test 1: Reserva válida
```php
// 2026-12-15 14:30, duración 60
$reservation = Reservation::factory()->create([
    'date' => '2026-12-15',
    'time' => '14:30',
    'duration' => 60,
    'status' => 'confirmed',
]);

// Intentar crear otra a las 15:45 (después) → ✅ DEBE FUNCIONAR
$response = $this->postJson('/reservations', [
    'date' => '2026-12-15',
    'time' => '15:45',
    'duration' => 60,
]);
$response->assertStatus(201);
```

### Test 2: Conflicto exacto
```php
// Ya existe 14:30-15:30
// Intentar 14:30-15:30 → ❌ DEBE FALLAR (422)
$response = $this->postJson('/reservations', [
    'date' => '2026-12-15',
    'time' => '14:30',
    'duration' => 60,
]);
$response->assertStatus(422);
$response->assertJsonValidationErrors('availability');
```

### Test 3: Solapamiento parcial
```php
// Ya existe 14:30-15:30
// Intentar 14:45-15:45 → ❌ DEBE FALLAR (422)
$response = $this->postJson('/reservations', [
    'date' => '2026-12-15',
    'time' => '14:45',
    'duration' => 60,
]);
$response->assertStatus(422);
```

### Test 4: Canceladas no cuentan
```php
// Existe 14:30-15:30 pero status = 'cancelled'
// Intentar 14:30-15:30 → ✅ DEBE FUNCIONAR (no hay conflicto real)
$response = $this->postJson('/reservations', [
    'date' => '2026-12-15',
    'time' => '14:30',
    'duration' => 60,
]);
$response->assertStatus(201);
```

---

## Índice para Performance (D2 + D5)

```sql
-- Único: evita conflictos a nivel BD
CREATE UNIQUE INDEX idx_reservations_no_conflict 
    ON reservations(tenant_id, date, time) 
    WHERE status IN ('draft', 'confirmed');

-- Búsquedas por rango de fechas
CREATE INDEX idx_reservations_date ON reservations(date);
```

**Implementación (ODD-003)**:
- El chequeo de disponibilidad se ejecuta dentro de `DB::transaction` con `lockForUpdate()` sobre la fila del tenant, antes del `insert`/confirm.
- El índice único parcial cubre colisiones exactas de inicio; el lock cubre solapamientos parciales.

---

## Checklist de Implementación

- [ ] Regla custom CheckReservationAvailability creada
- [ ] Lógica de solapamiento correcta (inicio < fin_otra AND fin > inicio_otra)
- [ ] Tests: 4 casos básicos PASS
- [ ] Índice único en BD presente
- [ ] Mensajes de error claros en 422

---

**Próximos**: specs/workflow.md, tasks.md
