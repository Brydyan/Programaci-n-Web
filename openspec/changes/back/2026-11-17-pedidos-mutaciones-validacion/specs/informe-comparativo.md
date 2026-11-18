# Spec — Informe comparativo MVC / MVT / API-First (2 páginas: portada + contenido)

**SDD**: `2026-11-17-pedidos-mutaciones-validacion`
**Entregables**: `docs/informe/informe-comparativo.md`, `.pdf`, `docs/capturas/*.png` (raíz del repo)

---

## 1. Objetivo

Demostrar, con evidencia propia y no copiada, en **una sola página**:
1. Las diferencias estructurales entre **MVC Clásico**, **MVT (Django)** y **API-First (FastAPI)**.
2. Que la implementación de este proyecto es realmente **API-First**, y no MVC disfrazado.

## 2. Restricción de formato (dura)

| ID | Restricción |
|---|---|
| R-1 | **2 páginas** en el PDF final: página 1 = portada, página 2 = contenido. Verificar con `pdfinfo` (`Pages: 2`). |
| R-2 | El cuadro comparativo es **propio** (redactado en el proyecto), no copiado de fuentes externas. |
| R-3 | Debe incluir **capturas reales** de las pruebas en `/docs` (no mockups). |
| R-4 | Formato de salida: MD (fuente) + PDF (entrega). |
| R-5 | Idioma: español. Tipografía legible: cuerpo 9-10 pt, márgenes ≥1.2 cm. |

## 3. Estructura obligatoria del informe

### Página 1 — Portada

| Elemento | Contenido |
|---|---|
| Título | "Informe comparativo" + línea "MVC Clásico vs MVT (Django) vs API-First (FastAPI)" |
| Subtítulo | Proyecto `saas-pedidos-api` + "API multi-tenant de pedidos — FastAPI + Pydantic" |
| Figura | Captura de `/docs` (6 operaciones y 8 schemas) con pie de figura numerado |
| Materia | FRAMEWORK PROGRAMACIÓN WEB |
| Autor y tutor | Andy Bryan Alejandro Vera · Ing. Carlos Eduardo Muñoz Mendoza + fecha de entrega |
| Ficha técnica | 8 filas: alcance, validación, aislamiento, evidencia, autor, tutor, materia, SDD de origen |
| Índice | Las 5 secciones del contenido |
| Pie | Regla horizontal + "Documento de entrega | 2 páginas: portada + contenido | comando de compilación" |

### Página 2 — Contenido

| Sección | Contenido | Peso en la página |
|---|---|---|
| Título | "Informe comparativo: MVC Clásico vs MVT (Django) vs API-First (FastAPI)" + subtítulo del proyecto | 6 % |
| Contexto | Qué es `saas-pedidos-api`, 1 párrafo (multi-tenant, FastAPI, `/docs`) | 8 % |
| **Cuadro comparativo** | Tabla de 9 filas × 4 columnas (criterio + 3 estilos) | 40 % |
| **Evidencia `/docs`** | 2 capturas + 4-6 líneas de transcripción de las pruebas (curl o Try-it-out) | 30 % |
| Conclusión | 4-6 líneas: cuándo usar cada estilo y por qué este proyecto es API-First | 12 % |
| Nota de límites | Almacenamiento en memoria; aislamiento por partición, no por seguridad | 4 % |

## 4. Contenido exigido del cuadro comparativo

9 criterios, una fila cada uno (texto ≤ 12 palabras por celda):

| # | Criterio | Pregunta que responde |
|---|---|---|
| 1 | Origen de la verdad | ¿Dónde vive el estado: servidor renderizado, ORM/MTV, o el contrato de la API? |
| 2 | Flujo de una petición | Entrada → validación → lógica → salida, con el nombre del actor en cada estilo |
| 3 | Controlador de eventos | Controller (Spring/Struts) vs URLconf/Views vs ruta de FastAPI |
| 4 | Respuesta | HTML renderizado vs plantilla vs JSON |
| 5 | Contrato de datos | Formularios/beans vs ORM+serializer vs modelo Pydantic |
| 6 | Validación | En controller/beans vs forms de Django vs Field/Pydantic (422) |
| 7 | Documentación | Manual vs auto (admin/DRF) vs auto (`/docs` OpenAPI) |
| 8 | Aislamiento multi-tenant | Por sesión/roles vs por esquema/DB por tenant vs por `tenant_id` en la ruta |
| 9 | Cuándo elegirlo | Un caso de uso real por estilo |

