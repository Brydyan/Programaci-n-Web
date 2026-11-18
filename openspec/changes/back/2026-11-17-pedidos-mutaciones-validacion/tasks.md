# Tasks — Mutaciones de pedidos, validación estricta e informe comparativo

**SDD**: `2026-11-17-pedidos-mutaciones-validacion` · **Ejecutor**: `/02-builder-sdd`

**Reglas de ejecución**
- Una casilla por tarea; marcar `[x]` solo al completar **y** verificar.
- Un commit por tarea (o por grupo A/B/C del mismo archivo) → historial legible para revisión.
- No avances a la sección siguiente si la anterior tiene la casilla de verificación en `[ ]`.
- Verificación = comando con salida real adjunta en `apply-progress.md`.

---

## A — Entorno y línea base

- [x] **A1.** Crear/activar el entorno y verificar dependencias.
  - `cd saas-pedidos-api && .venv/bin/python -V && .venv/bin/python -c "import fastapi,pydantic;print(fastapi.__version__, pydantic.VERSION)"`
  - Esperado: Python 3.14.x, fastapi 0.163.2, pydantic 2.14.3.
- [x] **A2.** Levantar la app y capturar la línea base.
  - `.venv/bin/uvicorn main:app --port 8000 &` → `curl -s http://127.0.0.1:8000/` y `curl -s http://127.0.0.1:8000/openapi.json | head -40`
  - Esperado: JSON del servicio y 3 rutas en el OpenAPI.
- [x] **A3.** Instalar pytest como dependencia de desarrollo.
  - `cd saas-pedidos-api && uv add --dev pytest` (actualiza `pyproject.toml` + `uv.lock`)
  - Esperado: `.venv/bin/pytest --version` responde sin error.
- [x] **A4.** Instalar tool de PDF para el informe.
  - Comprobar `which pdflatex weasyprint pandoc wkhtmltopdf`; si no hay ninguno, usar el skill `pdf`
    (o generar el PDF con `reportlab`/`fpdf2` vía `uv add --dev`).
  - Esperado: al menos una vía de MD → PDF disponible y registrada en `apply-progress.md`.

**Commit**: `chore(api): entorno de pruebas (pytest dev) y línea base de la API`

---

## B — Modelos Pydantic y núcleo de datos

- [x] **B1.** Reescribir la capa de datos con resolución centralizada (design.md D1).
  - Implementar `_resolver_pedido(tenant_id, pedido_id) -> tuple[list[dict], int]` y `_existe_tenant(tenant_id)`.
  - `main.py`
  - Aceptación: el helper reemplaza toda búsqueda directa en el código de rutas.
- [x] **B2.** Declarar los modelos Pydantic (specs §2).
  - `PedidoEntrada` (con `cantidad` y `total` en `gt=0`), `PedidoEstadoEntrada` (`Literal` + `extra="forbid"`), `PedidoSalida`.
  - `main.py`
  - Aceptación: `PedidoEntrada(cantidad=0)` y `PedidoEntrada(total=-1)` lanzan `ValidationError`; `PedidoEntrada` válido no.
- [x] **B3.** Normalizar el seed: `producto` a `list[str]` (design.md D3) y `estado` inicial explícito.
  - `main.py`
  - Aceptación: los 6 pedidos semilla tienen `producto` como lista de strings.
- [x] **B4.** Corregir el `GET` por id: el `raise 404` sale del `for` (riesgo R3).
  - `main.py`
  - Aceptación: `GET /api/tienda_norte/pedidos/3` → 200 (antes respondía 404 por el bug).

**Commit**: `feat(api): modelos Pydantic con reglas gt=0 y resolutor tenant→pedido`

---

## C — Endpoints de escritura

- [x] **C1.** `PUT /api/{tenant_id}/pedidos/{pedido_id}/estado` (specs §4.4).
  - Body `PedidoEstadoEntrada`; actualiza `pedidos[indice]["estado"]`; responde 200 `{"tenant_id", "pedido"}`.
  - `main.py`
  - Aceptación: estado válido → 200 con estado nuevo; estado inválido → 422; pedido de otro tenant → 404.
- [x] **C2.** `DELETE /api/{tenant_id}/pedidos/{pedido_id}` (specs §4.5).
  - `del pedidos[indice]` sobre la lista del tenant; responde 200 `{"tenant_id","pedido_id","mensaje"}`.
  - `main.py`
  - Aceptación: 200 + ya no está en el `GET` del tenant; repetido → 404; pedido ajeno → 404 **y** no borra el del dueño.
- [x] **C3.** `POST /api/{tenant_id}/pedidos` con validación de registro (specs §4.3, design.md D7).
  - Body `PedidoEntrada`; `id = max(ids del tenant) + 1`; `estado = "Pendiente"`; responde 201.
  - `main.py`
  - Aceptación: `cantidad<=0` o `total<=0` → 422; payload válido → 201 y aparece en el `GET` del tenant.
- [x] **C4.** Declarar `response_model` en las rutas de lectura/escritura para que `/docs` muestre los schemas.
  - `main.py`
  - Aceptación: `/docs` muestra los modelos `PedidoEntrada`, `PedidoEstadoEntrada` (con enum) y `PedidoSalida`.

