# Apply Progress — Mutaciones de pedidos, validación estricta e informe comparativo

**SDD**: `2026-11-17-pedidos-mutaciones-validacion` · **Ejecutor**: `/02-builder-sdd`
**Estado**: ☒ Completado (A → G)

---

## Resumen

| Métrica | Antes | Después |
|---|---|---|
| Tests | 0 (sin suite) | **17 passed** (0 failed) |
| Rutas de la API | 3 (solo GET) | **6** (GET /, GET lista, GET por id, POST, PUT estado, DELETE) |
| Schemas OpenAPI | 2 (HTTPValidationError, ValidationError) | **8** (+ PedidoEntrada, PedidoEstadoEntrada, PedidoSalida, PedidoRespuesta, PedidoListaRespuesta, PedidoEliminadoRespuesta) |
| Evidencia `/docs` | 0 | **3 capturas** propias + transcripción de 10 pruebas |
| Informe | inexistente | `docs/informe/informe-comparativo.md` + `.pdf` (**2 páginas A4**: portada + contenido, verificado) |
| Commits | — | **8** en `feature/pedidos-mutaciones-validacion` |

---

## Commits

| # | Commit | Contenido |
|---|---|---|
| 1 | `1b14429` | `chore(api): entorno de pruebas (pytest dev) y SDD de mutaciones de pedidos` |
| 2 | `cff18e3` | `feat(api): modelos Pydantic con reglas gt=0 y resolutor tenant-pedido` |
| 3 | `db1c4e8` | `feat(api): endpoints POST, PUT estado y DELETE con aislamiento por tenant` |
| 4 | `bba3634` | `test(api): suite de validacion, mutaciones y aislamiento multi-tenant` |
| 5 | `7287940` | `docs(api): capturas reales de /docs, transcripcion de pruebas e informe comparativo de 1 pagina` |
| 6 | `7216a5e` | `refactor(docs): mover la carpeta docs/ a la raiz del repo` |
| 7 | `4ff7a5b` | `refactor(docs): agrupar el informe en docs/informe/ con su fuente .tex` |
| 8 | `023e8af` | `docs(informe): portada propia y contenido en 2 paginas` |

---

## Progreso por tarea

