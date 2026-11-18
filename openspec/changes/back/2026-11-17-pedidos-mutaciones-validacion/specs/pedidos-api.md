# Spec — API de pedidos (dominio Pedido, multi-tenant)

**SDD**: `2026-11-17-pedidos-mutaciones-validacion` · **Archivo objetivo**: `saas-pedidos-api/main.py`

---

## 1. Modelo de dominio

```python
Pedido = {
    "id": int,              # único dentro del tenant
    "cliente_final": str,
    "producto": list[str],  # normalizado (ver design.md D3)
    "cantidad": int,        # > 0
    "total": float,         # > 0
    "estado": str,          # Literal["Pendiente","Pagado","Enviado","Cancelado"]
}
```

**Invariantes**

| ID | Invariante |
|---|---|
| I-1 | `id` es único **dentro** del tenant; ids se repiten entre tenants sin colisión. |
| I-2 | `cantidad > 0` y `total > 0` en todo pedido persistido (entrada y salida). |
| I-3 | `estado` pertenece al catálogo `Pendiente \| Pagado \| Enviado \| Cancelado`. |
| I-4 | Un pedido solo es visible/mutable por su propio `tenant_id`. |
| I-5 | `producto` es lista no vacía de strings. |

## 2. Modelos Pydantic

```python
from typing import Literal
from pydantic import BaseModel, ConfigDict, Field

EstadoPedido = Literal["Pendiente", "Pagado", "Enviado", "Cancelado"]

class PedidoEntrada(BaseModel):
    cliente_final: str = Field(min_length=1, max_length=120, description="Nombre del cliente que recibe el pedido")
    producto: list[str] = Field(min_length=1, description="Productos del pedido")
    cantidad: int = Field(gt=0, description="Unidades del producto; debe ser mayor que 0")
    total: float = Field(gt=0, allow_inf_nan=False, description="Importe total; debe ser mayor que 0")

class PedidoEstadoEntrada(BaseModel):
    model_config = ConfigDict(extra="forbid")
    estado: EstadoPedido = Field(description="Nuevo estado del pedido")

class PedidoSalida(BaseModel):
    id: int
    cliente_final: str
    producto: list[str]
    cantidad: int
    total: float
    estado: EstadoPedido
```

**Reglas de validación (contrato duro)**

| Regla | Campo | Restricción | Respuesta si se viola |
|---|---|---|---|
| V-1 | `cantidad` | `gt=0` | 422 `detail[].type = "greater_than"` |
| V-2 | `total` | `gt=0` | 422 `detail[].type = "greater_than"` |
| V-3 | `total` | `allow_inf_nan=False` | 422 (rechaza `inf`/`NaN`) |
| V-4 | `producto` | `min_length=1` | 422 |
| V-5 | `cliente_final` | `min_length=1`, `max_length=120` | 422 |
| V-6 | `estado` | `Literal` del catálogo | 422 `detail[].type = "literal_error"` |
| V-7 | body del PUT | `extra="forbid"` | 422 `detail[].type = "extra_forbidden"` |

> Nota: `NaN` ya queda fuera por `gt=0` (la comparación `NaN > 0` es falsa). `allow_inf_nan=False` cierra
> explícitamente `inf` (que sí pasa `gt=0`) y hace la regla inequívoca para quien lea el schema.

**Estado 422 (ejemplo real de FastAPI/Pydantic v2)**

```json
{
  "detail": [
    {
      "type": "greater_than",
      "loc": ["body", "cantidad"],
      "msg": "Input should be greater than 0",
      "input": 0,
      "ctx": { "gt": 0 }
    }
  ]
}
```

## 3. Datos semilla

```python
BD_MEMORIA_PEDIDOS = {
    "tienda_norte": [
        {"id": 1, "cliente_final": "Juan Pérez",   "producto": ["Laptop"],      "cantidad": 1, "total": 1000.0, "estado": "Pendiente"},
        {"id": 2, "cliente_final": "Ana Gómez",    "producto": ["Tablet"],      "cantidad": 3, "total": 500.0,  "estado": "Enviado"},
        {"id": 3, "cliente_final": "Luis Martínez","producto": ["Auriculares"], "cantidad": 5, "total": 250.0,  "estado": "Cancelado"}
    ],
    "tienda_sur": [
        {"id": 1, "cliente_final": "María López",  "producto": ["Smartphone"],  "cantidad": 2, "total": 1200.0, "estado": "Pagado"},
        {"id": 2, "cliente_final": "Carlos Ruiz",  "producto": ["Monitor"],     "cantidad": 1, "total": 300.0,  "estado": "Pendiente"},
        {"id": 3, "cliente_final": "Sofía Torres", "producto": ["Teclado"],     "cantidad": 4, "total": 200.0,  "estado": "Enviado"}
    ]
}
```

## 4. Endpoints

### 4.0 `GET /`

Respuesta 200:

```json
{"servicio": "SaaS Pedidos Activos", "arquitectura": "Multitenant API-first / JSON Puro", "version": "1.0.0"}
```

### 4.1 `GET /api/{tenant_id}/pedidos`

- 200 → `{"tenant_id": "tienda_norte", "pedidos": [ ... ]}`
- 404 → `{"detail": "Tenant no encontrado"}`

### 4.2 `GET /api/{tenant_id}/pedidos/{pedido_id}`

- 200 → `{"tenant_id": "tienda_norte", "pedido": {...}}`
- 404 → `{"detail": "Pedido no encontrado"}` (o `"Tenant no encontrado"`)

