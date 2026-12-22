# Informe Técnico U4 · Auditoría, Endurecimiento y Orquestación con Docker Compose

## Ficha de Identificación y Validación Cruzada

| Campo | Dato registrado |
|---|---|
| Autor del proyecto / informe | Yandris Rivera Torres (auditor) |
| URL del repositorio propio | [PENDIENTE — repositorio de Yandris] |
| Revisor asignado (quien desplegó mi proyecto en máquina ajena) | [PENDIENTE] |
| Estudiante verificado (a quien le realicé el despliegue y auditoría) | Andy Bryan Alejandro Vera |
| URL del repositorio verificado | https://github.com/Brydyan/Programaci-n-Web |
| Entorno de despliegue limpio | Linux · Docker 29.10.2 · Compose 5.8.1 · 2026-12-22 |

> **Regla de roles:** la guía prohíbe la revisión en pareja A ↔ B. Si el revisor de
> mi proyecto es la misma persona a la que yo audito, la cadena debe cerrarse con
> un tercer estudiante (ej. A revisa a B, B revisa a C, C revisa a A). Los campos
> pendientes deben completarse antes de la entrega.

## 1. Resumen ejecutivo

Se auditó el proyecto **MultiCatálogo** (backend Go/Fiber, PostgreSQL y Redis,
con frontend SPA) alojado en `https://github.com/Brydyan/Programaci-n-Web`, y se
endureció su orquestación con Docker Compose según los criterios de las Fases 1
a 4 de la guía. El despliegue limpio se ejecutó en una máquina ajena (Linux,
Docker 29.10.2, Compose 5.8.1) y se validó el flujo funcional completo.

Resultados principales:

- La imagen del backend pasó de **60 519 584 bytes (57,7 MiB) ejecutándose como
  root** a **47 365 845 bytes (45,2 MiB) ejecutándose como `app` (uid 100)**:
  **−21,7 %** de tamaño y eliminación total del privilegio de root.
- PostgreSQL y Redis dejaron de publicar puertos al host (`5433:5432` y
  `6379:6379`); ahora sólo usan `expose` dentro de una red `bridge` interna. La
  conexión desde el host fue **rechazada** en los puertos 5432, 5433 y 6379.
- Los datos sobreviven a `docker compose down` + `up -d`: el pedido creado antes
  de destruir los contenedores siguió íntegro después.
- Se verificó el reinicio automático tras una caída abrupta del proceso
  (`RestartCount` de 0 a 1, servicio `healthy` de nuevo).
- Se retiraron del control de versiones la clave privada TLS (`certs/key.pem`)
  y el certificado local; ahora se generan con `make certs` y están ignorados
  por git.

**Resultado de la auditoría al compañero: Aprobado con observaciones.**

## 2. Contexto y alcance

La guía describe un backend Laravel + PostgreSQL de la tarea U3 T4. El proyecto
entregado en este repositorio es un **backend equivalente en Go/Fiber** con
PostgreSQL y Redis; el alcance acordado para esta entrega fue **únicamente el
proyecto Go de la raíz** (el subdirectorio `unidad3-saas-demo` quedó excluido).
Los criterios de endurecimiento evaluados (red aislada, secretos, volúmenes,
multi-stage, non-root, cierre de puertos, healthchecks, orden de arranque y
reinicio) son independientes del framework y se aplican de forma directa.

Componentes auditados:

- `docker-compose.yml` (orquestación de desarrollo).
- `deploy/docker-compose.prod.yml` (orquestación de producción).
- `Dockerfile` de la raíz (imagen "todo en uno": API + SPA, usada por Heroku).
- `backend/Dockerfile` (imagen de la API).
- `frontend/Dockerfile`, `nginx.conf`, `Makefile`, `.gitignore`, `certs/`.

## 3. Entorno y método

- Máquina del auditor (máquina ajena para el proyecto): Linux amd64.
- Docker Engine 29.10.2, Docker Compose 5.8.1, Go 1.27.5 en el host.
- Fecha de ejecución: 2026-12-22.
- Método: diagnóstico estático de los archivos → corrección → despliegue real
  con `docker compose up -d --build` → captura de evidencia → pruebas de
  persistencia, reinicio, cierre de puertos y flujo E2E.

