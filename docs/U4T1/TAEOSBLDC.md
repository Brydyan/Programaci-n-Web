# U4 T1 — Endurecimiento y Orquestación Segura de Backend Laravel con Docker Compose

> Con base en la guía y las diapositivas adjuntas, deberán auditar, endurecer y orquestar con Docker Compose su proyecto backend de Laravel y PostgreSQL y, adicionalmente, evaluar el despliegue limpio del proyecto de un compañero en su propia máquina.

## Reglas obligatorias de validación cruzada

- Cada estudiante debe tener un revisor (compañero que despliega y valida su proyecto en una máquina ajena) y un estudiante evaluado (compañero a quien le realiza la verificación del despliegue y del cumplimiento de los requisitos).
- El revisor y el estudiante evaluado NO pueden ser la misma persona (no se permiten revisiones en pareja A ↔ B).
- El informe debe incluir obligatoriamente los nombres completos de ambas personas.

## Elementos obligatorios de la entrega

1. **Repositorio Git**: https://github.com/Brydyan/Programaci-n-Web — rama `brydyan/u4t1-correciones`
2. **Proyecto propio (Informe PDF)**: Evidencia técnica de la auditoría y despliegue.
3. **Ficha del evaluado**: Lista de cotejo con evidencias de la auditoría al compañero.

---

## Documentación del proyecto (para el revisor)

Toda la documentación técnica está en [`docs/`](../):

| Documento | Descripción |
|---|---|
| [../despliegue.md](../despliegue.md) | **Empezar aquí** — clonar, configurar, levantar, verificar |
| [../arquitectura.md](../arquitectura.md) | Servicios Docker, multi-tenancy, BD, Redis |
| [../rutas.md](../rutas.md) | Todas las rutas HTTP con contratos y comportamiento |
| [../datos-prueba.md](../datos-prueba.md) | Credenciales, URLs por tenant, escenarios de prueba |
| [../endurecimiento.md](../endurecimiento.md) | Fases F1-F4 con comandos de verificación y checklist |

---

## Ficha de Identificación

| Campo | Valor |
|---|---|
| **Estudiante evaluado** | Andy Alejandro |
| **Repositorio** | https://github.com/Brydyan/Programaci-n-Web |
| **Rama** | `brydyan/u4t1-correciones` |
| **Stack** | Laravel 13 / PHP 8.4 / PostgreSQL 16 / Redis 7 / Docker Compose v2 |
| **Fecha** | 2026-12-20 |

---

## Resumen de fases implementadas

| Fase | Descripción | Veredicto |
|---|---|---|
| F1 | Secretos externalizados, red `backend`, volúmenes nombrados, perfil dev separado | ✅ PASS |
| F2 | Dockerfile multi-stage (builder/assets/runtime), usuario `appuser` uid 1001, imagen ~261 MB | ✅ PASS |
| F3 | PostgreSQL y Redis sin puertos al host (`expose` solo), único punto de entrada HTTP `:8000` | ✅ PASS |
| F4 | Healthchecks en db/redis/app, `service_healthy` deps, `restart: unless-stopped` en todos | ✅ PASS |

---

## Notas para el Informe PDF

**Sección A — Proyecto propio:**
- Nombre del revisor (persona que desplegó en máquina ajena): _____________
- Adjuntar evidencias: `docker compose ps` (healthy), `nc` (refused), `id` (appuser), reinicio automático

**Sección B/C — Validación cruzada:**
- Ver `docs/U4T1/Ficha de Identificación y Validación Cruzada.pdf`
- Ver `docs/U4T1/Guía de Trabajo Autónomo.pdf` para la rúbrica
