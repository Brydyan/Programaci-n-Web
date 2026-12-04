# Tasks — Hitos de Implementación

**SDD**: 2026-12-04-pedidos-workflow  
**Total Tasks**: A-F (6 hitos)  
**Tiempo estimado**: 4-6 horas (Fase 1 + Fase 2)

---

## Resumen Ejecutivo

```
A. Database: Migration + Indexes          [1h]
B. Models: Order + BelongsToTenant        [0.5h]
C. Controllers: CRUD + Validación         [1.5h]
D. Routes + Tests: API + Workflow         [1h]
E. Performance: Eager Loading + Verify    [0.5h]
F. Documentation: OpenAPI + README         [1h]

Fase 2 (Optional):
  G. Caching: Redis cache-aside + invalidation [1h]
```

---

## Task A — Database: Migration + Indexes

**Dependencias**: Nada  
**Specs**: `specs/model.md` (schema)  
**Output**: `database/migrations/YYYY_MM_DD_HHmmss_create_orders_table.php`

### Checklist
- [ ] Crear migration con comando: `php artisan make:migration create_orders_table`
- [ ] Tabla `orders` con campos: id, tenant_id, customer_name, quantity, total, status, timestamps
- [ ] Índices (D5):
  - [ ] idx_orders_tenant_id (tenant_id)
  - [ ] idx_orders_status (status)
  - [ ] idx_orders_created_at (created_at DESC)
  - [ ] idx_orders_tenant_status (composite: tenant_id, status, created_at DESC)
- [ ] Foreign key: tenant_id → tenants(id) ON DELETE CASCADE
- [ ] Correr: `php artisan migrate`
- [ ] Verificar en BD: `SHOW INDEXES FROM orders;` (4 índices presentes)

### Criterios de Aceptación
- Tabla existe en BD
- 4 índices confirmados con SHOW INDEXES
- Migrate reversible (rollback funciona)

---

## Task B — Models: Order + Factory

**Dependencias**: Task A  
**Specs**: `specs/model.md` (modelo, relaciones, validaciones)  
**Output**:
  - `app/Models/Order.php`
  - `database/factories/OrderFactory.php`

### Checklist
- [ ] Crear modelo: `php artisan make:model Order -m` (ya existe migration)
- [ ] Usar trait `BelongsToTenant` (D4)
- [ ] Fillable: ['customer_name', 'quantity', 'total', 'status']
- [ ] Casts: quantity→int, total→decimal:2, status→string
- [ ] Método: `canTransitionTo($newStatus)` (D3)
- [ ] Scope: `byStatus($status)`, `recent()`
- [ ] Crear factory: `php artisan make:factory OrderFactory`
- [ ] Factory genera: tenant_id, customer_name, quantity, total, status aleatorios
- [ ] Factory helpers: `pending()`, `confirmed()` (para tests)
- [ ] Test factory: `Order::factory(5)->create()` debe funcionar

### Criterios de Aceptación
- Modelo compila sin errores
- Traits cargados correctamente
- canTransitionTo() retorna bool correcto
- Factory genera órdenes válidas

---

## Task C — Controllers: CRUD + FormRequests

**Dependencias**: Task B  
**Specs**: `specs/api.md` (endpoints), `specs/workflow.md` (validaciones)  
**Output**:
  - `app/Http/Controllers/OrderController.php`
  - `app/Http/Requests/StoreOrderRequest.php`
  - `app/Http/Requests/UpdateOrderStatusRequest.php`
  - `app/Rules/ValidOrderStatusTransition.php`

### Checklist
- [ ] Crear controller: `php artisan make:controller OrderController --resource`
- [ ] Implementar index():
  - [ ] With(['tenant']) eager loading (D5)
  - [ ] Filtro opcional por status
  - [ ] Paginación (50 items)
  - [ ] Response JSON con pagination
- [ ] Implementar show(Order $order):
  - [ ] Retorna Order JSON
  - [ ] 404 si no existe (auto por Route Model Binding)
