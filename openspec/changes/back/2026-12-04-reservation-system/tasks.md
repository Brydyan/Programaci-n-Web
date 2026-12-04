# Tasks — SDD2: Reservations

**Total**: A-F (6 hitos, ~5 horas)

---

## Task A — Migration + Indexes

**Output**: `create_reservations_table.php`  
**Checklist**:
- [ ] Tabla `reservations` con schema (spec/model.md)
- [ ] Índices: tenant_id, date, status
- [ ] Unique index: no_conflict (tenant_id, date, time, status)
- [ ] `php artisan migrate` ✓
- [ ] SHOW INDEXES verify ✓

---

## Task B — Model + Factory

**Output**: `Reservation.php`, `ReservationFactory.php`  
**Checklist**:
- [ ] Usar BelongsToTenant trait (D4)
- [ ] canConfirm(), canComplete(), cancel() métodos
- [ ] Scopes: active(), upcoming()
- [ ] Factory: generar datos aleatorios
- [ ] Factory helpers: confirmed(), completed()

---

## Task C — Controllers + Validation

**Output**: `ReservationController.php`, FormRequests, Custom Rules  
**Checklist**:
- [ ] 5 métodos: index, show, store, update (status), destroy
- [ ] StoreReservationRequest: date, time, duration, quantity, customer_name
- [ ] UpdateReservationStatusRequest: status transitions
- [ ] Rule custom: CheckReservationAvailability (D2, D6)
- [ ] Rule custom: ValidReservationDate
- [ ] with('tenant') eager loading (D5)

---

## Task D — Routes + Tests

**Output**: Routes + 12+ tests  
**Checklist**:
- [ ] resource('reservations') + updateStatus
- [ ] ReservationTest: 6 tests (CRUD)
- [ ] ReservationAvailabilityTest: 4 tests (conflictos)
- [ ] ReservationWorkflowTest: 2 tests (transiciones)
- [ ] `php artisan test` → 12+ PASS ✓

---

## Task E — Performance Verify

**Output**: Índices confirmados  
**Checklist**:
- [ ] SHOW INDEXES → 4 índices presentes ✓
- [ ] Query count ≤ 2 en listado ✓
- [ ] Latencia < 100ms con 1000 registros ✓

---

## Task F — Documentation

**Output**: OpenAPI, README, docs  
**Checklist**:
- [ ] openapi.yaml (endpoints CRUD)
- [ ] docs/RESERVATIONS_API.md
- [ ] README actualizado

---

| Task | Est. | Hito |
|------|------|------|
| A-B | 1.5h | Model + Migration |
| C | 1.5h | Controllers |
| D | 1h | Tests |
| E-F | 1h | Verify + Docs |
| **Total** | **5h** | **MVP** |

---

**Handoff**: Completar A-F, luego `/03-verify-sdd`
