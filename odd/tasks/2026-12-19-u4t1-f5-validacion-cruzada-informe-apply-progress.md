# Apply Progress — U4 T1 Fase 5: Validación cruzada e informe

**ODD**: `odd/tasks/2026-12-19-u4t1-f5-validacion-cruzada-informe.md`
**Fecha**: 2026-12-19
**Rama**: `feature/reservation-system`
**Runner**: despliegue `docker compose up -d --build` + E2E de la API

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Ficha de identificación | pendiente | |
| B. Despliegue propio en máquina ajena | pendiente | |
| C. Lista de cotejo al compañero | pendiente | |
| D. E2E (token + tenant + worker + persistencia) | pendiente | |
| E. Acta de verificación | pendiente | |
| F. Informe PDF (≤ 10 páginas) | pendiente | |

## Roles

| Rol | Nombre completo | URL repo |
|-----|-----------------|----------|
| Autor | | |
| Revisor (despliega mi proyecto) | | |
| Verificado (yo lo audito) | | |

## Lista de cotejo del verificado (9 ítems)

| # | Criterio | Sí/No | Observación |
|---|----------|-------|-------------|
| 1 | Estructura declarativa + secretos | | |
| 2 | Despliegue limpio reproducible | | |
| 3 | Multi-stage + `.dockerignore` | | |
| 4 | Ejecución non-root | | |
| 5 | Red aislada + puertos cerrados | | |
| 6 | Persistencia con volúmenes | | |
| 7 | Healthchecks + orden | | |
| 8 | Reinicio automático | | |
| 9 | Flujo E2E + diagnóstico en vivo | | |

Resultado: [ ] Aprobado  [ ] Aprobado con observaciones  [ ] Rechazado

## Blockers

No ejecutable todavía: requiere datos e infraestructura que no están en el repositorio.

- Datos de la ficha (A): nombre del autor, nombre del revisor, nombre del estudiante verificado, URL del repo propio y URL del repo verificado.
- Repo del compañero verificado accesible (C, E).
- Máquina ajena del revisor para el despliegue propio (B) y sus capturas.
- Entorno de despliegue (SO, versión Docker/Compose, fecha/hora) de cada máquina.

Con esos datos se completan B, C, D, E y el PDF (F). Mientras falten, el ODD queda pendiente.

## Evidencia

(pendiente: capturas y salidas de comandos)
