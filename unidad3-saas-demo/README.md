# unidad3-saas-demo

Demo SaaS académico (Unidad 3): **Laravel 13 + PostgreSQL 16 + Laravel Breeze (Blade) + Tailwind CSS v4**, todo dockerizado.

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (`php:8.4-cli-alpine`) |
| Base de datos | PostgreSQL 16 (`postgres:16-alpine`) |
| Autenticación | Laravel Breeze — stack Blade + Alpine.js |
| CSS | Tailwind CSS v4 (`@tailwindcss/vite`) |
| Frontend build | Vite 8 + Node 22 |

## Requisitos previos

- **Docker Desktop** (o Docker Engine + plugin `docker compose`) corriendo.
- No se necesita PHP, Composer ni Node instalados localmente.
- Puertos libres: `8000`, `5173`, `5432`.

## Arquitectura de servicios

### Perfil endurecido (`docker-compose.yml`)

Sin bind mounts de código, sin Vite, secretos por `env_file` y red bridge privada:

```
 host
  |  :8000 (unico puerto de la app)
  v
+------------------------------ red backend (bridge) ------------------------------+
|                                                                                  |
|   app (Laravel)  ------------+        queue-worker (queue:work redis)             |
|        |                    |               |                                     |
|        v                    v               v                                     |
|   db:5432 (PostgreSQL)   redis:6379 (cache + colas)                               |
|        |                    |                                                     |
|        v                    v                                                     |
|   volumen pgdata        volumen redisdata                                         |
+----------------------------------------------------------------------------------+
```

| Servicio | Puerto al host | Red interna | Persistencia |
|---|---|---|---|
| `app` | `8000` | `backend` | imagen (código + vendor) |
| `queue-worker` | — | `backend` | imagen |
| `db` | — (solo interno, `expose 5432`) | `backend` | volumen `pgdata` |
| `redis` | — (solo interno, `expose 6379`) | `backend` | volumen `redisdata` |

Los servicios se resuelven entre sí por nombre DNS (`db`, `redis`), nunca por `localhost`.

### Desarrollo con hot-reload (`docker-compose.dev.yml`)

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

El overlay devuelve los bind mounts de `./src`, los volúmenes `vendor`/`node_modules` y el dev server Vite (`5173`).

### Antes vs Después (endurecimiento)

| Aspecto | Antes | Después |
|---|---|---|
| Código | bind mount `./src` | dentro de la imagen (base); bind solo en overlay dev |
| Credenciales | inline en `docker-compose.yml` | `env_file` + `.env` gitignored |
| Red | red default | red `backend` bridge con DNS por servicio |
| Puertos de datos | `5434` y `6379` publicados al host | solo `expose` en la red interna |
| Persistencia | `pgdata` | `pgdata` + `redisdata` |
| Vite | siempre levantado | solo con el overlay dev |

## Instalación en un equipo nuevo

> Los comandos se ejecutan desde la raíz del proyecto (donde está `docker-compose.yml`).

### 1. Construir la imagen de la aplicación

```bash
docker compose build app
```

### 2. Instalar dependencias de PHP

> En el perfil endurecido ya no es necesario: `vendor/` se instala dentro de la imagen (`composer install --no-dev`). Este paso aplica solo al overlay de desarrollo.

`vendor/` es un **volumen de Docker** (filesystem nativo del contenedor, mucho más rápido que el bind mount de Windows). Siempre ejecutar:

```bash
docker compose run --rm -T app composer install
```

> La carpeta `src/vendor` del host queda "tapada" por el volumen: es solo referencia para el IDE y puede quedar desactualizada. Si el contenedor `app` falla con `Failed opening vendor/autoload.php`, correr el comando de arriba para poblar el volumen.

> **Windows:** si Composer falla con errores tipo `Could not delete ... vendor/composer/...` (problema conocido del bind mount), ejecutar dentro del filesystem del contenedor y copiar el resultado:
>
> ```bash
> docker compose run --rm -T app sh -c "mkdir -p /tmp/proj && cd /var/www/html && tar cf - --exclude=./node_modules . | tar xf - -C /tmp/proj && cd /tmp/proj && composer install --no-interaction && cp -a /tmp/proj/. /var/www/html/"
> ```

### 3. Configurar el entorno

Primero el entorno de Compose (raíz del proyecto; `.env` está en `.gitignore`):

```bash
cp .env.example .env
```

Luego el entorno de Laravel, solo si falta `src/.env` (normalmente no va en el repo):

```bash
cp src/.env.example src/.env
```

