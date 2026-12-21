# ODD — U4 T1 Fase 3: Cierre de puertos de PostgreSQL y Redis

**Severidad**: HIGH (exposición de datos)
**Padre**: `docs/U4T1/TAEOSBLDC.md` + `docs/U4T1/Guía de Trabajo Autónomo.pdf` (Fase 3)
**Ámbito**: `unidad3-saas-demo/docker-compose.yml`
**Origen**: bases de datos accesibles desde el host.

## Problema (hallazgos con evidencia)

- `docker-compose.yml:89-90`: PostgreSQL publicado `5434:5432`.
- `docker-compose.yml:103-104`: Redis publicado `6379:6379`.
- `docker-compose.yml:75-76`: `vite:5173` también publicado (dev server, no debe existir en el perfil endurecido).
- Cualquier proceso del host puede conectarse a las bases con la contraseña por defecto.

## Scope (A-F)

- **A. PostgreSQL sin `ports:`**: usar solo `expose: ["5432"]`.
- **B. Redis sin `ports:`**: usar solo `expose: ["6379"]`.
- **C. Único punto de entrada**: `ports:` habilitado solo para el HTTP de la API (ej. `8000:8000`) o el proxy inverso.
- **D. Vite fuera del perfil endurecido**: mover el servicio `vite` a un perfil `dev` (o compose override) y no levantarlo con `up -d`.
- **E. Prueba de cierre desde el host**: `nc -zv localhost 5434`, `nc -zv localhost 6379`, `psql -h localhost -p 5434`, `redis-cli -p 6379 ping` deben fallar; la API y el worker siguen conectando por DNS interno (`db:5432`, `redis:6379`).
- **F. Docs**: diagrama de puertos (host → contenedor) en README.

## Checklist

- [ ] A. PostgreSQL solo `expose`.
- [ ] B. Redis solo `expose`.
- [ ] C. Solo la API publica puerto.
- [ ] D. `vite` en perfil `dev`.
- [ ] E. Evidencia de rechazo desde el host + conexión interna operativa.
- [ ] F. Diagrama de puertos en README.

## Criterio de aceptación

- `docker compose ps` no muestra puertos de 5432/6379 mapeados al host.
- Desde el host: conexión rechazada a ambos puertos.
- Flujo E2E de la API (login → crear pedido → job) sigue funcionando usando nombres de servicio.

## Verificación

```bash
cd unidad3-saas-demo
docker compose up -d
docker compose ps
nc -zv localhost 5434   # debe fallar
nc -zv localhost 6379   # debe fallar
docker compose exec app sh -c "nc -zv db 5432 && nc -zv redis 6379"   # debe funcionar
```
