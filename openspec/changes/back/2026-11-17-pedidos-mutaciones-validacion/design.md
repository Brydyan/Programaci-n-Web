# Design — Mutaciones de pedidos, validación estricta e informe comparativo

**SDD padre**: `2026-11-17-pedidos-mutaciones-validacion` · **Proyecto**: `saas-pedidos-api`

---

## Contexto técnico actual

- `main.py` único (~53 líneas): `FastAPI()` + 3 rutas `GET` + dict `BD_MEMORIA_PEDIDOS`
  particionado por tenant (`tienda_norte`, `tienda_sur`), 3 pedidos por tenant, `id` 1..3 **por tenant**.
- `PedidoEntrada` declarado pero **sin usar** (no existe `POST`): `cliente_final: str`, `producto: list`, `total: float`.
  → no tiene `cantidad`, luego la regla de validación pedida no tiene hoy dónde aplicarse.
- Seed en memoria usa `producto` como `str` ("Laptop"), en contraste con el modelo (`list`).
- Entorno: Python 3.14.8, FastAPI 0.163.2, Pydantic 2.14.3, uvicorn en `.venv`; `httpx` instalado; `pytest` **no** instalado.
- Sin tests, sin `src/` con código real (`src/saas_pedidos_api/__init__.py` vacío), sin CI de tests.
- `firefox` disponible → captura headless de `/docs` sin dependencias nuevas de navegador.

## Decisiones de diseño

### D1 — Resolución de pedido por helper único (`tenant → pedido`)

**Decisión.** Un solo punto de acceso a datos:

```python
def _resolver_pedido(tenant_id: str, pedido_id: int) -> tuple[list[dict], int]:
    if tenant_id not in BD_MEMORIA_PEDIDOS:
        raise HTTPException(status_code=404, detail="Tenant no encontrado")
    pedidos = BD_MEMORIA_PEDIDOS[tenant_id]
    for indice, pedido in enumerate(pedidos):
        if pedido["id"] == pedido_id:
            return pedidos, indice
    raise HTTPException(status_code=404, detail="Pedido no encontrado")
```

**Por qué.** El aislamiento no puede depender de que cada endpoint "se acuerde" de filtrar por tenant.
Con un único resolutor, GET/PUT/DELETE comparten la misma regla y el aislamiento es **estructural**, no
disciplina del autor. Además corrige de paso el defecto del `GET` por id (404 dentro del `for`).

**Alternativa descartada.** Buscar en todos los tenants y luego comparar `tenant_id` → filtra, pero
permite que una mejora futura olvide la comparación y rompa el aislamiento. Riesgo de fuga entre tiendas.

**Consecuencia.** `DELETE` muta `pedidos[indice]` / `del pedidos[indice]` sobre la lista del tenant, nunca
sobre una copia ni sobre otro tenant.

### D2 — `id` único **por tenant**, generado como `max(id)+1` del tenant

**Decisión.** Cada tenant tiene su propio espacio de ids (`tienda_norte` 1..3, `tienda_sur` 1..3).
El `POST` calcula `id = max(ids del tenant) + 1` (0 si la lista está vacía).

**Por qué.** Es el modelo multi-tenant de "id local" que ya usa el seed; no exige coordinación entre
tiendas y evita colisiones al aislar por `(tenant_id, pedido_id)`.

**Alternativa descartada.** Id global incremental → requiere un contador compartido y filtrar por tenant
en cada consulta: más estado global del que el prototipo necesita.

### D3 — `producto` unificado como `list[str]`

**Decisión.** El modelo y la respuesta usan `producto: list[str]`; el seed se normaliza
(`"Laptop"` → `["Laptop"]`).

**Por qué.** El modelo ya declaraba `list` y el `GET` lo devolvía como `str`: contrato inconsistente
entre lectura y escritura. Un pedido con varios productos es el caso real del dominio.

**Alternativa descartada.** Mantener `str` → `POST` y `GET` exponen formas distintas del mismo campo.
**Impacto a documentar.** Cambia la forma de las respuestas `GET` ya existentes (R2 en la propuesta).

### D4 — `estado` como `Literal` (enum), sin matriz de transiciones

**Decisión.** `estado: Literal["Pendiente", "Pagado", "Enviado", "Cancelado"]` en el body del `PUT`.
Se acepta cualquier transición entre estados válidos del catálogo (incluida la reversión).

**Por qué.** El catálogo sale de los propios datos del seed; `Literal` genera 422 automático y muestra
el enum en `/docs` (evidencia directa para el informe). Una matriz de transiciones sería regla de negocio
inventada que el requerimiento no pide y que puede chocar con la rúbrica.

**Alternativa descartada.** `Enum` de Python → más ceremony sin ganancia funcional (el OpenAPI es el mismo).
**Alternativa descartada.** Matriz de transiciones (p. ej. `Cancelado` terminal) → regla no especificada.

