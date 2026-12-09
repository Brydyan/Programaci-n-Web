# SDD Index — Caso Práctico 4: Desarrollo Integral del Backend

**Fecha**: 2026-12-04  
**Proyecto**: Programación Web (Unidad 3)  
**Autor**: Andy Alejandro  
**Tutor**: Ing. Carlos Eduardo Muñoz Mendoza

---

## Visión General

Tres **subsistemas independientes pero integrados** para un **SaaS multi-tenant**:

```
┌────────────────────────────────────────────────────────────┐
│          Sistema de Procesamiento (Backend)                │
│                                                            │
│  ┌──────────────────┐    ┌──────────────────┐            │
│  │   SDD1: Orders   │    │ SDD2: Reserv.    │            │
│  │  (Pedidos)       │    │  (Reservas)      │            │
│  │  ├─ CRUD         │    │  ├─ CRUD         │            │
│  │  ├─ Workflow     │    │  ├─ Availability │            │
│  │  └─ Validación   │    │  └─ Conflictos   │            │
│  └──────────────────┘    └──────────────────┘            │
│           │                        │                      │
│           └────────┬───────────────┘                      │
│                    │                                      │
│           ┌────────▼─────────┐                           │
│           │  SDD3: Perf &    │                           │
│           │  Async (Latencia)│                           │
│           │  ├─ Caching      │                           │
│           │  ├─ Queues       │                           │
│           │  └─ Indexing     │                           │
│           └──────────────────┘                           │
└────────────────────────────────────────────────────────────┘
```

---

## Contenidos por SDD

### **SDD1 — Procesamiento de Pedidos en Línea**

📂 `2026-12-04-pedidos-workflow/`

| Documento | Propósito |
|-----------|-----------|
| `proposal.md` | Scope, usuarios, éxito (pedidos) |
| `design.md` | D1-D7: Order vs OrderLine, status, workflow, aislamiento, N+1 |
| `specs/model.md` | Schema `orders`, relaciones, validaciones |
| `specs/api.md` | 5 endpoints CRUD, OpenAPI, ejemplos |
| `specs/workflow.md` | Transiciones pending → confirmed → shipped → delivered |
| `specs/performance.md` | N+1 fix (eager loading), indexing, caching Fase 2 |
| `tasks.md` | A-F: 6 hitos, ~5.5h |
| `apply-progress.md` | Registro builder |

**Responsabilidades D1-D7**:
- D1: Order única tabla (no OrderItems)
- D2: Status = string con validación
- D3: Gráfo dirigido (pending → confirmed → shipped → delivered)
- D4: BelongsToTenant trait (aislamiento automático)
- D5: Eager loading + indexes (N+1 fix)
- D6: FormRequest validation (422 en violación)
- D7: Cache-aside Phase 2 (optional)

---

### **SDD2 — Sistema de Reservas**

📂 `2026-12-04-reservation-system/`

| Documento | Propósito |
|-----------|-----------|
| `proposal.md` | Scope reservas, usuarios, éxito |
| `design.md` | D1-D7: tabla única, validación conflictos, workflow simple |
| `specs/model.md` | Schema `reservations`, date/time/duration, factory |
| `specs/api.md` | 5 endpoints CRUD, ejemplos |
| `specs/availability.md` | **CRÍTICO**: validar no solapamientos, casos de prueba |
| `specs/workflow.md` | Transiciones draft → confirmed → completed/cancelled |
| `tasks.md` | A-F: 6 hitos, ~5h |
| `apply-progress.md` | Registro builder |

**Responsabilidades D1-D7**:
- D1: Reservation única tabla
- D2: Validar conflictos en app + unique index DB
- D3: Workflow simple (4 estados)
- D4: BelongsToTenant trait
- D5: Indexes + eager loading
- D6: Custom rule CheckReservationAvailability
- D7: Soft delete (preserve histórico)

**Diferencia clave vs Orders**: availability logic (no solapamientos de horarios).

---

### **SDD3 — Performance & Async Processing**

📂 `2026-12-04-performance-async/`

