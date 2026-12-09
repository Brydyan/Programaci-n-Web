# Spec — Workflow: Estados de Reserva

**SDD2**: 2026-12-04-reservation-system  
**Responsable**: D3

---

## Estados

```
draft ──► confirmed ──► completed
  └──────────────────► cancelled
```

| Estado | Significado |
|--------|------------|
| **draft** | Creada, pendiente confirmación |
| **confirmed** | Confirmada, reserva activa |
| **completed** | Completada (pasó la fecha) |
| **cancelled** | Cancelada por cliente o admin |

---

## Transiciones Válidas

| De | A | Permitido | Notas |
|---|---|----------|-------|
| draft | confirmed | ✅ | Usuario estándar |
| draft | cancelled | ✅ | Antes de confirmar |
| confirmed | completed | ✅ | Después de fecha |
| confirmed | cancelled | ✅ | Admin solo |
| completed | * | ❌ | Estado final |
| cancelled | * | ❌ | Estado final |

---

## Reglas

1. **Draft → Confirmed**: cualquiera, si no hay conflictos
2. **Draft → Cancelled**: antes de confirmar
3. **Confirmed → Completed**: auto-trigger al pasar fecha (cron)
4. **Confirmed → Cancelled**: solo admin (SDD3)

---

## Tests

```php
class ReservationWorkflowTest extends TestCase
{
    public function test_draft_to_confirmed() {
        $r = Reservation::factory()->create(['status' => 'draft']);
        $response = $this->putJson("/reservations/{$r->id}/status", ['status' => 'confirmed']);
        $response->assertStatus(200);
    }

    public function test_draft_to_cancelled() {
        $r = Reservation::factory()->create(['status' => 'draft']);
        $response = $this->deleteJson("/reservations/{$r->id}");
        $response->assertStatus(204);
        $r->refresh();
        $this->assertEquals('cancelled', $r->status);
    }

    public function test_completed_is_final() {
        $r = Reservation::factory()->state(['status' => 'completed'])->create();
        $response = $this->putJson("/reservations/{$r->id}/status", ['status' => 'draft']);
        $response->assertStatus(422);
    }
}
```

---

**Próximos**: tasks.md
