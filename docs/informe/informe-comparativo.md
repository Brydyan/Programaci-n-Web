# Informe comparativo: MVC Clásico vs MVT (Django) vs API-First (FastAPI)

**Materia:** FRAMEWORK PROGRAMACIÓN WEB · **Proyecto `saas-pedidos-api`** — API multi-tenant de pedidos (FastAPI + Pydantic)
**Autor:** Andy Bryan Alejandro Vera · **Tutor:** Ing. Carlos Eduardo Muñoz Mendoza · 2026-11-17

**Documento de 2 páginas:** página 1 = portada · página 2 = contenido.
Fuente LaTeX: `informe-comparativo.tex` → PDF con `pdflatex informe-comparativo.tex`.

---

## Página 1 — Portada

| Elemento | Contenido |
|---|---|
| Título | "Informe comparativo" |
| Subtítulo | MVC Clásico **vs** MVT (Django) **vs** API-First (FastAPI) |
| Materia | FRAMEWORK PROGRAMACIÓN WEB |
| Proyecto | `saas-pedidos-api` — API multi-tenant de pedidos (FastAPI + Pydantic) |
| Figura 1 | Captura de `/docs`: 6 operaciones y 8 schemas generados desde el código |
| Autor | Andy Bryan Alejandro Vera |
| Tutor y fecha | Ing. Carlos Eduardo Muñoz Mendoza — 17 de noviembre de 2026 |
| Pie | Regla horizontal + "Documento de entrega \| 2 páginas: portada + contenido \| generado con `pdflatex`" |

**Ficha técnica de la portada**

| Dato | Valor |
|---|---|
| Alcance | 6 operaciones REST sobre `/api/{tenant_id}/pedidos`: listar, obtener, registrar, cambiar estado y eliminar |
| Validación | `cantidad > 0` y `total > 0` declaradas en modelos Pydantic (**422** automático) |
| Aislamiento | Partición de datos por `tenant_id`: un id ajeno al tenant responde **404** |
| Evidencia | Capturas reales de `/docs` y transcripción de 10 pruebas ejecutadas |
| Autor | Andy Bryan Alejandro Vera |
| Tutor | Ing. Carlos Eduardo Muñoz Mendoza |
| Materia | FRAMEWORK PROGRAMACIÓN WEB |
| Origen | SDD `2026-11-17-pedidos-mutaciones-validacion` |

**Índice**: 1. Contexto · 2. Cuadro comparativo · 3. Evidencia real en `/docs` · 4. Conclusión · 5. Nota de límites

![Portada: /docs con las 6 operaciones y los 8 schemas](../capturas/informe-evidencia-endpoints.png)

---

## Página 2 — Contenido

### 1. Contexto

`saas-pedidos-api` expone el recurso `pedido` con 5 rutas bajo `/api/{tenant_id}/pedidos` (listar,
obtener, registrar, cambiar estado, eliminar). La validación del dominio (`cantidad > 0`, `total > 0`,
catálogo de 4 estados) vive en modelos **Pydantic** y se documenta sola en `/docs`. Cada tienda
(`tenant_id`) tiene su **propia partición de datos**: un id que solo existe en `tienda_norte` responde
**404** si se consulta o se borra desde `tienda_sur`. El cuadro siguiente responde: ¿esto es MVC con
FastAPI, o API-First de verdad?

### 2. Cuadro comparativo