Editar `src/.env` y asegurar el bloque de base de datos:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=saas_demo
DB_USERNAME=saas
DB_PASSWORD=secret
```

Generar la key de la aplicación:

```bash
docker compose run --rm -T app php artisan key:generate
```

### 4. Levantar los servicios

```bash
docker compose up -d
```

Esto inicia:

| Servicio | Puerto | Descripción |
|---|---|---|
| `app` | `8000` | `php artisan serve` |
| `vite` | `5173` | Solo con el overlay dev: dev server Vite (HMR) |
| `db` | — (interno) | PostgreSQL (`saas_demo` / `saas`) |
| `redis` | — (interno) | Caché y backend de colas |
| `queue-worker` | — | Worker `php artisan queue:work redis` (procesa jobs en segundo plano) |

### 5. Ejecutar migraciones

```bash
docker compose exec -T app php artisan migrate
```

### 6. Verificar

- App: <http://localhost:8000>
- Registro: <http://localhost:8000/register>
- Dev server Vite: <http://localhost:5173>

## Comandos útiles

```bash
# Estado de los servicios
docker compose ps

# Logs en tiempo real
docker compose logs -f app
docker compose logs -f vite

# Comandos artisan / composer / npm (siempre dentro del contenedor)
docker compose exec -T app php artisan <comando>
docker compose exec -T app composer <comando>
docker compose exec -T app npm <comando>

# Consola de PostgreSQL
docker compose exec -T db psql -U saas -d saas_demo

# Detener todo
docker compose down

# Detener y borrar datos (reset total: BD + node_modules)
docker compose down -v
```

> En Windows/Git Bash usar siempre el flag `-T` con `exec`/`run` para evitar el error `the input device is not a TTY`. Para sesiones interactivas (`tinker`, `bash`), omitir `-T`.

## Caché y colas (Redis)

El listado de pedidos y reservas usa tags de caché, por lo que requiere un store
taggable (`redis`). Las colas también usan `redis`.

En Docker, `docker-compose.yml` ya define `CACHE_STORE=redis` y
`QUEUE_CONNECTION=redis` para `app` y `queue-worker`; no hay que tocar nada.

Si ejecutas fuera de Docker, tu `.env` debe incluir:

```dotenv
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

Si `CACHE_STORE` no es taggable (por ejemplo `database`), `PerformanceCache`
lanza `RuntimeException` al intentar invalidar listados. No uses `database`
para caché en este proyecto.

```bash
# Worker de colas (logs)
docker compose logs -f queue-worker

# Jobs fallidos / reintentar
docker compose exec -T app php artisan queue:failed
docker compose exec -T app php artisan queue:retry all

# Verificar que Redis responde
docker compose exec -T redis redis-cli ping
```

## Aislamiento por tenant

Regla: **toda ruta de datos requiere tenant**. El tenant se resuelve del
subdominio (`{slug}.localhost`).

- El middleware `EnsureTenantContext` protege `/projects`, `/tasks`, `/contacts`,
  `/reservations` y `/orders`.
- Sin tenant resuelto: JSON → `400`; HTML → redirect al subdominio del usuario
  autenticado (o `404` si no tiene organización).
- `BelongsToTenant` aplica el global scope por `tenant_id`. En HTTP sin contexto
  falla cerrado (`where 1 = 0`); en consola/queue se permite la ausencia cuando
  la query filtra `tenant_id` explícito (por ejemplo `GenerateReport`).
- `/dashboard` mantiene su redirect propio; `/` y las rutas de auth siguen en el
  dominio central.

## Estructura

```
unidad3-saas-demo/
├── docker-compose.yml      # servicios app / queue-worker / vite / db / redis
├── docker/app/Dockerfile   # PHP 8.4 + extensiones pgsql + Node
├── src/                    # aplicación Laravel 13
├── requerimientos.md       # checklist de requisitos (fuente de verdad del avance)
├── .windsurfrules          # reglas del proyecto
└── README.md
```

## Troubleshooting

| Problema | Solución |
|---|---|
| Página sin estilos / errores CORS a `localhost:5173` | Verificar `server.origin` y `server.cors` en `src/vite.config.js` (ya configurados); hacer hard refresh (Ctrl+F5) |
| Composer falla sobre el bind mount (Windows) | Usar el workaround de `/tmp` del paso 2 |
| Puerto ocupado | Cambiar el mapeo en `docker-compose.yml` (`"8001:8000"`, etc.) |
| Cambios en archivos no disparan HMR | Ya configurado `watch.usePolling` (interval 1s) en `vite.config.js` (necesario en Windows) |
| App lenta (requests de varios segundos) | Ya mitigado: volumen nativo para `vendor/`, opcache habilitado, `PHP_CLI_SERVER_WORKERS=4`. Si aún es lento, activar **VirtioFS** en Docker Desktop → Settings → General → file sharing |
| `Failed opening vendor/autoload.php` | El volumen `vendor` está vacío → `docker compose run --rm -T app composer install` |
| `Nothing to migrate` | Las migraciones ya corrieron; verificar tablas con `docker compose exec -T db psql -U saas -d saas_demo -c "\dt"` |
| Los jobs no se procesan | Confirmar que `queue-worker` está arriba: `docker compose ps`; si no, `docker compose up -d queue-worker` y revisar `docker compose logs -f queue-worker` |
| `RuntimeException ... does not support tags` | `CACHE_STORE` no es taggable; definir `CACHE_STORE=redis` en el entorno |
| Reset completo | `docker compose down -v && docker compose up -d` y repetir pasos 5-6 |
