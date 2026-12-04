# SDD2 — Sistema de Reservas

**Fecha**: 2026-12-04  
**Autor**: Andy Alejandro  
**Materia**: Framework Programación Web (Caso Práctico 4)  
**Dependencia**: SDD1 (Order API) — se ejecutan en paralelo

---

## 1. Propuesta Ejecutiva

### Qué
Subsistema de **reservas** (booking system) en contexto multi-tenant:
- Crear, leer, actualizar, cancelar reservas
- **Validar disponibilidad**: calendario, horarios, conflictos
- **Validar reglas negocio**: cantidad de slots, duración, fecha válida
- **Workflow**: draft → confirmed → completed/cancelled

### Por qué
1. **Cierre académico**: demostrar CRUD + calendar logic + conflict resolution
2. **Diferenciación**: pedidos vs reservas = workflows distintos
3. **Realismo**: aplicación SaaS multi-tenant necesita ambos

### Usuarios
- **Customer**: crear reserva, ver estado, cancelar
- **Admin Tenant**: listar reservas, confirmar, cambiar horario
- **Dashboard**: contar por status, mostrar calendario

---

## 2. Alcance

### Incluye
- Tabla `reservations`: id, tenant_id, customer_name, date, time, duration, quantity, status
- Estados: draft, confirmed, completed, cancelled
- Validaciones: fecha > hoy, horario válido, slots disponibles, sin conflictos
- Controllers REST: index, show, store, update, destroy
- Rutas: `/reservations` CRUD
- Tests: 12+ (validación, conflictos, aislamiento)
- Aislamiento multi-tenant (BelongsToTenant trait)

### Excluye
- Payment integration
- Email notifications (← SDD3)
- Calendar UI (solo API)
- Reminders/follow-ups

---

## 3. Decisiones D1-D7

**D1 — Estructura: Reservation única tabla vs Reservation + ReservationSlot**  
*Decisión*: una tabla (simplificar, agregar items después).  
*Alt*: separar en slots (overkill Fase 1).

**D2 — Validación de conflictos: en DB vs en app**  
*Decisión*: validar en app (FormRequest rule) + índice único en DB.  
*Alt*: solo trigger BD (menos portable, testing difícil).

**D3 — Workflow: simple vs complejo**  
*Decisión*: draft → confirmed → completed/cancelled (lineal).  
*Alt*: draft → pending → confirmed → completed (overkill).

**D4 — Multi-tenant aislamiento**  
*Decisión*: BelongsToTenant trait (igual que Order).  
*Alt*: validar en controller (duplica lógica).

**D5 — Performance: índices + eager loading**  
*Decisión*: idx_tenant_id, idx_date, idx_status; with('tenant') en listado.  
*Alt*: caching desde inicio (implementar en SDD3).

**D6 — Validación de disponibilidad**  
*Decisión*: FormRequest rule custom (ej: CheckReservationAvailability).  
*Alt*: validar en controller manualmente (error-prone).

**D7 — Cancelación y rollback**  
*Decisión*: soft delete (is_cancelled flag) para audit; solo admin puede cambiar confirmed.  
*Alt*: hard delete (pierde histórico).

---

## 4. Productos

```
📂 2026-12-04-reservation-system/
├── proposal.md ✅
├── design.md (D1-D7)
├── specs/
│   ├── model.md (Reservation schema)
│   ├── api.md (endpoints CRUD)
│   ├── availability.md (validación calendario)
│   └── workflow.md (transiciones)
├── tasks.md (A-F)
└── apply-progress.md
```

---

## 5. Métricas de Éxito

| Criterio | Métrica |
|----------|---------|
| Funcionalidad | CRUD + validar conflictos (422) |
| Performance | <100ms listado 1000 reservas |
| Aislamiento | cada tenant → solo sus reservas |
| Testing | 12+ tests (validación, disponibilidad, conflictos) |

---

**Estado**: 🟡 **Listo para Design Review**