## Sección A – Auditoría y endurecimiento del proyecto

### A.1 Diagnóstico inicial (Antes vs. Después)

| # | Hallazgo | Antes | Después |
|---|---|---|---|
| 1 | Credenciales de PostgreSQL en claro | `admin/secret` en compose y Makefile | `.env` (ignorado) + `.env.example` sin secretos |
| 2 | Puertos de datos publicados | `5433:5432`, `6379:6379` | `expose` únicamente; red interna |
| 3 | Ejecución como superusuario | API como root | usuario `app` (uid 100) |
| 4 | Red | red por defecto | `app_net` + `data_net` (`internal: true`) |
| 5 | Persistencia de Redis | sin volumen | `multicatalogo_redisdata` (AOF) |
| 6 | Healthchecks | sólo Postgres | Postgres, Redis y API |
| 7 | Orden de arranque | Redis `service_started` | ambos `service_healthy` |
| 8 | Política de reinicio | `on-failure` parcial | `unless-stopped` en todos |
| 9 | `.dockerignore` | inexistente | raíz y `backend/` |
| 10 | Clave privada TLS versionada | `certs/key.pem` en Git | ignorada (`make certs`) |
| 11 | Imagen backend | 60,5 MB, root | 47,4 MB, non-root |
| 12 | Permisos de contenedor | sin restricciones | `no-new-privileges`, `cap_drop: ALL` en la API |

### A.2 Cambios aplicados

- **`docker-compose.yml`** reescrito con los bloques `services`, `networks`,
  `volumes` y `env_file`; sin bind mounts de código; sólo la API publica `3000`.
- **`backend/Dockerfile`** multi-etapa (builder `golang:1.26-alpine` → runtime
  `alpine:3.22`), usuario `app` sin privilegios, `HEALTHCHECK` contra
  `/api/health` y binario estático con `-trimpath -ldflags "-s -w"`.
- **`Dockerfile` raíz** endurecido (runtime non-root, versión fijada, healthcheck).
- **`.dockerignore`** en raíz y backend para excluir `.env`, secretos, artefactos
  y documentación del contexto de build.
- **`.env.example`** documentado; `.env` real sólo en local (ignorado por git).
- **`docker-compose.dev.yml`** como overlay explícito para desarrollo: publica
  PostgreSQL y Redis únicamente en loopback `127.0.0.1`.
- **`deploy/docker-compose.prod.yml`** alineado: redes, healthchecks, volumen
  Redis y contexto de build correcto.

### A.3 Evidencia técnica

**Estado y salud de los servicios**

```
$ docker compose ps
NAME                       IMAGE                         STATUS                    PORTS
multicatalogo-backend-1    multicatalogo-backend:local   Up (healthy)              0.0.0.0:3000->3000/tcp
multicatalogo-postgres-1   postgres:16-alpine            Up (healthy)              5432/tcp
multicatalogo-redis-1      redis:7-alpine                Up (healthy)              6379/tcp
```

PostgreSQL y Redis aparecen como `5432/tcp` y `6379/tcp` (puerto `expose`, sin
mapeo), mientras que la API sí publica `0.0.0.0:3000->3000/tcp`: único punto de
entrada al host.

**Ejecución sin privilegios**

```
$ docker compose exec -T backend sh -c 'whoami; id'
app
uid=100(app) gid=101(app) groups=101(app)

$ docker top multicatalogo-postgres-1 -o pid,user,comm   →  postgres (uid 70)
$ docker top multicatalogo-redis-1   -o pid,user,comm   →  redis-server (uid 999)
```

**Cierre de puertos de datos desde el host**