- [ ] Implementar store(StoreOrderRequest $request):
  - [ ] Crear StoreOrderRequest con rules (D6)
  - [ ] Validar: customer_name (required, string, max:255)
  - [ ] Validar: quantity (required, numeric, gt:0)
  - [ ] Validar: total (required, numeric, gt:0)
  - [ ] Validar: status in ['pending', 'confirmed']
  - [ ] Order::create() (tenant_id auto-asignado por BelongsToTenant)
  - [ ] Response 201 Created
- [ ] Implementar updateStatus(Order $order, UpdateOrderStatusRequest $request):
  - [ ] Crear UpdateOrderStatusRequest con rules (D3, D6)
  - [ ] Validar status in ['pending', 'confirmed', 'shipped', 'delivered']
  - [ ] Custom rule: ValidOrderStatusTransition (revisa canTransitionTo)
  - [ ] $order->update($request->validated())
  - [ ] Response 200 OK
- [ ] Implementar destroy(Order $order):
  - [ ] $order->delete()
  - [ ] Response 204 No Content
- [ ] Test cada método con curl/Postman (ver `specs/api.md`)

### Criterios de Aceptación
- Todos 5 métodos responden con HTTP codes correctos
- Validaciones retornan 422 en violación (FormRequest)
- Transiciones inválidas retornan 422 (Custom Rule)
- Eager loading activo (verificar con query log)

---

## Task D — Routes + Tests: API + Workflow

**Dependencias**: Task C  
**Specs**: `specs/api.md` (rutas), `specs/workflow.md` (transiciones)  
**Output**:
  - Rutas actualizadas en `routes/web.php` o `routes/api.php`
  - `tests/Feature/OrderTest.php` (CRUD)
  - `tests/Feature/OrderWorkflowTest.php` (transiciones)

### Checklist
- [ ] Registrar rutas:
  ```php
  Route::middleware('auth')->group(function () {
      Route::resource('orders', OrderController::class);
      Route::put('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
  });
  ```
- [ ] Crear test suite OrderTest.php:
  - [ ] test_index_returns_orders (GET /orders → 200, paginado)
  - [ ] test_index_filters_by_status (GET /orders?status=pending → filtra)
  - [ ] test_show_returns_order (GET /orders/{id} → 200)
  - [ ] test_show_404_not_found (GET /orders/{invalid_id} → 404)
  - [ ] test_store_creates_order (POST /orders → 201)
  - [ ] test_store_validates_quantity (POST /orders, qty=0 → 422)
  - [ ] test_store_validates_total (POST /orders, total=0 → 422)
  - [ ] test_destroy_deletes_order (DELETE /orders/{id} → 204)
  - [ ] test_tenant_isolation (order de otro tenant no accesible)
- [ ] Crear test suite OrderWorkflowTest.php:
  - [ ] test_pending_to_confirmed (✅ válida)
  - [ ] test_pending_to_shipped_fails (❌ inválida, 422)
  - [ ] test_confirmed_to_shipped (✅ válida)
  - [ ] test_shipped_to_delivered (✅ válida)
  - [ ] test_delivered_is_final (❌ no transiciones)
  - [ ] test_invalid_status_fails (❌ typo, 422)
- [ ] Correr tests: `php artisan test tests/Feature/OrderTest.php`
- [ ] Correr tests: `php artisan test tests/Feature/OrderWorkflowTest.php`
- [ ] Todos los tests PASS

### Criterios de Aceptación
- 15+ tests pasan
- Coverage > 80% de OrderController
- Transiciones validadas correctamente
- Aislamiento multi-tenant confirmado

---

## Task E — Performance: Eager Loading + Verify

**Dependencias**: Task D  
**Specs**: `specs/performance.md` (optimizaciones)  
**Output**: Verificación de índices + eager loading

### Checklist
- [ ] Verificar índices en BD:
  ```sql
  SHOW INDEXES FROM orders;
  -- Debe listar 4: idx_tenant_id, idx_status, idx_created_at, idx_tenant_status
  ```
- [ ] Verificar eager loading en OrderController:
  - [ ] index() usa `with('tenant')` ✓
  - [ ] No hay lazy loading (no queries adicionales)