### D5 — `extra="forbid"` en el body del `PUT`

**Decisión.** `PedidoEstadoEntrada` usa `ConfigDict(extra="forbid")`.

**Por qué.** `{"estdo": "Pagado"}` debe fallar (422) y no pasar en silencio con el estado sin cambiar.
Error de teclear en un endpoint que muta dinero es un bug silencioso de alto costo.

**Alternativa descartada.** `extra="ignore"` (default) → errores de teclear invisibles.

### D6 — `cantidad`/`total` con restricciones declarativas `Field(gt=0)`

**Decisión.** `cantidad: int = Field(gt=0)`, `total: float = Field(gt=0, allow_inf_nan=False)`.

**Por qué.** Las reglas viven en el esquema → 422 automático, `OpenAPI` documenta el mínimo, y no hay
`if cantidad <= 0: raise` repartido por los handlers (una sola fuente de verdad). `allow_inf_nan=False`
cierra `NaN`/`Infinity`, que pasan el filtro `gt=0` (comparar con NaN da False… pero `inf > 0` es True).

**Alternativa descartada.** Validadores manuales (`@field_validator`) → más código, misma respuesta 422,
y las reglas dejan de aparecer en `/docs`.

### D7 — `POST /api/{tenant_id}/pedidos` como entrada de registro (scope derivado)

**Decisión.** Se añade `POST` con body `PedidoEntrada`, respuesta **201**.

**Por qué.** El requerimiento pide "impedir que se **registren** pedidos con cantidad <= 0 o total <= 0":
sin endpoint de registro, la regla no tiene dónde actuar y no hay forma de demostrar la validación.
Es la única derivación de scope del plan y queda marcada para visto bueno del docente.

**Alternativa descartada.** Aplicar la regla solo al modelo sin exponer escritura → validación no
verificable, criterio de éxito incumplido.

### D8 — Semántica de respuestas de mutación

**Decisión.**

- `PUT .../estado` → **200** `{"tenant_id": ..., "pedido": {...}}` (misma forma que `GET` por id).
- `DELETE .../{pedido_id}` → **200** `{"tenant_id": ..., "pedido_id": ..., "mensaje": "Pedido eliminado"}`.
- `POST` → **201** `{"tenant_id": ..., "pedido": {...}}`.

**Por qué.** El cuerpo de confirmación da evidencia legible en `/docs` y en los logs de `curl` que
acompañan el informe (capturas de pruebas). El `PUT` reutiliza la forma del `GET` para que el cliente
vea el estado resultante sin refetch.

**Alternativa descartada.** `204 No Content` en `DELETE` → más purista REST, pero la respuesta vacía no
aporta evidencia ni log legible; y `POST`/`PUT` con cuerpo son consistentes entre sí.

### D9 — Aislamiento como *partición de datos*, declarado como límite (no seguridad)

**Decisión.** La documentación del API y el informe declaran explícitamente que el aislamiento es por
partición del storage en memoria, **no** una frontera de seguridad: no hay autenticación, y cualquier
tenant conocido puede leer sus pedidos.

**Por qué.** No presentar un prototipo como si tuviera aislamiento de seguridad es un error de
documentación; la rúbrica evalúa honestidad técnica tanto como funcionalidad.

**Alternativa descartada.** Añadir un header `X-Tenant-Id` o un tenant fijo como auth → simulación de
seguridad que da falsa confianza.

## Contrato de API (resumen)

| Método | Ruta | Body | Éxito | Errores |
|---|---|---|---|---|
| `GET` | `/` | — | 200 estado del servicio | — |
| `GET` | `/api/{tenant_id}/pedidos` | — | 200 `{tenant_id, pedidos[]}` | 404 tenant |
| `GET` | `/api/{tenant_id}/pedidos/{pedido_id}` | — | 200 `{tenant_id, pedido}` | 404 tenant / 404 pedido |
| `POST` | `/api/{tenant_id}/pedidos` | `PedidoEntrada` | **201** `{tenant_id, pedido}` | 404 tenant / **422** validación |
| `PUT` | `/api/{tenant_id}/pedidos/{pedido_id}/estado` | `PedidoEstadoEntrada` | 200 `{tenant_id, pedido}` | 404 tenant / 404 pedido / **422** estado inválido |
| `DELETE` | `/api/{tenant_id}/pedidos/{pedido_id}` | — | 200 `{tenant_id, pedido_id, mensaje}` | 404 tenant / 404 pedido |

Detalle campo a campo en `specs/pedidos-api.md`.

## Estructura de archivos objetivo

