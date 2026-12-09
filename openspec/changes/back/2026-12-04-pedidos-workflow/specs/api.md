# Spec — API REST: Endpoints de Pedidos

**SDD**: 2026-12-04-pedidos-workflow  
**Versión**: 1.0  
**Responsable**: D3 (workflow), D6 (validación)

---

## 1. Rutas Base

```
Base URL: /orders
Método: HTTP REST
Autenticación: Laravel auth (middleware)
Multi-tenant: BelongsToTenant trait (auto-filtra por tenant actual)
```

---

## 2. Endpoints CRUD

### 2.1 — GET /orders (Listar Pedidos)

**Descripción**: Obtener lista paginada de pedidos del tenant actual.

**Método**: `GET`  
**Ruta**: `/orders`

**Request**:
```
GET /orders?page=1&per_page=50&status=pending HTTP/1.1
Accept: application/json
```

**Query Parameters** (opcional):
- `page`: número de página (default: 1)
- `per_page`: items por página (default: 50, max: 100)
- `status`: filtrar por estado (pending|confirmed|shipped|delivered)
- `sort`: campo para ordenar (default: -created_at)

**Response (200 OK)**:
```json
{
  "data": [
    {
      "id": 1,
      "tenant_id": 1,
      "customer_name": "Juan Pérez",
      "quantity": 5,
      "total": "250.50",
      "status": "pending",
      "created_at": "2026-12-04T10:30:00Z",
      "updated_at": "2026-12-04T10:30:00Z"
    },
    {
      "id": 2,
      "tenant_id": 1,
      "customer_name": "María García",
      "quantity": 3,
      "total": "150.00",
      "status": "confirmed",
      "created_at": "2026-12-04T11:15:00Z",
      "updated_at": "2026-12-04T11:15:00Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 50,
    "total": 100,
    "last_page": 2
  }
}
```

**Controller**:
```php
// OrderController@index
public function index(Request $request)
{
    $query = Order::query();

    // Filtro por estado (opcional)
    if ($request->filled('status')) {
        $query->byStatus($request->status);
    }

    // Eager load para evitar N+1 (D5)
    $orders = $query
        ->with('tenant')
        ->recent()
        ->paginate($request->input('per_page', 50));

    return response()->json($orders);
}
```

---

### 2.2 — GET /orders/{id} (Obtener Pedido)

**Descripción**: Obtener detalles de un pedido específico.

**Método**: `GET`  
**Ruta**: `/orders/{id}`

**Request**:
```
GET /orders/1 HTTP/1.1
Accept: application/json
```

**Response (200 OK)**:
```json
{
  "id": 1,
  "tenant_id": 1,
  "customer_name": "Juan Pérez",
  "quantity": 5,
  "total": "250.50",
  "status": "pending",
  "created_at": "2026-12-04T10:30:00Z",
  "updated_at": "2026-12-04T10:30:00Z"
}
```

**Response (404 Not Found)**:
```json
{
  "message": "Order not found"
}
```

**Controller**:
```php
// OrderController@show
public function show(Order $order)
{
    return response()->json($order);
}
```

---

### 2.3 — POST /orders (Crear Pedido)

**Descripción**: Crear un nuevo pedido en el tenant actual.

**Método**: `POST`  
**Ruta**: `/orders`

**Request**:
```
POST /orders HTTP/1.1
Content-Type: application/json

{
  "customer_name": "Carlos López",
  "quantity": 10,
  "total": "500.00",
  "status": "pending"
}
```

**FormRequest** (Validación — D6):
```php
// StoreOrderRequest
public function rules(): array
{
    return [
        'customer_name' => ['required', 'string', 'max:255'],
        'quantity' => ['required', 'numeric', 'gt:0'], // greater than 0
        'total' => ['required', 'numeric', 'gt:0'],
        'status' => ['required', Rule::in(['pending', 'confirmed'])],
    ];
}
```

**Response (201 Created)**:
```json
{
  "id": 3,
  "tenant_id": 1,
  "customer_name": "Carlos López",
  "quantity": 10,
  "total": "500.00",
  "status": "pending",
  "created_at": "2026-12-04T12:00:00Z",
  "updated_at": "2026-12-04T12:00:00Z"
}
```

**Response (422 Unprocessable Entity)**:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "quantity": ["The quantity must be greater than 0."],
    "total": ["The total must be greater than 0."]
  }
}
```

**Controller**:
```php
// OrderController@store
public function store(StoreOrderRequest $request)
{
    $order = Order::create($request->validated());
    // tenant_id asignado automáticamente por BelongsToTenant trait (D4)

    return response()->json($order, 201);
}
```

---

### 2.4 — PUT /orders/{id}/status (Actualizar Estado)

**Descripción**: Cambiar estado de un pedido (con validación de transiciones — D3).

**Método**: `PUT`  
**Ruta**: `/orders/{id}/status`

**Request**:
```
PUT /orders/1/status HTTP/1.1
Content-Type: application/json