| Documento | Propósito |
|-----------|-----------|
| `proposal.md` | Scope performance, latencia, queues |
| `design.md` | D1-D7: cache invalidation, Redis queue, retry, eager loading |
| `specs/caching.md` | Redis cache-aside, TTL, invalidation events |
| `specs/queues.md` | Jobs: SendConfirmationEmail, SendReservationConfirmation, GenerateReport |
| `specs/indexing.md` | Índices en orders y reservations, eager loading pattern |
| `tasks.md` | A-F: 6 hitos, ~5.5h (inicia después SDD1+SDD2) |
| `apply-progress.md` | Registro builder |

**Responsabilidades D1-D7**:
- D1: Pessimistic cache invalidation (simplificar)
- D2: Redis queue (rápido, en memoria)
- D3: Auto-retry 3x con backoff exponencial
- D4: Eager loading everywhere (scope reusable)
- D5: TTL 1h/10min/30min según tipo
- D6: Supervisor workers (manual pero controlable)
- D7: Logs básicos + Slack alerts (Phase 2: APM)

**Aplica a**: Orders + Reservations (integración).

---

## Workflow de Implementación

```
Parallelizable hasta cierto punto:
┌─────────────────────────────────────────────────────┐
│ Builder 1: SDD1 (Orders)        Builder 2: SDD2 (Reservations)
│ Tasks A-F, ~5.5h               Tasks A-F, ~5h
│ (database, model, controllers,  (database, model, controllers,
│  tests, docs)                   availability-tests, docs)
└──────────────┬──────────────────────────────────────┘
               │
               ▼ (SDD1 + SDD2 completados, MVP funcional)
┌──────────────────────────────────────────────────────┐
│ Builder 3: SDD3 (Performance)
│ Tasks A-F, ~5.5h
│ (Redis setup, cache, jobs, workers, benchmarks)
│ Integra Orders + Reservations con async + caching
└──────────────────────────────────────────────────────┘
               │
               ▼ Verificación conjunta
┌──────────────────────────────────────────────────────┐
│ /03-verify-sdd
│ Validar SDD1 ✓ + SDD2 ✓ + SDD3 ✓ juntos
│ Tests integrales, latencia, aislamiento multi-tenant
└──────────────────────────────────────────────────────┘
```

---

## Dependencias Entre SDDs

```
SDD1 (Orders)
  ├─ independiente
  ├─ Define patrón: BelongsToTenant, FormRequest, eager loading
  └─ Consumido por: SDD3

SDD2 (Reservations)
  ├─ Reutiliza patrón de SDD1
  ├─ Agrega: availability logic, conflict detection
  └─ Consumido por: SDD3

SDD3 (Performance)
  ├─ Depende de: SDD1 + SDD2 MVP
  ├─ Integra: caching + queues en ambos
  └─ Independiente: puede desarrollarse en paralelo, se integra al final
```

---

## Criterios de Éxito Integrados

| Criterio | SDD1 | SDD2 | SDD3 | Target |
|----------|------|------|------|--------|
| **Funcionalidad CRUD** | ✅ | ✅ | — | 100% |
| **Validación de reglas** | ✅ | ✅ (conflict) | — | 100% |
| **Aislamiento multi-tenant** | ✅ | ✅ | ✅ (cache por tenant) | 100% |
| **Tests** | 15+ | 12+ | 8+ | 35+ total |
| **Latencia p95** | 50ms (SDD1) | 50ms (SDD2) | <100ms (con cache) | <100ms |
| **Cache hit rate** | — | — | >80% | >80% |
| **Job throughput** | — | — | >100 jobs/min | >100 |
| **Query count** | ≤2 | ≤2 | ≤2 | ≤2 |
| **N+1 queries** | 0 | 0 | 0 | 0 |

---

## Commits por SDD

**SDD1 — Orders** (rama: `feature/pedidos-workflow`):
```
feat(orders): sistema integral de procesamiento de pedidos
  - Migration + 4 indexes (D5)
  - Model Order + BelongsToTenant (D4)
  - CRUD controllers + FormRequest validation (D6)
  - Routes + 15+ tests
  - Eager loading verification
  - OpenAPI + documentation
```

**SDD2 — Reservations** (rama: `feature/reservation-system`):
```
feat(reservations): sistema de reservas con validación de disponibilidad
  - Migration + indexes (D5)
  - Model Reservation + availability logic (D2)
  - CRUD controllers + CheckReservationAvailability rule (D6)
  - Routes + 12+ tests (CRUD + conflict detection)
  - OpenAPI + documentation
```