```
<raíz del repo>/
├── docs/                         # entregables de documentación (evidencia + informe)
│   ├── informe/                  # el informe y sus fuentes, agrupados
│   │   ├── informe-comparativo.md   # informe 2 páginas (MD)
│   │   ├── informe-comparativo.tex  # fuente LaTeX del PDF
│   │   └── informe-comparativo.pdf  # entrega final 2 páginas (portada + contenido)
│   └── capturas/                 # evidencia de /docs (compartida, fuera del informe)
│       ├── docs-endpoints.png
│       ├── docs-prueba-validacion.png
│       ├── docs-prueba-estado.png
│       └── pruebas.txt
└── saas-pedidos-api/
    ├── main.py                   # API + modelos + helpers (todo en uno, coherente con el proyecto)
    ├── tests/
    │   └── test_pedidos.py       # pytest + TestClient
    └── pyproject.toml            # + dev dependency pytest
```

**Por qué `docs/` en la raíz y no dentro del proyecto.** Decisión del usuario: la documentación del
proyecto (evidencia de `/docs` e informe comparativo) es material de entrega del curso, no código de la
API; por eso vive en `docs/` a nivel de repo, junto a `openspec/`, y no dentro de `saas-pedidos-api/`.

**Por qué `docs/informe/` para el informe.** El `.tex` es la fuente que genera el PDF y ambos necesitan
mantenerse juntos con el `.md`; las capturas quedan en `docs/capturas/` porque son evidencia reutilizable
por cualquier otro documento. Desde `docs/informe/` las rutas de imagen son relativas (`../capturas/...`).

**Por qué `main.py` plano y no `src/saas_pedidos_api/`.** El proyecto ya es un prototipo de una sola
unit con `main.py` en la raíz; reorganizar en paquete es refactor no solicitado (fuera de alcance) y
suma ruido al diff que evalúa la rúbrica. Se mantiene la convención existente.

## Estrategia de pruebas

`pytest` + `fastapi.testclient.TestClient` (usa `httpx`, ya instalado). Sin base de datos: la app usa
el dict en memoria, y los tests isolated por *fixture* que restaura el seed tras cada test
(`BD_MEMORIA_PEDIDOS` se re-carga desde una copia profunda en `autouse` fixture).

| ID | Test | Cubre |
|---|---|---|
| T1 | `POST` cantidad=0 → 422 | D6 |
| T2 | `POST` cantidad=-3 → 422 | D6 |
| T3 | `POST` total=0 → 422 | D6 |
| T4 | `POST` total=-10 → 422 | D6 |
| T5 | `POST` válido → 201 + aparece en GET | D2, D7 |
| T6 | `PUT` estado válido → 200 + estado actualizado | D4, D8 |
| T7 | `PUT` estado inválido → 422 | D4 |
| T8 | `PUT` con campo extra (`estdo`) → 422 | D5 |
| T9 | `PUT` de un id que solo existe en otro tenant → 404 | D1 |
| T10 | `DELETE` → 200 + ya no está en GET | D1, D8 |
| T11 | `DELETE` repetido → 404 | D1 |
| T12 | `DELETE` de un id que solo existe en otro tenant → 404 y **no** lo borra del tenant dueño | D1 (aislamiento reversible) |
| T12b | Borrar el id 1 en un tenant no afecta al id 1 del otro | D2 (id local) |
| T13 | `GET` por id existente → 200 (regresión del bug del `for`) | R3 |
| T14 | `GET` por id inexistente → 404 (regresión) | R3 |
| T15 | Tenant inexistente en las 5 rutas → 404 | D1 |
| T16 | `GET` de tenant no ve pedidos de otro tenant | D1 |

## Riesgos de implementación

| # | Riesgo | Mitigación |
|---|---|---|
| I1 | Tests dejan el dict mutado entre casos | Fixture `autouse` que restaura el seed (copia profunda) |
| I2 | `pytest` no está instalado | `uv add --dev pytest` (red disponible) |
| I3 | Python 3.14 + pytest: compatibilidad | `uv add --dev pytest` resuelve la versión compatible del resolver |
| I4 | Captura headless falla por flags | Firefox: `firefox --headless --screenshot <out.png> --window-size=1600,2000 <url>`; fallback `curl` a `/openapi.json` |
| I5 | PDF se desborda de 2 páginas | Fuente 9-10 pt, márgenes 1.2 cm, tabla de 9 filas; verificar con `pdfinfo` y ajustar |
| I6 | Cambiar `producto` a `list[str]` rompe consumidores externos | Sin consumidores en el repo; documentado en propuesta (R2) |

## Próximos pasos

1. Revisión del Architect sobre D1–D9 (en especial D3 y D7, que derivan scope).
2. `/02-builder-sdd` para ejecutar `tasks.md` (A → F).
3. `/03-verify-sdd` para conformance, cobertura de mutaciones y alineación con este diseño.