{
  "status": "confirmed"
}
```

**FormRequest** (Validación — D3, D6):
```php
// UpdateOrderStatusRequest
public function rules(): array
{
    return [
        'status' => [
            'required',
            'string',
            Rule::in(['pending', 'confirmed', 'shipped', 'delivered']),
            new ValidOrderStatusTransition($this->order),
        ],
    ];
}

// Custom Rule: ValidOrderStatusTransition
public function passes($attribute, $value)
{
    return $this->order->canTransitionTo($value);
}

public function message()
{
    return "Transición inválida desde {$this->order->status} hacia {$value}.";
}
```

**Response (200 OK)**:
```json
{
  "id": 1,
  "tenant_id": 1,
  "customer_name": "Juan Pérez",
  "quantity": 5,
  "total": "250.50",
  "status": "confirmed",
  "created_at": "2026-12-04T10:30:00Z",
  "updated_at": "2026-12-04T12:30:00Z"
}
```

**Response (422 Unprocessable Entity — Transición inválida)**:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "status": ["Transición inválida desde pending hacia delivered."]
  }
}
```

**Controller**:
```php
// OrderController@updateStatus
public function updateStatus(Order $order, UpdateOrderStatusRequest $request)
{
    $order->update($request->validated());

    return response()->json($order);
}
```

---

### 2.5 — DELETE /orders/{id} (Eliminar Pedido)

**Descripción**: Eliminar un pedido (solo admins o creador).

**Método**: `DELETE`  
**Ruta**: `/orders/{id}`

**Request**:
```
DELETE /orders/1 HTTP/1.1
```

**Response (204 No Content)**:
```
(sin body)
```

**Response (200 OK — alternativa)**:
```json
{
  "message": "Order deleted successfully"
}
```

**Controller**:
```php
// OrderController@destroy
public function destroy(Order $order)
{
    $order->delete();

    return response()->noContent(); // 204
    // o: return response()->json(['message' => 'Order deleted'], 200);
}
```

---

## 3. Códigos de Respuesta

| Código | Significado | Cuando |
|--------|------------|--------|
| 200 | OK | GET, PUT éxitoso |
| 201 | Created | POST éxitoso |
| 204 | No Content | DELETE éxitoso |
| 400 | Bad Request | Parámetro inválido |
| 404 | Not Found | Order no existe (filtrado por tenant) |
| 422 | Unprocessable Entity | Validación fallida (D6) |
| 500 | Server Error | Error interno |

---

## 4. Rutas en Laravel

```php
// routes/web.php o routes/api.php

Route::middleware('auth')->group(function () {
    Route::resource('orders', OrderController::class);
    Route::put('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');
});
```

---

## 5. Rutas Resumidas

```
GET    /orders                  → index   (listar)
GET    /orders/{id}             → show    (obtener)
POST   /orders                  → store   (crear)
PUT    /orders/{id}/status      → updateStatus (cambiar estado)
DELETE /orders/{id}             → destroy (eliminar)
```

---

## 6. Autenticación y Autorización

**Middleware**:
- `auth`: Usuario debe estar autenticado
- `BelongsToTenant` (trait en modelo): Filtra automáticamente por tenant actual

**Lógica**:
```php
// Middleware o Policy (Fase 2)
// Si Orders se pasan a través de Model Binding,
// BelongsToTenant garantiza que solo se pueden
// acceder órdenes del tenant actual.
```

---

## 7. OpenAPI (Swagger)

```yaml
openapi: 3.0.0
info:
  title: Orders API
  version: 1.0.0
paths:
  /orders:
    get:
      summary: List orders
      parameters:
        - name: status
          in: query
          schema:
            type: string
            enum: [pending, confirmed, shipped, delivered]
      responses:
        '200':
          description: List of orders
          content:
            application/json:
              schema:
                type: array
                items:
                  $ref: '#/components/schemas/Order'
    post:
      summary: Create order
      requestBody:
        required: true
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/OrderInput'
      responses:
        '201':
          description: Order created
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/Order'
        '422':
          description: Validation error

components:
  schemas:
    Order:
      type: object
      properties:
        id:
          type: integer
        tenant_id:
          type: integer
        customer_name:
          type: string
        quantity:
          type: integer
        total:
          type: number
        status:
          type: string
          enum: [pending, confirmed, shipped, delivered]
        created_at:
          type: string
          format: date-time
        updated_at:
          type: string
          format: date-time

    OrderInput:
      type: object
      required: [customer_name, quantity, total, status]
      properties:
        customer_name:
          type: string
          maxLength: 255
        quantity:
          type: integer
          minimum: 1
        total:
          type: number
          minimum: 0.01
        status:
          type: string
          enum: [pending, confirmed]
```

---

**Próximos**: `specs/workflow.md` (transiciones), `specs/performance.md` (optimizaciones)
