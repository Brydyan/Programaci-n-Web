# saas-pedidos-api

API multi-tenant de pedidos — **FastAPI + Pydantic**. Prototipo de la materia
**FRAMEWORK PROGRAMACIÓN WEB**.

| | |
|---|---|
| **Autor** | Andy Bryan Alejandro Vera |
| **Tutor** | Ing. Carlos Eduardo Muñoz Mendoza |
| **Materia** | FRAMEWORK PROGRAMACIÓN WEB |

## Endpoints

Todos bajo `/api/{tenant_id}/pedidos`, con partición de datos por tenant.

| Método | Ruta | Descripción |
|---|---|---|
| `GET` | `/` | Estado del servicio |
| `GET` | `/api/{tenant_id}/pedidos` | Listar pedidos del tenant |
| `GET` | `/api/{tenant_id}/pedidos/{pedido_id}` | Obtener un pedido |
| `POST` | `/api/{tenant_id}/pedidos` | Registrar un pedido (validado) |
| `PUT` | `/api/{tenant_id}/pedidos/{pedido_id}/estado` | Cambiar el estado |
| `DELETE` | `/api/{tenant_id}/pedidos/{pedido_id}` | Eliminar un pedido |

**Validación** (Pydantic, respuesta **422**): `cantidad > 0`, `total > 0`, estado dentro del catálogo
`Pendiente | Pagado | Enviado | Cancelado`, y cuerpo del `PUT` con `extra="forbid"`.

**Aislamiento**: un `pedido_id` que no existe en el tenant responde **404** y nunca toca los datos de
otro tenant. Ojo: el aislamiento es *partición de datos*, no una frontera de seguridad (no hay auth).

## Ejecutar

```bash
uv sync
.venv/bin/uvicorn main:app --reload --port 8000
```

- Documentación interactiva: <http://127.0.0.1:8000/docs> (Swagger UI) y `/redoc`
- OpenAPI: <http://127.0.0.1:8000/openapi.json>

## Tests

```bash
.venv/bin/pytest -q     # 17 tests: validación, mutaciones, aislamiento y regresión
```

## Documentación del proyecto

- Informe comparativo (MVC / MVT / API-First), 2 páginas: [`../docs/informe/informe-comparativo.pdf`](../docs/informe/informe-comparativo.pdf)
- Evidencia de `/docs` y transcripción de pruebas: [`../docs/capturas/`](../docs/capturas/)
- SDD con decisiones, specs y tareas: [`../openspec/changes/back/2026-11-17-pedidos-mutaciones-validacion/`](../openspec/changes/back/2026-11-17-pedidos-mutaciones-validacion/)
