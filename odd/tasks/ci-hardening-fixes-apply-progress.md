# Apply Progress — CI: Docker Hardening Workflow Fixes

**ODD**: `odd/tasks/ci-hardening-fixes.md`
**Fecha**: 2026-12-19
**Rama**: brydyan/u4t1-correciones (cambios sin commit)
**Runner**: replicación local del job `hardening` de `.github/workflows/ci-saas-demo.yml`
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| ID | Spec | Estado | Detalle |
|----|------|--------|---------|
| T1 | S1 | ya aplicado | El check de composer/git usa `if/then/fi` (sin `|| true`). Verificado en el workflow. |
| T2 | S2 | corregido ahora | El step actual usaba `docker compose exec -T app kill -9 1`, que **no mata el PID 1** (ver abajo). Se reemplazó por la simulación de crash probada y se añadió un gate de `RestartCount`. |
| T3 | S3 | ya aplicado | Step "F3 — no data service publishes ports to host" con `docker compose config --format json` + python3. |

## Discrepancia S2 (evidencia sobre el documento)

`kill -9 1` ejecutado dentro del contenedor no termina el contenedor: el kernel no aplica señales sin handler al PID 1 del namespace (verificado empíricamente en U4T1-04: `State=running`, `RestartCount=0`). Con el step anterior el check pasaría **sin probar el reinicio** (falso positivo).

Implementado en su lugar (probado en U4T1-04: reinicio automático con `RestartCount=1` y vuelta a `healthy`):

```bash
docker compose exec -T app sh -c 'for p in $(ps -o pid,args | grep "php -S" | grep -v grep | awk "{print \$1}"); do kill -9 "$p"; done'
# espera 25s y exige State=running AND RestartCount>=1
```

El gate de `RestartCount` evita que cualquier no-op vuelva a dar falso positivo.

## Evidence

- `bash -n` sobre el script extraído del step: sintaxis OK.
- S1/S3 verificados leyendo el workflow.
- **Validación dinámica** (proyecto aislado `u4t1-ci`, puerto 8090, tu stack intacto):
  - F1 credenciales inline: PASS
  - F2 non-root: PASS (`uid=1001`)
  - F2 composer/git (if/then corregido): PASS
  - F3 puertos host 5432/6379: PASS (cerrados)
  - F3 `docker compose config --format json` sin `ports` en servicios de datos: PASS
  - F3 `/up`: PASS ("Application up")
  - F4 healthy: PASS (app, db, redis)
  - F4 reinicio tras crash: **PASS** (`RestartCount` 0→1, `state=running`, `/up` responde)

## Blocker

- Resuelto: el daemon de Docker estaba caído; con el usuario relanzándolo se completó la validación.
- Corrección de un dato previo: `unidad3-saas-demo/.env.example` **sí existe** y está en git (creado por otra sesión), así que el step "Prepare env files" del CI no está roto por archivo faltante.

## Notas

- Delegación a subagentes no disponible (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