**SDD3 — Performance** (rama: `feature/performance-async`):
```
feat(async): caching + queues + performance optimization
  - Redis setup: config cache + queue
  - Eager loading trait + controllers updated (D4)
  - Cache-aside implementation + invalidation events (D1)
  - 3 queue jobs (SendConfirmationEmail, SendReservationConfirmation, GenerateReport)
  - Supervisor worker configuration (D6)
  - Benchmarks: latency, cache hit rate, job throughput
```

**Merge a main** (secuencial o paralelo dependiendo builders):
```
PR1 (SDD1) → merge → main
PR2 (SDD2) → merge → main  (puede iniciar en paralelo con SDD1)
PR3 (SDD3) → merge → main  (inicia después PR1 + PR2)
```

---

## Checklist de Verificación Final

**Después de completar SDD1 + SDD2 + SDD3**:

- [ ] **SDD1 (Orders)** PASS ✓
  - [ ] 15+ tests PASS
  - [ ] Latencia < 100ms
  - [ ] Query count ≤ 2
  - [ ] Aislamiento multi-tenant ✓

- [ ] **SDD2 (Reservations)** PASS ✓
  - [ ] 12+ tests PASS (incluye conflict detection)
  - [ ] Availability validation 422 en violación
  - [ ] Latencia < 100ms
  - [ ] Query count ≤ 2
  - [ ] Aislamiento multi-tenant ✓

- [ ] **SDD3 (Performance)** PASS ✓
  - [ ] Redis running
  - [ ] Cache hit rate > 80%
  - [ ] Queue jobs dispatching + workers running
  - [ ] Benchmarks: latencia < 100ms, throughput > 100 jobs/min
  - [ ] Índices presentes en ambas tablas

- [ ] **Integración** ✓
  - [ ] Crear pedido → email job queued → worker procesa
  - [ ] Crear reserva → email job queued → worker procesa
  - [ ] Listar órdenes → cache hit después 1er request
  - [ ] Listar reservas → cache hit después 1er request
  - [ ] Cada tenant ve solo sus datos (SDD1, SDD2, SDD3)

---

## Documentación Final

**Crear en raíz del proyecto**:
- [ ] `docs/ORDERS_API.md` (SDD1)
- [ ] `docs/RESERVATIONS_API.md` (SDD2)
- [ ] `docs/PERFORMANCE_GUIDE.md` (SDD3)
- [ ] `README.md` actualizado (apunta a docs/)
- [ ] `openapi.yaml` consolidado (todos endpoints)

---

## Próximos Pasos

1. **QA Review** (`/01-qa-review` ya ejecutado ✓)
   - Decisión: **SDD** (linea roja: nuevo dominio + API + performance)
   - División: **3 SDDs** (pedidos, reservas, performance)

2. **Design Review** (Arquitecto)
   - [ ] Validar propuestas
   - [ ] Autorizar decisiones D1-D7 de cada SDD
   - [ ] Dar green light para builders

3. **Build** (`/02-builder-sdd`)
   - [ ] Builder 1 → SDD1 (Orders) tasks A-F
   - [ ] Builder 2 → SDD2 (Reservations) tasks A-F (paralelo)
   - [ ] Builder 3 → SDD3 (Performance) tasks A-F (después SDD1+SDD2)

4. **Verify** (`/03-verify-sdd`)
   - [ ] Validar SDD1 ✓
   - [ ] Validar SDD2 ✓
   - [ ] Validar SDD3 ✓
   - [ ] Tests integrales
   - [ ] Benchmarks documentados

5. **Delivery**
   - [ ] 3 PRs creadas (SDD1, SDD2, SDD3)
   - [ ] Merge a main
   - [ ] Deploy / Cierre de Unidad 3

---

**Estado**: 🟡 **Listo para Design Review**  
**Creado**: 2026-12-04  
**Revisor**: (Aguardando Arquitecto)

---

**Referencia**: Ver directorios individuales de cada SDD en:
- `/openspec/changes/back/2026-12-04-pedidos-workflow/`
- `/openspec/changes/back/2026-12-04-reservation-system/`
- `/openspec/changes/back/2026-12-04-performance-async/`