**Rigor técnico exigido en cada celda** (evita generalidades vacías):

- Nombra los artefactos reales de cada estilo (Controller/Model/View, `views.py`/`models.py`/`urls.py`,
  `app/routers` + `schemas.py`).
- Menciona el **status code** real de FastAPI en la fila de validación (422).
- En la fila de aislamiento, distinguir partición de datos vs frontera de seguridad (es el punto fuerte
  del proyecto y también su límite honesto).

## 5. Evidencia `/docs` — requisitos de las capturas

| ID | Requisito |
|---|---|
| E-1 | Captura 1: `/docs` con la lista completa de endpoints (los 5 del recurso + `GET /`), legible. |
| E-2 | Captura 2: `Try it out` ejecutado sobre `PUT .../estado` o `POST` mostrando el **422 de validación** (o el 200 del PUT) con el body de respuesta visible. |
| E-3 | Ambas capturas son de la app local en ejecución (`uvicorn main:app --reload`), no imágenes de internet. |
| E-4 | Command line reproducible registrado en el informe. |
| E-5 | Si Firefox headless no renderiza Swagger UI (JS), fallback documentado: captura de `/openapi.json` + transcripción textual de la prueba con `curl`. |

**Comando de captura (Firefox headless)**

```bash
firefox --headless --screenshot docs/capturas/docs-endpoints.png \
  --window-size=1600,2000 http://127.0.0.1:8000/docs
```

**Comando de la app**

```bash
cd saas-pedidos-api
.venv/bin/uvicorn main:app --reload --port 8000
```

## 6. Transcripción mínima de pruebas (texto bajo las capturas)

Entre 4 y 6 líneas con request + status + fragmento de respuesta, cubriendo obligatoriamente:

1. `POST` con `cantidad: 0` → **422**
2. `POST` válido → **201**
3. `PUT .../estado` → **200** con el estado nuevo
4. `DELETE` → **200**
5. `GET` del pedido borrado (o `DELETE` repetido) → **404**
6. `GET/PUT/DELETE` del pedido del otro tenant → **404**

Ejemplo de formato:

```
$ curl -i -X POST http://127.0.0.1:8000/api/tienda_norte/pedidos \
       -H 'Content-Type: application/json' \
       -d '{"cliente_final":"Ana Gómez","producto":["Tablet"],"cantidad":0,"total":500}'
HTTP/1.1 422 Unprocessable Entity
{"detail":[{"type":"greater_than","loc":["body","cantidad"], ...}]}
```

## 7. Conclusión — contenido mínimo

- Por qué este proyecto es **API-First** (contrato OpenAPI primero, `/docs` como interfaz de desarrollo,
  Pydantic como fuente única de validación, JSON como contrato).
- Cuándo **MVC Clásico** gana (app web monolítica, SSR, equipos Java/.NET).
- Cuándo **MVT (Django)** gana (ORM/admin, CRUD con boilerplate mínimo, Django REST Framework).
- Por qué **API-First** es el ajuste correcto aquí (multi-tenant por ruta, cliente desacoplado,
  consumo desde móvil/otro frontend).

## 8. Checklist de entrega

- [ ] `docs/informe/informe-comparativo.md` con las 5 secciones de §3
- [ ] Cuadro comparativo con los 9 criterios de §4
- [ ] `docs/capturas/*.png` (mín. 2, reales, legibles)
- [ ] Transcripción de pruebas (§6) con los 6 casos
- [ ] `docs/informe/informe-comparativo.pdf` con **2 páginas** verificadas (`pdfinfo` → `Pages: 2`): portada + contenido
- [ ] Enlace/ubicación de capturas referenciada desde el MD
- [ ] Sin texto de relleno: cada celda dice algo que un lector técnico pueda verificar