- [ ] Query log check:
  - [ ] `GET /orders` → máximo 2 queries (1 orders, 1 tenants)
  - [ ] `GET /orders?status=pending` → máximo 2 queries (con where)
- [ ] Latency benchmark (en desarrollo):
  - [ ] Crear 1000 órdenes: `Order::factory(1000)->create()`
  - [ ] Medir `GET /orders`: debe ser < 100ms (con índices)
  - [ ] Sin índices (rollback, test): > 500ms (demostración de mejora)
- [ ] Documentar resultados en `apply-progress.md`

### Criterios de Aceptación
- Índices confirmados presentes
- Query count ≤ 2 en listado
- Latencia < 100ms con 1000 registros
- Benchmarks documentados

---

## Task F — Documentation: OpenAPI + README

**Dependencias**: Task E  
**Specs**: `specs/api.md` (OpenAPI schema)  
**Output**:
  - `openapi.yaml` (esquema API)
  - `docs/ORDERS_API.md` (guía de usuario)
  - Actualizar `README.md` del proyecto

### Checklist
- [ ] Generar OpenAPI schema (ver `specs/api.md` sección 7)
  - [ ] Endpoints: GET /orders, GET /orders/{id}, POST /orders, PUT /orders/{id}/status, DELETE /orders/{id}
  - [ ] Componentes: Order schema, OrderInput schema
  - [ ] Validaciones y códigos HTTP documentados
- [ ] Crear `docs/ORDERS_API.md`:
  - [ ] Resumen de API
  - [ ] Ejemplos de curl/HTTP
  - [ ] Tablas de transiciones (desde `specs/workflow.md`)
  - [ ] Error codes y mensajes
- [ ] Actualizar README.md:
  - [ ] Agregar sección "Order Management API"
  - [ ] Link a `docs/ORDERS_API.md`
  - [ ] Link a `openapi.yaml`
- [ ] Verificar OpenAPI con validador online (swagger.io)

### Criterios de Aceptación
- OpenAPI válido (sin errores de schema)
- Documentación clara y con ejemplos
- README actualizado

---

## Fase 2 (Opcional) — Task G: Caching

**Dependencias**: Task E  
**Specs**: `specs/performance.md` (Fase 2: Caching)  
**Implementar si**: Performance targets no se alcanzan con Fase 1

### Checklist
- [ ] Configurar Redis (config/cache.php)
- [ ] Implementar Cache::remember() en OrderController@index()
- [ ] Invalidar caché en Order events (booted())
- [ ] Test cache hit/miss behavior
- [ ] Verificar latencia: caché hit < 10ms
- [ ] Documentar TTL strategy

### Criterios de Aceptación
- Cache hit rate > 80%
- Latencia hit < 10ms
- Invalidación automática funciona

---

## Timeline & Estimates

| Task | Horas | Hito |
|------|-------|------|
| A | 1.0 | Migration + Indexes |
| B | 0.5 | Model + Factory |
| C | 1.5 | Controllers + Validation |
| D | 1.0 | Routes + Tests (15+) |
| E | 0.5 | Performance Verify |
| F | 1.0 | Documentation |
| **Total Fase 1** | **5.5h** | **MVP Funcional** |
| G | 1.0 | Caching (Fase 2) |
| **Total + G** | **6.5h** | **Optimizado** |

---

## Handoff al Builder

**Leer antes de empezar**:
1. `proposal.md` — scope y decisiones
2. `design.md` — D1-D7 en detalle
3. Esta `tasks.md` — hitos concretos

**Pasos**:
1. Ejecutar Task A → Task F en orden
2. Registrar progreso en `apply-progress.md` (template abajo)
3. Después de cada task, correr tests locales
4. Push a rama feature: `git commit -m "task-X: description"`

**Entrada a Verify**:
- Todos tasks A-F completados
- Tests pasan
- Documentación actualizada
- Listo para `/03-verify-sdd`

---

## Template de Progreso

Ver `apply-progress.md` (próximo archivo).