| Tarea | Estado | Commit | Verificación (comando) | Resultado observado | Notas |
|---|---|---|---|---|---|
| A1 Entorno y dependencias | ☑ | `1b14429` | `.venv/bin/python -V && .venv/bin/python -c "import fastapi,pydantic"` | Python 3.14.10, fastapi 0.163.2, pydantic 2.14.3 | — |
| A2 Línea base de la API | ☑ | `1b14429` | `curl -s :8000/` + `curl -s :8000/openapi.json` | `{"servicio":"SaaS Pedidos Activos",...}`; 3 rutas, 2 schemas | — |
| A3 pytest dev dependency | ☑ | `1b14429` | `uv add --dev pytest` → `pytest --version` | pytest 9.2.0 instalado; `pyproject.toml` + `uv.lock` actualizados | — |
| A4 Vía de MD → PDF | ☑ | — | `which pdflatex` | pdflatex + xelatex + lualatex + pdfinfo disponibles | Sin dependencias nuevas |
| B1 Resolutor tenant→pedido | ☑ | `cff18e3` | `grep -n "_resolver_pedido" main.py` | `_resolver_pedido()` + `_siguiente_id()` en `main.py:70-85` | D1, D2 |
| B2 Modelos Pydantic | ☑ | `cff18e3` | `PedidoEntrada(cantidad=0)` | `ValidationError` en `cantidad=0`, `total=-1`; válido sin error | D6, D4, D5 |
| B3 Seed normalizado | ☑ | `cff18e3` | `curl -s :8000/api/tienda_norte/pedidos` | `producto` como `["Laptop"]`, `["Tablet"]`, `["Auriculares"]` | D3 |
| B4 Fix GET por id | ☑ | `cff18e3` | `curl -i :8000/api/tienda_norte/pedidos/3` | **200** (antes 404 por el `raise` dentro del `for`) | R3 corregido |
| C1 PUT estado | ☑ | `db1c4e8` | `curl -X PUT .../1/estado -d '{"estado":"Pagado"}'` | **200** `{"pedido":{...,"estado":"Pagado"}}` | D8 |
| C2 DELETE | ☑ | `db1c4e8` | `curl -X DELETE .../pedidos/1` | **200** `{"mensaje":"Pedido eliminado"}`; repetido → **404** | D8 |
| C3 POST validado | ☑ | `db1c4e8` | `curl -X POST .../pedidos` | `cantidad=0` → **422**; `total=-10` → **422**; válido → **201** id=4 | D6, D7 |
| C4 response_model | ☑ | `db1c4e8` | `curl -s :8000/openapi.json` | 6 rutas con schemas; enum `Pendiente/Pagado/Enviado/Cancelado` visible | — |
| D1 Fixture de aislamiento | ☑ | `bba3634` | `pytest -q` | Seed restaurado por test (fixture `autouse` + `copy.deepcopy`) | — |
| D2 Tests validación/escritura | ☑ | `bba3634` | `pytest -q -k "post or put"` | 8 tests verdes (T1–T8) | — |
| D3 Tests aislamiento | ☑ | `bba3634` | `pytest -q -k "otro_tenant or repetido"` | 4 tests verdes (T9, T11, T12, T12b) | Tests reescritos, ver desviación #1 |
| D4 Tests regresión/listado | ☑ | `bba3634` | `pytest -q -k "get or tenant_inexistente"` | 4 tests verdes (T13–T16) | — |
| D5 Suite verde | ☑ | `bba3634` | `.venv/bin/pytest -q` | **17 passed in 0.21s** | 0 fallos, 0 regresiones |
| E1 `/docs` y `/redoc` | ☑ | `7287940` | `curl -o /dev/null -w "%{http_code}" :8000/docs` | `docs:200`, `redoc:200` | — |
| E2 Captura endpoints | ☑ | `7287940` | `docs/capturas/docs-endpoints.png` | 1600×1211; 6 operaciones + schemas | Firefox headless salió "LOADING" → Playwright (desviación #2) |
| E3 Captura prueba 422/200 | ☑ | `7287940` | `docs/capturas/docs-prueba-validacion.png`, `docs-prueba-estado.png` | 422 `greater_than` y 200 con `estado:"Pagado"` | Recortadas para el informe |
| E4 Transcripción de pruebas | ☑ | `7287940` | `docs/capturas/pruebas.txt` | 10 casos con request + status + respuesta | Incluye aislamiento |
| E5 Capturas = implementación | ☑ | `7287940` | Comparación visual vs `main.py` | 6 rutas y enum coinciden con el código | — |
| F1 Informe MD | ☑ | `7287940` | `docs/informe/informe-comparativo.md` | 5 secciones + cuadro de 9 criterios × 4 columnas | — |
| F2 Rigor de las celdas | ☑ | `7287940` | Revisión del cuadro | Cada celda nombra artefactos reales (Controller, `views.py`, `schemas.py`, 422) | — |
| F3 Capturas en el informe | ☑ | `7287940` | Rutas relativas `capturas/...` | 3 imágenes insertadas y verificadas en el PDF | — |
| F4 PDF de 2 páginas | ☑ | `7287940` + `023e8af` | `pdfinfo docs/informe/informe-comparativo.pdf` | **Pages: 2**, Page size A4 (595×842 pt): portada + contenido | Fuente `.tex` añadida (desviación #3); portada añadida (desviación #11) |
| F5 Checklist de la spec | ☑ | `7287940` | `specs/informe-comparativo.md` §8 | 7/7 puntos cumplidos | — |
| G1 Progress completo | ☑ | — | Este archivo | Tablas, commits, notas y desviaciones | — |
| G2 pytest verde + repo limpio | ☑ | — | `pytest -q && git status --short -- saas-pedidos-api openspec` | 17 passed; sin pendientes en mis rutas | Working tree del repo raíz con borrados preexistentes ajenos: **no tocados** |
| G3 Resumen de entrega | ☑ | — | — | Ver informe de entrega en la conversación | — |

---

## Notas / desviaciones

| # | Tarea | Desviación | Motivo | Aprobado por |
|---|---|---|---|---|
| 1 | D3 | **T9 y T12 reescritos** y se añadió T12b | El `id` es local por tenant (D2): `tienda_sur/pedidos/1` es el pedido **propio** de tienda_sur, no uno ajeno. El aislamiento se operacionaliza con ids que **solo existen en un tenant** (el 4 creado por POST) y con el caso espejo "mismo id en dos tenants no se mezcla" | Consistente con `design.md` D1/D2; documentado en `proposal.md`, `specs/pedidos-api.md` §5 y `tasks.md` |
| 2 | E2/E3 | Capturas con **Playwright + Chromium headless** (venv aislado `/tmp/shotenv`, fuera del proyecto) | Firefox headless capturó la pantalla "LOADING": no espera al render de Swagger UI. Playwright además **ejecuta la prueba real** dentro del Swagger UI (Try it out → Execute) | Fallback previsto en `specs/informe-comparativo.md` §5 E-5, pero versión más fuerte |
| 3 | F4 | Añadido `docs/informe/informe-comparativo.tex` | Fuente LaTeX del PDF para controlar **exactamente 1 página** (pdflatex ya estaba en el sistema) | — |
| 4 | A3 | Añadido `[tool.pytest.ini_options]` con `pythonpath = ["."]` y `testpaths = ["tests"]` | Sin esto, `import main` falla al lanzar `pytest` (no se añade el CWD al `sys.path`) | — |
| 5 | — | `.venv/`, `__pycache__/`, `*.pyc`, `.pytest_cache/` añadidos a `.gitignore` | El venv **no estaba ignorado**; sin esto, un `git add` de la carpeta del proyecto subía el entorno virtual completo | Corrección colateral in-scope |
| 6 | C4 | Clases de respuesta `PedidoRespuesta`, `PedidoListaRespuesta`, `PedidoEliminadoRespuesta` | Necesarias para declarar `response_model` con las formas exactas de `specs/pedidos-api.md` §4 | — |
| 7 | B3/D3 | `producto` pasa de `str` a `list[str]` (seed + modelo) | **Riesgo R2 asumido**: cambia la forma de las respuestas `GET` ya existentes. Sin consumidores en el repo | Pendiente de visto bueno del docente |
| 8 | E2–F4 | **`docs/` movido de `saas-pedidos-api/` a la raíz del repo** | Indicación del usuario: la documentación es material de entrega del curso, no código de la API. Hecho con `git mv` (renames preservados); PDF recompilado desde la nueva ruta → **1 página**; enlaces relativos `capturas/...` del MD siguen válidos | Usuario |
| 9 | — | Un `git add -A docs` stageó por error los **borrados preexistentes** de coursework ajeno (`docs/ANALISIS_FUNCIONAL_U2.md`, `docs/DEPLOYMENT.md`, `docs/datos/credenciales.*`, `backend/`, `frontend/`) | Detectado al revisar el commit: commit revertido con `git reset --soft` y rehecho con paths explícitos (`git add docs/capturas docs/informe/informe-comparativo.*` + `git add -A saas-pedidos-api`). **Ningún archivo ajeno quedó commiteado**; los borrados preexistentes siguen sin stage, igual que antes de empezar | — |
| 10 | E2–F4 | Informe agrupado en **`docs/informe/`** (`.md` + `.tex` + `.pdf`); las capturas quedan en `docs/capturas/` | Indicación del usuario: el `.tex` debe vivir en `docs/informe/`. Rutas de imagen actualizadas a `../capturas/...` en el `.tex` y el `.md`; PDF recompilado desde la nueva ruta → **1 página** | Usuario |
| 11 | F1–F4 | Informe de **2 páginas**: portada + contenido | Indicación del usuario (la spec pedía 1 página): portada con título, figura de `/docs`, ficha técnica, índice y pie; el contenido queda en la página 2. `titlepage` en LaTeX + recompilación; `pdfinfo` → `Pages: 2` | Usuario |
| 12 | F1–F4 | Identificación real: autor **Andy Bryan Alejandro Vera**, tutor **Ing. Carlos Eduardo Muñoz Mendoza**, materia **FRAMEWORK PROGRAMACIÓN WEB** | Datos provistos por el usuario; aplicados a la portada y al encabezado del PDF, al MD, al `README.md` del proyecto (estaba vacío) y a `pyproject.toml` (`authors`, `description`) | Usuario |

---

## Evidencia

### Capturas `/docs`

| Archivo | Descripción | Origen |
|---|---|---|
| `docs/capturas/docs-endpoints.png` | `/docs` completo: 6 operaciones + 8 schemas | Playwright, app local |
| `docs/capturas/docs-prueba-validacion.png` | POST `cantidad: 0` ejecutado en Swagger UI → **422** | Playwright, app local |
| `docs/capturas/docs-prueba-estado.png` | PUT `{"estado":"Pagado"}` ejecutado en Swagger UI → **200** | Playwright, app local |
| `docs/capturas/informe-evidencia-*.png` | Recortes usados en el PDF | Derivados de los anteriores |
| `docs/capturas/pruebas.txt` | Transcripción curl de 10 pruebas | curl contra la app local |

### Salida de tests

```
$ .venv/bin/pytest -q
.................                                                        [100%]
17 passed in 0.21s
```

### Verificación de páginas del PDF

```
$ pdfinfo docs/informe/informe-comparativo.pdf | grep -E "Pages|Page size"
Pages:           2
Page size:       595.276 x 841.89 pts (A4)
```

### Transcripción de pruebas (resumen)

```
POST /api/tienda_norte/pedidos  {"cantidad": 0}                 -> 422  {"type":"greater_than","loc":["body","cantidad"]}
POST /api/tienda_norte/pedidos  {"total": -10}                  -> 422  {"type":"greater_than","loc":["body","total"]}
POST /api/tienda_norte/pedidos  payload válido                  -> 201  {"pedido":{"id":4,"estado":"Pendiente"}}
PUT  /api/tienda_norte/pedidos/1/estado {"estado":"Pagado"}      -> 200  {"pedido":{...,"estado":"Pagado"}}
PUT  /api/tienda_norte/pedidos/1/estado {"estado":"Enviad"}      -> 422  {"type":"literal_error"}
DELETE /api/tienda_norte/pedidos/1                             -> 200  {"mensaje":"Pedido eliminado"}
DELETE /api/tienda_norte/pedidos/1 (repetido)                  -> 404  {"detail":"Pedido no encontrado"}
DELETE /api/tienda_sur/pedidos/4 (id solo en tienda_norte)      -> 404  (el pedido 4 de norte sigue intacto)
```

---

## Pendientes / fuera de alcance (no implementado, por diseño)

- Persistencia real (los datos viven en memoria y se pierden al reiniciar).
- Autenticación/autorización: el aislamiento es **partición de datos**, no frontera de seguridad.
- Matriz de transiciones de estado (D4: cualquier estado del catálogo es válido).
- `PATCH`, paginación, filtros, versionado de API.
- `pyproject.toml` mantiene el script `saas-pedidos-api = "saas_pedidos_api:main"` de un paquete vacío
  (preexistente, no tocado).
