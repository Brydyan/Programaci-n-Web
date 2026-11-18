# SDD — Mutaciones de pedidos (estado / eliminación), validación estricta e informe comparativo

**Proyecto**: `saas-pedidos-api` (FastAPI, multi-tenant en memoria)
**Fecha**: 2026-11-17
**Tipo**: SDD (nuevo trabajo + cambio de contrato de API → línea roja #2 de `01-qa-review`)

---

## Propuesta

### Objetivo

Cerrar el contrato CRUD del recurso `pedido` en `saas-pedidos-api/main.py` y dejar evidencia
verificable de la arquitectura API-First, en tres bloques:

1. **Mutaciones** — `PUT /api/{tenant_id}/pedidos/{pedido_id}/estado` y
   `DELETE /api/{tenant_id}/pedidos/{pedido_id}`, con aislamiento estricto por tienda.
2. **Validación de entrada** — reglas Pydantic que impiden registrar pedidos con
   `cantidad <= 0` o `total <= 0` (422 automático, sin lógica manual dispersa).
3. **Informe de 2 páginas** (portada + contenido) — cuadro comparativo propio entre **MVC Clásico**, **MVT (Django)** y
   **API-First (FastAPI)**, respaldado por capturas reales de la documentación interactiva `/docs`.

### Por qué

Hoy la API solo expone lectura (`GET`). El recurso no se puede crear, cambiar ni eliminar, por lo que
no hay superficie de escritura que pueda:

- demostrar aislamiento multi-tenant en mutaciones (el riesgo real del modelo multi-tienda),
- ejercitar reglas de validación de dominio,
- documentar en `/docs` (evidencia exigida por la rúbrica).

Además existe un **defecto latente** en el `GET` por id (el `raise HTTPException(404)` está dentro del
`for`, por lo que responde 404 ante el primer pedido que no coincide). Se corrige en el mismo alcance
porque toca exactamente la función de resolución `tenant → pedido` que reutilizarán PUT y DELETE.

### Usuarios

- **Docente / rúbrica**: evalúa completitud del CRUD, validación y evidencia `/docs`.
- **Equipo de desarrollo**: consume la API y la plantilla de tests como contrato de referencia.

### Alcance

**Incluye**

| # | Entregable | Ubicación |
|---|---|---|
| 1 | Modelos Pydantic de entrada/salida + reglas `gt=0` | `saas-pedidos-api/main.py` |
| 2 | `POST /api/{tenant_id}/pedidos` (registro con validación) | `saas-pedidos-api/main.py` |
| 3 | `PUT /api/{tenant_id}/pedidos/{pedido_id}/estado` | `saas-pedidos-api/main.py` |
| 4 | `DELETE /api/{tenant_id}/pedidos/{pedido_id}` | `saas-pedidos-api/main.py` |
| 5 | Helper único de resolución `tenant → pedido` (aislamiento) | `saas-pedidos-api/main.py` |
| 6 | Corrección del `GET` por id (404 fuera del `for`) | `saas-pedidos-api/main.py` |
| 7 | Suite de pruebas automatizadas (pytest + TestClient) | `saas-pedidos-api/tests/test_pedidos.py` |
| 8 | Capturas reales de `/docs` (Swagger UI) | `docs/capturas/*.png` |
| 9 | Informe de 2 páginas (portada + contenido; MD + PDF) con cuadro comparativo | `docs/informe/informe-comparativo.md` / `.pdf` |

**Fuera de alcance** (se documenta, no se implementa)

- Persistencia real (SQLAlchemy / Postgres). El almacenamiento sigue en memoria, es un prototipo.
- Autenticación/autorización real por tenant (JWT). El aislamiento es **por partición de datos**,
  no una frontera de seguridad; se deja explícito en el informe.
- Paginación, filtros, ordenamiento, `PATCH`, versionado de API.
- Matriz de transiciones de estado (ver `design.md` → D4).
- Frontend o migración de otros proyectos del repo.

### Criterios de éxito (verificables)

- [ ] `PUT .../estado` con estado válido → **200** y devuelve el pedido con el estado actualizado.
- [ ] `PUT .../estado` con estado fuera del catálogo → **422** (no 400 manual).
- [ ] `DELETE .../{pedido_id}` → **200** y el pedido desaparece del `GET` del tenant.
- [ ] `DELETE` repetido → **404** (idempotencia por recurso, no de operación).
- [ ] `POST` con `cantidad = 0` o `cantidad = -3` → **422**.
- [ ] `POST` con `total = 0` o `total = -10` → **422**.
- [ ] `POST` válido → **201**, y el nuevo pedido aparece en el `GET` del tenant.
- [ ] Aislamiento: un `pedido_id` que **solo existe en `tienda_norte`** (p. ej. el 4 creado por un `POST`)
      responde **404** vía `tienda_sur` en GET, PUT y DELETE, y el pedido del tenant dueño queda intacto.
- [ ] Tenant inexistente → **404** `Tenant no encontrado` en las 5 rutas.
- [ ] `/docs` lista los 5 endpoints con schemas, restricciones de enum y ejemplos ejecutables.
- [ ] Suite de pruebas verde (`pytest`).
- [ ] Informe de **2 páginas** (1 portada + 1 de contenido) con las 3 columnas comparativas y ≥2 capturas de `/docs`.

### Riesgos y mitigaciones

| # | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R1 | Almacenamiento en memoria: reinicio pierde datos | Medio | Aceptado (prototipo). Nota explícita en informe. |
| R2 | Normalizar `producto` de `str` a `list[str]` cambia la forma de respuestas `GET` ya existentes | Medio | Cambio documentado en propuesta + D3; verificado por tests. Alternativa descartada: mantener `str` y que el `POST` difiera del `GET` (contrato inconsistente). |
| R3 | Defecto preexistente en `GET` por id | Bajo | Corregido en tarea B4, con test de regresión. |
| R4 | "Aislamiento" no es frontera de seguridad (sin auth) | Alto a futuro | Declarado como límite del prototipo en el informe; no se vende como seguridad. |
| R5 | Capturas de `/docs` dependen de entorno gráfico | Bajo | Firefox headless disponible (`/usr/bin/firefox --headless --screenshot`); fallback: evidencia textual de `curl` sobre `/openapi.json`. |

### Trazabilidad

| Requerimiento | Spec | Tareas |
|---|---|---|
| PUT estado | `specs/pedidos-api.md` §4.2 | B2, B3, C1 |
| DELETE con aislamiento | `specs/pedidos-api.md` §4.3, §5 | B1, B3, C2 |
| Pydantic cantidad/total > 0 | `specs/pedidos-api.md` §3 | B2, C3 |
| `/docs` con evidencia | `specs/informe-comparativo.md` | D, F |
| Informe comparativo (portada + contenido) | `specs/informe-comparativo.md` | E, F |
