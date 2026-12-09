# SDD — Sistema de Procesamiento de Pedidos y Reservas

**Fecha:** 2026-12-04  
**Autor:** Andy Alejandro  
**Materia:** Framework Programación Web (Caso Práctico 4)  
**Tutor:** Ing. Carlos Eduardo Muñoz Mendoza

---

## 1. Propuesta Ejecutiva

### Qué se propone
Desarrollar un **subsistema integral de procesamiento de pedidos/reservas** dentro de la aplicación SaaS multi-tenant (unidad3-saas-demo), que permita:
- **Crear, leer, actualizar, eliminar** pedidos en contexto multi-tenant
- **Gestionar flujos de trabajo** (workflow states: pending → confirmed → shipped → delivered)
- **Validar reglas de negocio** (cantidad, total, estado válido, transiciones permitidas)
- **Optimizar latencia** de lectura (N+1 queries, caching, indexing)

### Por qué es necesario
1. **Cierre académico**: Unidad 3 — aplicación práctica de API REST, transacciones, y optimización en contexto real
2. **Capacidades pendientes**: Sistema SaaS actual tiene Projects/Tasks/Contacts, **falta procesamiento de pedidos**
3. **Performance crítica**: Requerimiento menciona "latencia al levantar" → necesita estrategia de caching y queries optimizadas

### Usuarios / Casos de Uso
- **Admin de Tenant**: crear, actualizar, eliminar pedidos; cambiar estado
- **Dashboard**: listar pedidos activos, contar por estado, mostrar totales
- **API externa**: consumir endpoints de pedidos (GET lista, GET por id, POST crear, PUT estado, DELETE)

---

## 2. Alcance (Scope)

### Incluye (In Scope)
- **Modelo de datos**: tabla `orders` con campos: id, tenant_id, customer, quantity, total, status, created_at, updated_at
- **Estados de workflow**: pending, confirmed, shipped, delivered (enum o campo string)
- **Validaciones**: quantity > 0, total > 0, transiciones de estado válidas
- **Controllers REST**: OrderController (index, show, store, update, destroy)
- **Rutas**: /api/tenant/{id}/orders (CRUD)
- **Aislamiento multi-tenant**: BelongsToTenant trait en modelo Order
- **Tests de validación**: 422 en violación de reglas, 200 en success, 404 en not found
- **Optimizaciones**:
  - Eager loading (con relationships)
  - Database indexes en tenant_id, status, created_at
  - Query caching para listados (opcional, según D7)

### Excluye (Out of Scope)
- Integración con pasarela de pago (payment gateway)
- Notificaciones por email
- Reportes gráficos avanzados
- Autenticación/autorización nuevas (reutiliza middleware existente)
- Migraciones de datos históricos

---

## 3. Decisiones de Diseño (D1-D7)

**D1 — Entidad Order vs OrderLine**  
*Decisión*: una sola tabla `orders` con qty y total por pedido (no desglose de items).  
*Alternativa rechazada*: order + order_items (incrementa complejidad, out of scope inicial).

**D2 — Campo status: enum vs string**  
*Decisión*: string con validación Pydantic/Laravel (pending|confirmed|shipped|delivered).  
*Alternativa rechazada*: enum PGSQL (menos flexible para cambios futuros en curso).

**D3 — Transiciones de estado permitidas**  
*Decisión*: gráfo dirigido: pending → confirmed, confirmed → shipped, shipped → delivered. Reverso solo admin.  
*Alternativa rechazada*: cualquier transición permitida (riesgo de inconsistencia de datos).

**D4 — Aislamiento multi-tenant**  
*Decisión*: reutilizar BelongsToTenant trait (auto-filtra tenant_id en queries, auto-asigna en create).  
*Alternativa rechazada*: validar tenant_id en controller (duplica lógica, riesgo de fuga de datos).

**D5 — N+1 queries**  
*Decisión*: usar eager loading (with(['tenant', 'user'])) en listados; índices en tenant_id + status.  
*Alternativa rechazada*: lazy loading + cache (más complejo para caso básico).

**D6 — Validación de cantidad y total**  
*Decisión*: FormRequest + Laravel Validator (required, numeric, gt:0).  
*Alternativa rechazada*: validar en modelo (tard vía event, menos reutilizable).

**D7 — Caching de listados**  
*Decisión*: Redis cache-aside con invalidación en create/update/delete (optional, implementar si tiempo).  
*Alternativa rechazada*: Eloquent caching (menos control, overhead de invalidación).

---

## 4. Productos Entregables

```
📂 openspec/changes/back/2026-12-04-pedidos-workflow/
├── proposal.md ✅ (este archivo)
├── design.md (D1-D7 con detalle técnico)
├── specs/
│   ├── model.md (Order schema, relaciones)
│   ├── api.md (endpoints CRUD, request/response)
│   ├── performance.md (indexing, eager loading, caching)
│   └── workflow.md (transiciones válidas, diagrama de estados)
├── tasks.md (A-F, hitos concretos)
└── apply-progress.md (template para builder)
```

---

## 5. Métricas de Éxito

| Criterio | Métrica |
|----------|---------|
| Funcionalidad | CRUD completo; transiciones válidas; 422 en violación |
| Performance | <100ms en listado de 1000 pedidos; índices presentes |
| Aislamiento | cada tenant ve solo sus pedidos; no fuga de datos |
| Testing | 15+ tests (validación, transiciones, aislamiento) |
| Documentación | OpenAPI generado; specs en openspec/ |

---

## 6. Próximos Pasos

1. **Feedback de Arquitecto** (Design Review)  
   - Validar D1-D7 contra requerimientos académicos
   - Confirmar performance targets

2. **Autorización de Builder** (02-builder-sdd)  
   - Leer design.md + specs/*.md
   - Ejecutar tasks A-F en orden
   - Registrar progreso en apply-progress.md

3. **Verificación** (03-verify-sdd)  
   - Correr tests
   - Validar endpoints con Postman/curl
   - Confirmar indexing y eager loading

---

**Estado**: 🟡 **Listo para Design Review**  
**Documento creado**: 2026-12-04  
**Revisor designado**: (Aguardando feedback)
