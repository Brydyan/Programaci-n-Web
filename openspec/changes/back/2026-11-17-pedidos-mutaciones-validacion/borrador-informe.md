# Informe comparativo: MVC Clásico vs MVT (Django) vs API-First (FastAPI)

> **Borrador del SDD** (`2026-11-17-pedidos-mutaciones-validacion`). El Builder lo copia a
> `docs/informe/informe-comparativo.md`, inserta las capturas reales de `/docs` y exporta a PDF
> de **2 páginas: portada + contenido** (tareas E2–E4 y F1–F4). Texto de la tabla ya definitivo; solo faltan evidencias.

**Proyecto**: `saas-pedidos-api` — API multi-tenant de pedidos (FastAPI + Pydantic), datos en memoria,
aislamiento por `tenant_id` en la ruta.

---

## 1. Contexto

`saas-pedidos-api` expone el recurso `pedido` con 5 rutas bajo `/api/{tenant_id}/pedidos`
(listar, obtener, registrar, cambiar estado, eliminar). La validación del dominio (`cantidad > 0`,
`total > 0`, catálogo de estados) vive en modelos Pydantic y se documenta sola en `/docs`. Cada tienda
(`tenant_id`) tiene su propia partición de datos: un pedido de `tienda_norte` responde **404** si se
consulta por `tienda_sur`. Esto fija el punto de partida del cuadro: ¿es esto MVC con FastAPI, o es
API-First de verdad?

## 2. Cuadro comparativo

| Criterio | MVC Clásico | MVT (Django) | API-First (FastAPI) — **este proyecto** |
|---|---|---|---|
| **Origen de la verdad** | Modelo + vista: el HTML renderizado es el estado publicado | Modelo + queryset: la DB define el estado | Contrato OpenAPI: el JSON y sus schemas son el estado publicado |
| **Flujo de una petición** | Request → Controller → modelo → vista → HTML | Request → URLconf → vista → ORM → plantilla | Request → ruta → schema Pydantic → lógica → JSON |
| **Controlador de eventos** | Controller explícito (Spring MVC, Struts) | URLconf + vistas clases/funciones; signals en el ORM | Decorador de ruta (`@app.put`); sin controller propio |
| **Respuesta al cliente** | HTML (+ algo de JS/CSS), estado en la vista | HTML renderizado por plantilla; DRF añade JSON | JSON tipado; el cliente decide la UI |
| **Contrato de datos** | Beans/DTOs por caso de uso | `models.py` (ORM) + serializers (DRF) | `schemas.py` con Pydantic: una clase = un contrato |
| **Validación** | En controller o bean, con mensajes propios | `forms.py` / validators del modelo | `Field(gt=0)`: **422** automático y visible en `/docs` |
| **Documentación** | Manual o plugin de Spring | Auto (admin, DRF browsable API) | Auto: `/docs` (Swagger UI) y `/redoc` desde el código |
| **Aislamiento multi-tenant** | Sesión/roles; el esquema se filtra en las queries | Esquema o DB por tenant, o filtro en managers | `tenant_id` en la ruta + partición del storage (**datos, no seguridad**) |
| **Cuándo elegirlo** | App web monolítica con SSR y equipo Java/.NET | CRUD con admin, ORM y poco boilerplate | Backend consumido por varios clientes (web, móvil, integraciones) |

## 3. Evidencia en `/docs`

*(Pendiente: insertar las 2 capturas generadas en la tarea E2–E3 y la transcripción de la tarea E4.)*

**Comando de la app**

```bash
cd saas-pedidos-api && .venv/bin/uvicorn main:app --reload --port 8000
```

**Comando de captura**

```bash
firefox --headless --screenshot docs/capturas/docs-endpoints.png \
  --window-size=1600,2000 http://127.0.0.1:8000/docs
```

**Transcripción de pruebas**

*(Pendiente: 6 casos — POST 422, POST 201, PUT 200, DELETE 200, GET/DELETE 404, operación cruzada 404.)*

## 4. Conclusión

Este proyecto es **API-First**: el contrato (OpenAPI) se deriva del código, la validación vive en los
schemas Pydantic y no hay ni vista ni template; `/docs` es la interfaz de desarrollo. El `tenant_id`
en la ruta hace del aislamiento una propiedad estructural del endpoint. **MVC Clásico** sigue siendo
mejor cuando la página renderizada en servidor es el producto y el equipo vive en Spring/Struts.
**MVT (Django)** gana cuando el CRUD viene con admin, ORM y migraciones ya resueltas. Aquí el
consumidor es un cliente (web/móvil) y el recurso se expone por URL, por lo que API-First reduce
acoplamiento y entrega contrato verificable.

## 5. Nota de límites

Los datos viven **en memoria** (se pierden al reiniciar) y el aislamiento es **partición de datos**,
no una frontera de seguridad: no hay autenticación y conocer un `tenant_id` da acceso a sus pedidos.
En producción ambos puntos exigirían persistencia y control de acceso por token.