| Criterio | MVC Clásico | MVT (Django) | API-First (FastAPI) — **este proyecto** |
|---|---|---|---|
| **Origen de la verdad** | Modelo + vista: el HTML renderizado es el estado publicado | Modelo + queryset: la base de datos define el estado | Contrato OpenAPI: el JSON y sus schemas son el estado publicado |
| **Flujo de una petición** | Request → Controller → modelo → vista → HTML | Request → URLconf → vista → ORM → plantilla | Request → ruta → schema Pydantic → lógica → JSON |
| **Controlador de eventos** | Controller explícito (Spring MVC, Struts) | URLconf + vistas (clase o función); signals del ORM | Decorador de ruta `@app.put`; no hay controller propio |
| **Respuesta al cliente** | HTML + JS/CSS; el estado vive en la vista | HTML renderizado por plantilla; DRF añade JSON | JSON tipado; el cliente decide la interfaz |
| **Contrato de datos** | Beans/DTOs por caso de uso | `models.py` (ORM) + serializers de DRF | `schemas.py` con Pydantic: una clase = un contrato |
| **Validación** | En controller o bean, con mensajes propios | `forms.py` y validators del modelo | `Field(gt=0)`: **422** automático y visible en `/docs` |
| **Documentación** | Manual o plugin del framework | Automática (admin, DRF browsable API) | Automática: `/docs` y `/redoc` derivados del código |
| **Aislamiento multi-tenant** | Sesión y roles; el esquema filtra en las queries | Esquema o BD por tenant, o filtro en managers | `tenant_id` en la ruta + partición del storage (**datos, no seguridad**) |
| **Cuándo elegirlo** | Web monolítica con SSR y equipo Java/.NET | CRUD con admin, ORM y poco boilerplate | Backend que consumen varios clientes (web, móvil, integraciones) |

### 3. Evidencia real en `/docs`

**Arranque:** `cd saas-pedidos-api && .venv/bin/uvicorn main:app --reload --port 8000` → `http://127.0.0.1:8000/docs`

**Prueba 1 — la regla `cantidad > 0` bloquea el registro (422 de Pydantic):**

![POST con cantidad 0 devuelve 422 greater_than](../capturas/informe-evidencia-validacion.png)

**Prueba 2 — el cambio de estado responde 200 y devuelve el pedido actualizado:**

![PUT estado responde 200 con estado Pagado](../capturas/informe-evidencia-estado.png)

**Transcripción de las pruebas ejecutadas** (`../capturas/pruebas.txt`):

```
POST /api/tienda_norte/pedidos  {"cantidad": 0}      -> 422  {"type":"greater_than","loc":["body","cantidad"]}
POST /api/tienda_norte/pedidos  {"total": -10}       -> 422  {"type":"greater_than","loc":["body","total"]}
POST /api/tienda_norte/pedidos  payload válido       -> 201  {"pedido":{"id":4,"estado":"Pendiente",...}}
PUT  /api/tienda_norte/pedidos/1/estado {"estado":"Pagado"} -> 200 {"pedido":{...,"estado":"Pagado"}}
PUT  /api/tienda_norte/pedidos/1/estado {"estado":"Enviad"} -> 422 {"type":"literal_error"}
DELETE /api/tienda_norte/pedidos/1                  -> 200  {"mensaje":"Pedido eliminado"}
DELETE /api/tienda_norte/pedidos/1 (repetido)       -> 404  {"detail":"Pedido no encontrado"}
DELETE /api/tienda_sur/pedidos/4  (id solo en norte)-> 404  (aislamiento: el 4 de norte sigue intacto)
```

### 4. Conclusión

Este proyecto es **API-First**: el contrato OpenAPI se deriva del código, la validación vive en los
schemas Pydantic (no hay vista ni template) y `/docs` funciona como interfaz de desarrollo y de
verificación. El `tenant_id` en la ruta hace del aislamiento una propiedad **estructural** del endpoint:
se resuelve dentro de una partición, no por disciplina del autor. **MVC Clásico** sigue ganando cuando
la página renderizada en servidor *es* el producto y el equipo trabaja en Spring/Struts. **MVT (Django)**
gana cuando el CRUD llega con admin, ORM y migraciones ya resueltas, y DRF cubre el consumo por API.
Aquí el consumidor es un cliente (web/móvil) y el recurso se expone por URL con contrato versionado y
verificable: API-First reduce acoplamiento y entrega evidencia ejecutable.

### 5. Nota de límites

Los datos viven **en memoria** (se pierden al reiniciar el proceso) y el aislamiento es **partición de
datos**, no una frontera de seguridad: no hay autenticación y conocer un `tenant_id` da acceso a sus
pedidos. En producción ambos puntos exigirían persistencia real y control de acceso por token.
