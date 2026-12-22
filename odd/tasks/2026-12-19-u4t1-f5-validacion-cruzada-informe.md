# ODD — U4 T1 Fase 5: Validación cruzada, despliegue limpio e informe

**Severidad**: HIGH (entrega calificable)
**Padre**: `docs/U4T1/TAEOSBLDC.md` + `docs/U4T1/Guía de Trabajo Autónomo.pdf` (Fase 5 y entregables) + `docs/U4T1/Ficha de Identificación y Validación Cruzada.pdf`
**Ámbito**: evidencia e informe (no código)
**Origen**: entregable final de la tarea U4 T1.

## Problema

Falta ejecutar y evidenciar la validación cruzada: despliegue del proyecto propio en máquina ajena (revisor), auditoría del proyecto de un compañero (verificado) y el informe PDF con las tres secciones. Regla de roles: revisor ≠ verificado, con cadena o rotación de al menos 3 estudiantes.

## Scope (A-F)

- **A. Ficha de identificación** al inicio del informe: autor + URL repo propio, revisor asignado, estudiante verificado + URL repo verificado, entorno de despliegue (SO, versión Docker/Compose, fecha/hora).
- **B. Despliegue propio en máquina ajena** (rol revisor): evidencia de `docker compose up -d --build`, `docker compose ps` (healthy), logs, stats y prueba E2E en el equipo del revisor (usuario/hostname distinto).
- **C. Verificación cruzada al compañero**: clonar su repo, `.env` desde `.env.example`, levantarlo y completar la lista de cotejo de 9 ítems (Sí/No + observaciones + al menos una captura por cada Sí).
- **D. Flujo E2E**: en ambos despliegues, autenticación por token con contexto tenant; crear pedido/reserva y cambiar estado con los endpoints reales del proyecto (revisar `openapi-reservations.yaml` o `php artisan route:list`); evidencia de job procesado por el worker en Redis; persistencia tras `down`/`up -d`.
- **E. Acta de la verificación** (Sección C): tabla de cumplimiento, observaciones técnicas y conclusión (Aprobado / Aprobado con observaciones / Rechazado) del proyecto del compañero.
- **F. Informe PDF final (máx. 10 páginas)**: Sección A (auditoría propia antes/después), Sección B (despliegue propio en máquina ajena), Sección C (acta al compañero).

## Checklist

- [ ] A. Ficha completa con ambos nombres y URLs.
- [ ] B. Evidencia del despliegue propio en máquina del revisor.
- [ ] C. Lista de cotejo del compañero completada con capturas.
- [ ] D. E2E verificado en ambos despliegues.
- [ ] E. Acta con conclusión.
- [ ] F. PDF con las tres secciones y ≤ 10 páginas.

## Criterio de aceptación (rúbrica, 5 x 2 pts)

1. Auditoría, red aislada y persistencia verificada tras recrear contenedores.
2. Multi-stage + non-root verificado en API y worker.
3. Puertos 5432/6379 cerrados al host con evidencia.
4. Healthchecks + `service_healthy` + reinicio probado.
5. Regla de roles distintos cumplida; evidencia completa del despliegue ajeno y del E2E.

## Verificación

```bash
# En máquina limpia (revisor o compañero verificado):
git clone <repo> && cd <repo>
cp .env.example .env
docker compose up -d --build
docker compose ps
docker compose logs -f
docker compose stats
docker compose exec app whoami && docker compose exec app id
# E2E: login, crear pedido, cambiar estado, verificar worker + persistencia
docker compose down && docker compose up -d
```