```
$ ss -ltn | grep -E ':(5432|5433|6379)\s'
(ningún puerto escuchando en el host)

$ for p in 5432 5433 6379; do (exec 3<>/dev/tcp/127.0.0.1/$p) 2>/dev/null \
      && echo "$p: ABIERTO" || echo "$p: CERRADO (conexión rechazada)"; done
5432: CERRADO (conexión rechazada)
5433: CERRADO (conexión rechazada)
6379: CERRADO (conexión rechazada)
```

**Comunicación interna por DNS de servicio**

```
$ curl -s http://localhost:3000/api/health
{"message":"Servidor Go/Fiber operativo","status":"ok"}

$ docker compose exec -T redis redis-cli --scan
productos:all
red:tree:v0:all
```

Las claves de caché prueban que la API resolvió `redis:6379` por DNS interno y
lo usó realmente; el log de la API muestra la conexión a `postgres:5432`.

**Flujo E2E (JWT, pedido, comisión y persistencia)**

```
$ curl -X POST /api/login -d '{"email":"admin@upse.edu.ec","password":"12345678"}'
{"token":"eyJhbGciOiJIUzI1NiIs...","email":"admin@upse.edu.ec","rol":"admin"}

$ curl -H "Authorization: Bearer $TOKEN" /api/admin/pedidos      → HTTP 200
$ curl -H "Authorization: Bearer $TOKEN" /api/red                 → HTTP 200

$ curl -X POST /api/checkout -H "Authorization: Bearer $CTOKEN" -d '{...}'
{"id":1,"usuario_id":2,"total":100,"estado":"pendiente",...}      → HTTP 201

$ psql> SELECT id, usuario_id, total, estado FROM pedidos;
 1 | 2 | 100.00 | pendiente
$ psql> SELECT id, nivel, monto, pedido_id FROM comisiones;
 1 | 1 | 10.00 | 1
```

**Persistencia tras destruir y recrear contenedores**

```
antes   : 1|100.00|pendiente
$ docker compose down      # contenedores y redes eliminados, volúmenes intactos
$ docker compose up -d
después : 1|100.00|pendiente
```

**Reinicio automático ante caída abrupta**

```
$ docker inspect --format '{{.RestartCount}}' multicatalogo-backend-1   → 0
$ docker compose exec -T backend sh -c 'kill -TERM 1'                  # caída del proceso
$ docker inspect --format '{{.RestartCount}}' multicatalogo-backend-1   → 1
$ docker compose ps   →  Up 24 seconds (healthy)
$ curl /api/health    →  HTTP 200
```

**Consumo de recursos**

```
NAME                       CPU %    MEM USAGE / LIMIT      PIDS
multicatalogo-backend-1    0.01%    9.191MiB / 14.82GiB      6
multicatalogo-postgres-1   0.00%    20.87MiB / 14.82GiB      7
multicatalogo-redis-1      0.39%    10.5MiB / 14.82GiB       6
```

**Reducción de tamaño de imagen**

```
ANTES   multicatalogo-backend:antes  60519584 bytes (root)
DESPUÉS multicatalogo-backend:local  47365845 bytes (app, uid 100)
Reducción: 13 153 739 bytes = 21,7 %
```

## Sección B – Evidencia de despliegue propio en máquina ajena

[PENDIENTE: capturas del compañero revisor desplegando el proyecto propio de
Yandris en su equipo, con `docker compose up -d --build`, `docker compose ps` y
prueba E2E. Este bloque debe completarlo el revisor asignado.]

## Sección C – Acta de verificación realizada a un compañero

**Proyecto verificado:** MultiCatálogo (Go/Fiber + PostgreSQL + Redis)

**Estudiante verificado:** Andy Bryan Alejandro Vera

**Repositorio:** https://github.com/Brydyan/Programaci-n-Web

**Auditor:** Yandris Rivera Torres

**Máquina de despliegue:** Linux · Docker 29.10.2 · Compose 5.8.1 · 2026-12-22

### C.1 Lista de cotejo

