# ODD — CI: Docker Hardening Workflow Fixes

Branch: brydyan/u4t1-correciones
Delivery: inline, feature branch
Workflow: `.github/workflows/ci-saas-demo.yml`

## Specs

**S1** — F2: Check de composer/git usa lógica rota. Código actual:
```bash
docker compose exec -T app sh -c "which composer 2>/dev/null" \
  && (echo "FAIL: composer found in runtime image" && exit 1) || true
```
El `|| true` al final absorbe el `exit 1` del subshell: si `which composer` tiene éxito (herramienta presente → FAIL), el step termina con código 0 de todas formas. El check pasa aunque falle. Es un false negative.

Fix: reescribir con estructura `if/then/fi`:
```bash
if docker compose exec -T app sh -c "which composer 2>/dev/null"; then
  echo "FAIL: composer found in runtime image"
  exit 1
fi
```
Mismo patrón para `git`.

**S2** — F4: `docker kill unidad3-app` envía SIGKILL directamente al daemon de Docker. Docker interpreta esto como una parada manual y la política `restart: unless-stopped` NO se activa. El contenedor queda en estado `exited`. El step falla tras 25s de espera.

La prueba válida de resiliencia es matar el proceso interno (PID 1 dentro del contenedor) para que Docker lo vea como un crash y dispare el restart automático.

Fix: reemplazar `docker kill unidad3-app` por:
```bash
docker compose exec -T app kill -9 1
```
Esto mata el proceso supervisord/php-fpm que actúa como PID 1, Docker detecta que el contenedor terminó inesperadamente y aplica `restart: unless-stopped`.

**S3** — F3 (mejora): El check actual verifica `nc -zv localhost 5432` y `nc -zv localhost 6379`. Esto es correcto para la configuración hardened actual, pero no detectaría si alguien agrega un `ports:` en un servicio de datos con un puerto diferente (como el 5434 que tenía la config anterior).

Fix adicional: agregar step que use `docker compose config` para verificar que ningún servicio de datos publica puertos hacia el host:
```bash
published=$(docker compose config --format json \
  | python3 -c "import sys,json; cfg=json.load(sys.stdin); \
    svc=cfg.get('services',{}); \
    [print(n,p) for n,s in svc.items() \
     if n!='app' \
     for p in (s.get('ports') or [])]")
if [ -n "$published" ]; then
  echo "FAIL: data service exposes ports: $published"
  exit 1
fi
echo "PASS: no data service publishes ports to host"
```

## Tasks

| ID | Spec | Ruta | Status | Commit |
|----|------|------|--------|--------|
| T1 | S1 | inline | done | brydyan/u4t1-correciones |
| T2 | S2 | inline | done | brydyan/u4t1-correciones |
| T3 | S3 | inline | done | brydyan/u4t1-correciones |

## Log

L1 — Agente implementador replicó el job hardening localmente (puerto 8090, proyecto aislado u4t1-ci). Resultados: F1 ✅, F2 non-root ✅, F2 composer/git ✅ por accidente (||true), F3 puertos ✅, F3 /up ✅, F4 healthy ✅, F4 restart ❌ (docker kill = stop manual). Nota: `.env.example` SÍ existe en git (confirmado con `git ls-files`); el fallo local del agente fue por contexto de ejecución, no por archivo faltante.

Evidence file paths:
- `.github/workflows/ci-saas-demo.yml` (líneas 122-127 F2, líneas 165-176 F4, líneas 130-144 F3)
