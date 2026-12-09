# SDD3 — Performance & Async Processing

**Fecha**: 2026-12-04  
**Autor**: Andy Alejandro  
**Dependencias**: SDD1 (Orders), SDD2 (Reservations)  
**Crítico para**: Resolver latencia al levantar + operaciones pesadas

---

## 1. Propuesta Ejecutiva

### Qué
Subsistema de **performance y procesamiento asincrónico**:
- **Caching**: Redis cache-aside para Orders y Reservations
- **Queues**: Jobs asincrónico para emails, notificaciones, reportes
- **Indexing**: optimización de queries (ya parcial en SDD1/SDD2)
- **Event Loop**: procesar eventos en background

### Por qué (Crítico)
1. **Latencia al levantar**: transacciones pesadas no deben bloquear HTTP response
   - Enviar email de confirmación → queue job
   - Generar PDF → queue job
   - Actualizar reportes → queue job
2. **Escalabilidad**: con 1000+ órdenes y reservas, consultas lentas
   - Cache-aside para listados
   - Invalidación automática en mutations
3. **Consistencia**: SDD1 + SDD2 necesitan optimización aplicada uniformemente

### Usuarios
- **End users**: respuestas rápidas (< 100ms) aunque BD tenga millones de registros
- **Admins**: reportes generados en background, no bloquean UI
- **System**: logs de eventos, audit trails asincrónico

---

## 2. Alcance

### Incluye
- Configurar **Redis** como driver de cache y queue
- Implementar **Cache::remember()** en Orders + Reservations listados
- Crear **queue jobs**: SendConfirmationEmail, SendNotification, GenerateReport
- Invalidar caché en create/update/delete events (D1)
- Configurar **Supervisor** o **Laravel Horizon** para procesar queue
- **N+1 queries** check: eager loading en todos los listados
- Tests de cache hit/miss y job queueing

### Excluye
- Mail templates (usar defecto Laravel)
- SMS provider (solo demo con log)
- Webhooks hacia sistemas externos
- Real-time WebSocket (Pusher/Soketi)

---

## 3. Decisiones D1-D7

**D1 — Cache invalidation strategy**  
*Decisión*: Invalidar **todas las páginas** de un tenant en create/update/delete (simple, pessimistic).  
*Alt*: smart invalidation (invalidar solo página afectada, complejo).

**D2 — Queue driver**  
*Decisión*: **Redis** (rápido, simple, bueno para Fase 1).  
*Alt*: Database queue (más pesado, mejor para prod distribu).

**D3 — Job retry strategy**  
*Decisión*: auto-retry 3 veces con backoff exponencial; después dead letter queue.  
*Alt*: fail silently (riesgo de perder emails).

**D4 — Eager loading everywhere**  
*Decisión*: `with(['tenant', ...])` en **todos** los listados (DRY via scope).  
*Alt*: lazy load (N+1 risk).

**D5 — Caching TTL**  
*Decisión*: 1 hora para listados, 10 minutos para dashboards.  
*Alt*: no caché (latencia alta), caché permanent (invalidación compleja).

**D6 — Background job processor**  
*Decisión*: **Supervisor** (simple, manual) O **Horizon** (fancy, visual).  
*Alt*: cron jobs (menos flexible).

**D7 — Monitoring**  
*Decisión*: logs básicos en Fase 1; APM (New Relic) en Fase 2 si needed.  
*Alt*: no monitoring (ciego a problemas).

---

## 4. Productos

```
📂 2026-12-04-performance-async/
├── proposal.md ✅
├── design.md (D1-D7)
├── specs/
│   ├── caching.md (strategy, invalidation)
│   ├── queues.md (jobs, workers)
│   ├── indexing.md (index strategy)
│   └── monitoring.md (logging, APM)
├── tasks.md (A-F)
└── apply-progress.md
```

---

## 5. Métricas de Éxito

| Criterio | Target | Medida |
|----------|--------|--------|
| Latencia p95 | < 100ms | GET /orders, /reservations |
| Cache hit rate | > 80% | Redis INFO stats |
| Queue throughput | > 100 jobs/min | Horizon dashboard |
| N+1 queries | 0 | Query log inspection |
| Job success rate | > 99% | Failed jobs queue empty |

---

## 6. Timeline

| Hito | Tiempo | Dependencia |
|------|--------|------------|
| Redis setup + cache | 1h | — |
| Queue jobs + workers | 1.5h | Redis ✓ |
| Event listeners | 1h | Jobs ✓ |
| Tests + benchmarks | 1h | Todos ✓ |
| Monitoring setup | 0.5h | Todos ✓ |
| **Total** | **5h** | **SDD1 + SDD2 completados** |

---

**Estado**: 🟡 **Listo para Design Review**  
**Crítico**: SÍ — resuelve problema de latencia del requerimiento