| N.° | Criterio de auditoría | Cumple |
|---|---|---|
| 1 | Estructura declarativa y secretos: `services`, `networks`, `volumes`, `env_file`; `.env.example` sin secretos | **Sí** |
| 2 | Despliegue limpio reproducible con `docker compose up -d --build` copiando `.env.example` a `.env` | **Sí** |
| 3 | Multi-stage build optimizado con `.dockerignore` y sin dependencias de desarrollo en la imagen final | **Sí** |
| 4 | Ejecución sin usuario root en la API (`whoami`/`id` = app, uid 100) con permisos mínimos | **Sí** |
| 5 | Red aislada y cierre de puertos 5432/6379 (`expose`, sin `ports`), conexión interna por DNS | **Sí** |
| 6 | Persistencia con volúmenes nombrados verificada tras `down` + `up` | **Sí** |
| 7 | Healthchecks (PostgreSQL, Redis, API) y `depends_on` con `service_healthy` | **Sí** |
| 8 | Reinicio automático configurado y verificado ante caída | **Sí** |
| 9 | Flujo E2E y diagnóstico en vivo (JWT, pedidos, logs, stats) | **Sí con observación** |

**Observación del ítem 9:** el proyecto Go no implementa un *worker* de colas
separado; Redis se usa como caché y el trabajo asíncrono posterior al commit se
ejecuta en una goroutine del propio proceso de la API. El flujo E2E (login con
JWT, catálogo, listado admin, checkout con escritura del pedido y del ledger de
comisiones en PostgreSQL) sí quedó demostrado. Si se exigiera un worker
independiente habría que añadirlo como servicio aparte.

### C.2 Resultado

- [ ] Aprobado
- [x] **Aprobado con observaciones**
- [ ] No reproducible / Rechazado

### C.3 Resumen técnico del auditor

El proyecto levanta limpio en una máquina ajena con `docker compose up -d
--build` a partir de `.env.example`, sin editar código. La API corre sin root
(uid 100), PostgreSQL y Redis no son accesibles desde el host y los datos
persisten entre recreaciones. Se corrigieron en la auditoría las credenciales en
claro del compose/Makefile, la exposición de puertos, la ausencia de
`.dockerignore`, el Redis sin volumen ni healthcheck y la clave privada TLS
versionada; la imagen final mide 47,4 MB (−21,7 %). Mejoras recomendadas: añadir
un worker de colas independiente si el negocio lo requiere, fijar todas las
imágenes por digest y completar los roles de validación cruzada con un tercer
estudiante para no incurrir en la pareja A ↔ B.

## 4. Limitaciones y recomendaciones

1. **No hay worker de colas**: el backend Go usa Redis como caché; las tareas
   posteriores al commit corren en goroutines. Si se requiere el servicio
   `worker` de la guía, debe implementarse explícitamente.
2. **Imágenes**: están fijadas por etiqueta menor (`postgres:16-alpine`,
   `redis:7-alpine`, `alpine:3.22`); para producción conviene fijarlas por
   digest.
3. **Validación cruzada**: falta completar el revisor del proyecto propio y
   garantizar que revisor ≠ evaluado, con un mínimo de tres estudiantes.
4. **Certificados TLS**: los de `certs/` eran locales/autofirmados y quedaron
   fuera de Git; regenerar con `make certs`.

## 5. Conclusiones

El proyecto cumple los controles de las Fases 1 a 4 de la guía tras el
endurecimiento: orquestación declarativa con `env_file`, red interna sin puertos
de datos, volúmenes nombrados con persistencia demostrada, build multi-etapa sin
root, healthchecks con arranque ordenado y reinicio automático verificado. El
despliegue limpio en máquina ajena fue reproducible y el flujo funcional E2E
quedó evidenciado con datos reales en PostgreSQL y Redis.

## Anexo – Comandos reproducibles

```bash
git clone https://github.com/Brydyan/Programaci-n-Web.git
cd Programaci-n-Web
cp .env.example .env      # completar POSTGRES_PASSWORD y JWT_SECRET
docker compose up -d --build
docker compose ps
curl -s http://localhost:3000/api/health
docker compose exec -T backend sh -c 'whoami; id'
docker compose logs -f backend
docker compose stats
docker compose down && docker compose up -d
```