**Commit**: `feat(api): endpoints POST/PUT estado/DELETE con aislamiento por tenant`

---

## D — Pruebas automatizadas

- [x] **D1.** Crear `tests/test_pedidos.py` con fixture `autouse` que restaura el seed entre tests (copia profunda).
  - `saas-pedidos-api/tests/test_pedidos.py`
  - Aceptación: un test que crea un pedido no afecta al siguiente.
- [x] **D2.** Implementar T1–T8 (validación y escritura): cantidad<=0, total<=0, POST 201, PUT 200, estado inválido 422, `extra` 422.
- [x] **D3.** Implementar T9–T12 (aislamiento): id que solo existe en un tenant → 404 en PUT/DELETE, el pedido del dueño no se borra, DELETE repetido → 404, mismo id en dos tenants no se mezcla (T12b).
- [x] **D4.** Implementar T13–T16 (regresión y listado): GET por id existente/inistente, tenant inexistente en las 5 rutas, GET no ve pedidos ajenos.
- [x] **D5.** Suite verde.
  - `.venv/bin/pytest -q` → **16 passed** (o el conteo real registrado en `apply-progress.md`).

**Commit**: `test(api): suite de validación, mutaciones y aislamiento multi-tenant`

---

## E — Evidencia real de `/docs`

- [x] **E1.** Arrancar la app en modo local y verificar `/docs` y `/redoc`.
  - `.venv/bin/uvicorn main:app --reload --port 8000`
  - Aceptación: `curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8000/docs` → 200.
- [x] **E2.** Captura 1 — lista completa de endpoints.
  - `firefox --headless --screenshot docs/capturas/docs-endpoints.png --window-size=1600,2000 http://127.0.0.1:8000/docs`
  - Aceptación: PNG legible con los 5 endpoints del recurso + `GET /`.
- [x] **E3.** Captura 2 — prueba ejecutada (422 de validación o 200 del PUT).
  - Firefox headless no interactúa: usar la variante con `curl` (E4) o capturar la URL de la interfaz de
    Swagger con el request precargado; si el render headless no ejecuta JS, aplicar el fallback de la spec §5 E-5.
  - Aceptación: PNG con la respuesta real visible, no un mockup.
- [x] **E4.** Guardar la transcripción de las 6 pruebas obligatorias (spec §6) en `docs/capturas/pruebas.txt`.
  - Aceptación: 6 casos con request, status y fragmento de respuesta.
- [x] **E5.** Verificar que las capturas corresponden a esta implementación (los endpoints y el enum visibles coinciden con `main.py`).

**Commit**: `docs(api): capturas reales de /docs y transcripción de pruebas`

---

## F — Informe de 2 páginas (portada + contenido)

- [x] **F1.** Escribir `docs/informe/informe-comparativo.md` con las 5 secciones de la spec §3.
  - Aceptación: incluye el cuadro comparativo de 9 criterios × 4 columnas.
- [x] **F2.** Completar las celdas con rigor (artefactos reales, 422, partición vs seguridad) — sin relleno.
  - Aceptación: cada celda es verificable por un lector técnico.
- [x] **F3.** Insertar las 2 capturas y la transcripción de pruebas.
  - Aceptación: referencias relativas correctas a `docs/capturas/`.
- [x] **F4.** Exportar a `docs/informe/informe-comparativo.pdf` y verificar **2 páginas** (portada + contenido).
  - `pdfinfo docs/informe/informe-comparativo.pdf | grep Pages` → `Pages: 2`
  - Aceptación: exactamente 2 páginas (1 portada + 1 de contenido); si sale 3, reducir cuerpo a 9 pt y recortar la conclusión.
- [x] **F5.** Checklist final de la spec §8 completo.

**Commit**: `docs(informe): cuadro comparativo MVC/MVT/API-First con evidencia /docs`

---

## G — Cierre

- [x] **G1.** `apply-progress.md` completo: cada tarea con su commit, comando de verificación y resultado.
- [x] **G2.** `git status` limpio y `pytest -q` verde en el commit final.
- [x] **G3.** Resumen de entrega: endpoints, reglas de validación, evidencia e informe (rutas de archivos).

---

## Grafo de dependencias

```
A1 → A2 → A3 ─┐
               ├→ B1 → B2 → B3 → B4 → C1 → C2 → C3 → C4 → D1 → D2 → D3 → D4 → D5
A4 ────────────┘                                                        │
                                                                        ├→ E1 → E2 → E3 → E4 → E5 → F1 → F2 → F3 → F4 → F5 → G1 → G2 → G3
```

Ruta crítica: **A3 → B2 → C1/C2/C3 → D5 → E2 → F4**.

## Notas de ejecución

- `main.py` sigue siendo un archivo único (coherente con el proyecto); no crear paquetes nuevos.
- No introducir autenticación ni persistencia: están explícitamente fuera de alcance.
- Si un test falla por el seed normalizado (`producto` lista), actualizar la aserción, no la regla.
- Documentar en `apply-progress.md` cualquier desviación respecto a este plan.