> Corrección requerida (R3): el `raise` de 404 va **después** del `for`, no dentro del bucle.

### 4.3 `POST /api/{tenant_id}/pedidos` — registro validado

**Request** (`PedidoEntrada`):

```json
{"cliente_final": "Andrea Ríos", "producto": ["Teclado mecánico"], "cantidad": 2, "total": 150.0}
```

**201**:

```json
{
  "tenant_id": "tienda_norte",
  "pedido": {"id": 4, "cliente_final": "Andrea Ríos", "producto": ["Teclado mecánico"], "cantidad": 2, "total": 150.0, "estado": "Pendiente"}
}
```

- 404 → tenant inexistente
- 422 → `cantidad <= 0` o `total <= 0` o resto de V-1..V-5
- `id` generado = `max(ids del tenant) + 1`; `estado` inicial = `"Pendiente"`

### 4.4 `PUT /api/{tenant_id}/pedidos/{pedido_id}/estado` — cambio de estado

**Request** (`PedidoEstadoEntrada`):

```json
{"estado": "Pagado"}
```

**200**:

```json
{
  "tenant_id": "tienda_norte",
  "pedido": {"id": 1, "cliente_final": "Juan Pérez", "producto": ["Laptop"], "cantidad": 1, "total": 1000.0, "estado": "Pagado"}
}
```

| Caso | Código | `detail` |
|---|---|---|
| Estado del catálogo | 200 | — |
| Estado fuera de catálogo (`"Enviad"`, `"pedido"`) | **422** | `literal_error` de Pydantic |
| Body con clave extra (`{"estdo": "Pagado"}`) | **422** | `extra_forbidden` |
| Body vacío `{}` | 422 | `missing` |
| `pedido_id` no existe en ese tenant | 404 | `"Pedido no encontrado"` |
| `pedido_id` existe **solo en otro** tenant | 404 | `"Pedido no encontrado"` (no se revela existencia) |
| Tenant inexistente | 404 | `"Tenant no encontrado"` |

**Idempotencia**: repetir el `PUT` con el mismo estado → 200 (mismo estado, sin error).

### 4.5 `DELETE /api/{tenant_id}/pedidos/{pedido_id}` — eliminación aislada

**200**:

```json
{"tenant_id": "tienda_norte", "pedido_id": 1, "mensaje": "Pedido eliminado"}
```

| Caso | Código | `detail` |
|---|---|---|
| Pedido existente en el tenant | 200 | — (cuerpo de confirmación) |
| Repetir el `DELETE` | 404 | `"Pedido no encontrado"` |
| `pedido_id` que existe **solo en otro** tenant | 404 | `"Pedido no encontrado"`; **el pedido del dueño sigue intacto** |
| Tenant inexistente | 404 | `"Tenant no encontrado"` |

## 5. Reglas de aislamiento multi-tenant

| ID | Regla | Verificación |
|---|---|---|
| A-1 | Toda lectura/escritura/borrado resuelve el pedido **dentro** de `BD_MEMORIA_PEDIDOS[tenant_id]`. | T13, T16 |
| A-2 | Un `pedido_id` que no existe en ese tenant (aunque exista en otro) → **404**, nunca 403/200 (no se filtra la existencia). | T9, T12 |
| A-3 | Un `DELETE` dirigido a un id ajeno al tenant → **404** y **no** modifica la colección del tenant propietario. | T12 |
| A-4 | `POST` inserta solo en la lista del tenant de la URL. | T5, T16 |
| A-5 | El `id` generado es local al tenant y no colisiona con otros tenants. | T5, T12b |
| A-6 | No existe ninguna ruta global `/api/pedidos` sin `tenant_id`. | Revisión de `main.py` |

> **Semántica del id local (D2).** Cada tenant tiene su propio espacio de ids, así que `tienda_sur/pedidos/1`
> resuelve el pedido **1 de tienda_sur**, no el pedido 1 de tienda_norte. Por eso el aislamiento se verifica
> con ids que **solo existen en un tenant** (p. ej. el 4 creado por un `POST` en `tienda_norte`), que deben
> dar 404 vía `tienda_sur` sin tocar el pedido del dueño (T9, T12), y con el caso espejo de que borrar el
> id 1 en un tenant no afecta al id 1 del otro (T12b).

**Límite declarado**: el aislamiento es **partición de datos**, no frontera de seguridad. No hay
autenticación; conocer un `tenant_id` da acceso a sus pedidos (design.md D9).

## 6. Seed y estado por defecto

| Aspecto | Definición |
|---|---|
| Tenants | `tienda_norte`, `tienda_sur` |
| Pedidos por tenant | 3 (ids 1, 2, 3) |
| Estados usados | Pendiente, Pagado, Enviado, Cancelado |
| Catálogo de estados | Los 4 anteriores |
| Estado inicial de un pedido creado | `Pendiente` |

## 7. Evidencia en `/docs`

Requisitos que debe cumplir la documentación interactiva:

1. Las 6 rutas visibles (incluye `GET /`) con método, resumen y `response_model`.
2. `PedidoEntrada` con los mínimos mostrados en el schema (`gt=0` en `cantidad` y `total`).
3. `PedidoEstadoEntrada` con **enum visible** de los 4 estados.
4. Sección de **Errores de validación** por defecto de FastAPI (botón "Try it out" → 422 con detalle).
5. Ejemplos de request/response ejecutables que generen las capturas del informe.
