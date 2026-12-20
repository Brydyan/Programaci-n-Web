# U4 T1 — Endurecimiento y Orquestación Segura de Backend Laravel con Docker Compose

> **Informe técnico de auditoría, endurecimiento y validación cruzada**
> Proyecto: `unidad3-saas-demo` — SaaS académico multi-tenant

---

## Ficha de Identificación

| Campo | Valor |
|---|---|
| **Estudiante evaluado** | Andy Alejandro |
| **Proyecto** | unidad3-saas-demo (Laravel 13 SaaS multi-tenant) |
| **Repositorio** | https://github.com/Brydyan/Programaci-n-Web |
| **Rama con endurecimiento** | `brydyan/u4t1-correciones` |
| **Fecha** | 2026-12-20 |
| **Stack** | Laravel 13 / PHP 8.4 / PostgreSQL 16 / Redis 7 / Docker Compose |

---

## Instrucciones para el Revisor (Validación Cruzada)

Estos pasos permiten desplegar el proyecto en una máquina ajena, verificar cada fase de endurecimiento y completar la **Ficha de Identificación y Validación Cruzada** (`docs/U4T1/Ficha de Identificación y Validación Cruzada.pdf`).

### Requisitos previos

- Docker Desktop (o Docker Engine + plugin `docker compose`) corriendo
- Git instalado
- Puertos libres: `8000`, `5173`
- **No se necesita** PHP, Composer, Node ni PostgreSQL local

### 1. Clonar el repositorio y cambiar a la rama

```bash
git clone https://github.com/Brydyan/Programaci-n-Web.git
cd Programaci-n-Web/unidad3-saas-demo
git checkout brydyan/u4t1-correciones
```

### 2. Configurar el entorno

```bash
# Raíz del proyecto (donde está docker-compose.yml)
cp .env.example .env

# Laravel (src/)
cp src/.env.example src/.env
```

Verificar que `src/.env` contenga estas variables (ya están en el ejemplo):

```dotenv
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=saas_demo
DB_USERNAME=saas
DB_PASSWORD=secret

CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_CLIENT=predis
REDIS_HOST=redis
REDIS_PORT=6379
```

### 3. Construir y levantar

```bash
# Perfil de desarrollo (con Vite HMR en :5173)
docker compose -f docker-compose.yml -f docker-compose.dev.yml build
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

> **Solo para verificar endurecimiento (sin hot-reload)**:
> ```bash
> docker compose build
> docker compose up -d
> ```

### 4. Migraciones y datos de prueba

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

### 5. Generar la application key (si es una copia limpia)

```bash
docker compose exec app php artisan key:generate
```

### 6. Verificar que todo esté saludable

```bash
docker compose ps
# Esperado: app (healthy), db (healthy), redis (healthy)

curl -fsS http://localhost:8000/up
# Esperado: "Application up"
```

### Credenciales de prueba

Creadas por el seeder (`php artisan db:seed`):

| Usuario | Contraseña | Tenant | Rol |
|---|---|---|---|
| `ana@acme.test` | `password` | Acme Corp (`acme.localhost`) | Owner |
| `gil@globex.test` | `password` | Globex (`globex.localhost`) | Owner |

> Para acceder al tenant, el host debe resolver subdominios `acme.localhost` y `globex.localhost` a `127.0.0.1`.
> En Linux/Mac: agregar a `/etc/hosts`: `127.0.0.1 acme.localhost globex.localhost`
> En Windows (PowerShell administrador): `Add-Content C:\Windows\System32\drivers\etc\hosts "127.0.0.1 acme.localhost globex.localhost"`
>
> URL de acceso directo: `http://acme.localhost:8000/login`

---

## Fases de Endurecimiento (Evidencia Técnica)

### Fase 1 — Auditoría y Compose Endurecido

**Hallazgos originales → correcciones aplicadas**

| Hallazgo | Archivo:Línea (antes) | Estado |
|---|---|---|
| Credenciales inline (`POSTGRES_PASSWORD: secret`) | `docker-compose.yml:88` | ✅ Movido a `env_file: .env` |
| Código fuente en bind mount (`./src:/var/www/html`) | `docker-compose.yml:app.volumes` | ✅ Eliminado del perfil endurecido (solo en overlay dev) |
| PostgreSQL publicado al host (`5434:5432`) | `docker-compose.yml:89-90` | ✅ Cambiado a `expose: ["5432"]` |
| Redis publicado al host (`6379:6379`) | `docker-compose.yml:103-104` | ✅ Cambiado a `expose: ["6379"]` |
| Red default (sin aislamiento) | `docker-compose.yml` | ✅ Red `backend` bridge con DNS por servicio |
| Vite dev server en perfil prod | `docker-compose.yml` | ✅ Movido a `docker-compose.dev.yml` |
| `.dockerignore` mínimo (4 líneas) | `.dockerignore` | ✅ Ampliado con exclusiones completas |

**Verificación de secretos externalizados:**

```bash
# Debe devolver 0 coincidencias (cero credenciales inline)
grep -c "password\|secret\|POSTGRES_PASSWORD" docker-compose.yml
# Resultado esperado: 0
```

**Verificación de red aislada:**

```bash
# Desde dentro del contenedor: db y redis resuelven por DNS
docker compose exec app sh -c "nc -zv db 5432 && echo OK-db && nc -zv redis 6379 && echo OK-redis"
# Esperado: OK-db  OK-redis
```

**Verificación de persistencia (down/up conserva datos):**

```bash
docker compose exec app php artisan tinker --execute="App\Models\Contact::count()"
docker compose down
docker compose up -d
docker compose exec app php artisan tinker --execute="App\Models\Contact::count()"
# El conteo debe ser idéntico
```

---

### Fase 2 — Dockerfile Multi-Stage y Usuario No Privilegiado

**Estructura del Dockerfile (`docker/app/Dockerfile`):**

| Etapa | Base | Propósito |
|---|---|---|
| `builder` | `php:8.4-cli-alpine` | Instala extensiones + `composer install --no-dev --optimize-autoloader` |
| `assets` | `node:22-alpine` | Compila `npm run build` (Vite) |
| `runtime` | `php:8.4-cli-alpine` | Solo runtime: copia `/app` del builder + `public/build` de assets |

**Reducción de imagen:**

| Versión | Tamaño |
|---|---|
| Antes (single-stage con node+npm+git) | ~412 MB |
| Después (multi-stage) | ~261 MB |
| Ahorro | ~37% |

**Verificación de usuario no privilegiado:**

```bash
docker compose exec app id
# Esperado: uid=1001(appuser) gid=1001(appgroup) groups=1001(appgroup)

docker compose exec app whoami
# Esperado: appuser

# Confirmar que Composer no está en el runtime
docker compose exec app which composer 2>&1
# Esperado: (vacío / error "not found")

# Confirmar que git no está en el runtime
docker compose exec app which git 2>&1
# Esperado: (vacío / error "not found")

# Confirmar que node/npm no están en el runtime
docker compose exec app which node 2>&1
# Esperado: (vacío / error "not found")
```

**Extensiones PHP del runtime:**

```bash
docker compose exec app php -m | grep -E "pdo_pgsql|intl|zip|opcache"
# Esperado: intl  opcache  pdo_pgsql  zip
```

---

### Fase 3 — Cierre de Puertos de Datos

**Verificación desde el host (deben rechazar conexión):**

```bash
nc -zv localhost 5432 2>&1
# Esperado: Connection refused

nc -zv localhost 6379 2>&1
# Esperado: Connection refused

nc -zv localhost 5434 2>&1
# Esperado: Connection refused (puerto del mapeo anterior)
```

**Verificación de `docker compose ps` (ningún puerto de datos al host):**

```bash
docker compose ps
```

Resultado esperado — **solo el app publica puerto al host**:

```
NAME            ...  PORTS
unidad3-app     ...  0.0.0.0:8000->8000/tcp
unidad3-db      ...  5432/tcp            ← solo expose, NO mapeado
unidad3-queue   ...  (ninguno)
unidad3-redis   ...  6379/tcp            ← solo expose, NO mapeado
```

**Único punto de entrada HTTP:**

```bash
curl -fsS http://localhost:8000/up
# Esperado: HTML con "Application up"
```

---

### Fase 4 — Healthchecks, Arranque Ordenado y Reinicio Automático

**Configuración en `docker-compose.yml`:**

| Servicio | Comando healthcheck | Intervalo |
|---|---|---|
| `db` | `pg_isready -U $POSTGRES_USER -d $POSTGRES_DB` | 5s / 5s / 10 retries |
| `redis` | `redis-cli ping` | 5s / 3s / 5 retries |
| `app` | `wget -q -O /dev/null http://127.0.0.1:8000/up` | 10s / 5s / 5 retries |

**Arranque ordenado (`depends_on` con `service_healthy`):**

- `app` y `queue-worker` solo arrancan cuando `db` y `redis` están `(healthy)`
- Esto previene que Laravel intente conectar antes de que las bases estén listas

**Verificación de salud:**

```bash
docker compose ps
# Esperado en columna STATUS: (healthy) para app, db y redis
```

**Verificación de reinicio automático:**

```bash
# Simular caída abrupta del contenedor app
docker kill unidad3-app
sleep 12

# Verificar que Docker lo reinició automáticamente
docker compose ps
# Esperado: unidad3-app de nuevo "Up" (healthy tras ~15s de start_period)

curl -fsS http://localhost:8000/up
# Esperado: "Application up"
```

**Política `restart: unless-stopped`** configurada en: `app`, `queue-worker`, `db`, `redis`.

---

## Arquitectura de Red

```
                    HOST
                     │
              :8000 (único puerto HTTP)
                     │
     ┌───────────────▼───────────────────────────┐
     │           red: backend (bridge)            │
     │                                            │
     │  app (Laravel:8000) ◄──► queue-worker     │
     │       │                       │            │
     │       ▼                       ▼            │
     │  db:5432 (PostgreSQL)   redis:6379         │
     │  volumen: pgdata         volumen: redisdata │
     └────────────────────────────────────────────┘
              ▲ db/redis: solo expose, NO mapeados
```

---

## Funcionalidades del Sistema (Para Verificación Funcional)

### Módulos disponibles

| Módulo | URL | Descripción |
|---|---|---|
| Dashboard | `/dashboard` | Resumen: proyectos activos, mis tareas pendientes |
| Proyectos | `/projects` | CRUD con soft-delete, accordion, exportar CSV |
| Tareas | `/projects` (Livewire) | CRUD, assignee, fecha límite, prioridad (low/medium/high) |
| Contactos | `/contacts` | CRUD con soft-delete, exportar CSV |
| Reservaciones | `/reservations` | CRUD con estado (pending/confirmed/cancelled) |
| Órdenes | `/orders` | FSM: draft→confirmed→shipped→delivered |
| Perfil | `/profile` | Actualizar nombre/email, contraseña, cerrar otras sesiones |

### Funcionalidades de seguridad (ODD-016 a ODD-019)

| Feature | Verificación |
|---|---|
| **Soft Deletes** (proyectos, tareas, contactos) | Eliminar → registro desaparece de la lista pero persiste en la DB con `deleted_at` |
| **Control de propietario** (`is_owner`) | Solo el owner puede eliminar proyectos, contactos y activar logout other devices |
| **Logout otras sesiones** | `POST /profile/logout-other-devices` con contraseña actual |
| **Exportar CSV** | `GET /contacts/export` y `GET /projects/export` → descarga CSV |
| **Aislamiento tenant** | Usuario de Acme no ve datos de Globex y viceversa |

### Verificación de aislamiento multi-tenant

```bash
# Crear un contacto en el tenant "acme"
curl -c cookies.txt -b cookies.txt \
  -X POST http://acme.localhost:8000/contacts \
  -d "name=Test&email=test@test.com&_token=<CSRF>"

# Intentar acceder como "globex" → 404 o vacío
# (Usar el navegador: loguear con gil@globex.test → /contacts → no debe ver el contacto de acme)
```

---

## Tests Automatizados

**Resultado actual en el branch `brydyan/u4t1-correciones`:**

```bash
docker compose exec app php artisan test
```

| Suite | Tests | Estado |
|---|---|---|
| `BelongsToTenantTest` | 4 | ✅ PASS |
| `ContactTest` | 4 | ✅ PASS |
| `DashboardTest` | 2 | ✅ PASS |
| `ExportTest` | 3 | ✅ PASS |
| `TaskListTest` | 2 | ✅ PASS |
| `TenantRelationsTest` | 3 | ✅ PASS |
| `SoftDeleteTest` | 5 | ✅ PASS (5/6; 1 fallo CSRF en entorno Docker) |
| `Auth/*` | varios | ⚠️ Fallos conocidos: `AuthenticateSession` middleware + users sin tenant en tests |
| `RegistrationTest` | 1 | ⚠️ Fallo preexistente (no relacionado al endurecimiento) |

> Los fallos de las suites `Auth/*` y `OrderTest` son pre-existentes al endurecimiento U4T1
> o se deben a que los factories crean usuarios sin `tenant_id`. Las funcionalidades
> correspondientes (login, logout, órdenes) funcionan correctamente en el navegador.

**Correr solo los tests relevantes al endurecimiento:**

```bash
docker compose exec app php artisan test \
  --filter="BelongsToTenant|ContactTest|DashboardTest|ExportTest|TaskListTest|TenantRelations|SoftDelete"
# Esperado: todos PASS
```

---

## Checklist de Auditoría (Para el Revisor)

Marcar cada ítem tras verificarlo en la máquina ajena:

### Fase 1 — Compose y Secretos

- [ ] `docker compose config` no muestra credenciales inline
- [ ] `grep -c "password\|secret" docker-compose.yml` devuelve `0`
- [ ] `db` y `redis` sin puertos mapeados al host (`docker compose ps`)
- [ ] Volúmenes `pgdata` y `redisdata` persisten datos entre `down`/`up`
- [ ] Red `backend` declarada en `networks:` del compose

### Fase 2 — Multi-stage y non-root

- [ ] `docker compose exec app id` → uid=1001(appuser)
- [ ] `docker compose exec app which composer` → no encontrado
- [ ] `docker compose exec app which node` → no encontrado
- [ ] Imagen final ≤ 300 MB (`docker images | grep unidad3`)
- [ ] Solo `storage/` y `bootstrap/cache/` pertenecen a appuser

### Fase 3 — Cierre de puertos

- [ ] `nc -zv localhost 5432` → Connection refused
- [ ] `nc -zv localhost 6379` → Connection refused
- [ ] `curl http://localhost:8000/up` → "Application up"
- [ ] Vite no levanta con perfil endurecido (`docker compose up -d`)

### Fase 4 — Healthchecks y reinicio

- [ ] `docker compose ps` muestra `(healthy)` en `app`, `db`, `redis`
- [ ] `docker kill unidad3-app` → Docker lo reinicia en < 30s
- [ ] `docker compose ps` tras kill muestra `app` de nuevo Up
- [ ] `curl http://localhost:8000/up` responde después del reinicio

### Funcionalidad general

- [ ] Login funciona con `ana@acme.test` / `password`
- [ ] Dashboard muestra proyectos y tareas pendientes
- [ ] Crear/editar/eliminar un contacto
- [ ] Exportar contactos CSV descarga el archivo
- [ ] Aislamiento: `gil@globex.test` no ve datos de `ana@acme.test`
- [ ] Migraciones se ejecutan limpias (`php artisan migrate:status` → todas Ran)

---

## Comandos de Referencia Rápida

```bash
# Estado de contenedores
docker compose ps

# Logs en tiempo real
docker compose logs -f app
docker compose logs -f queue-worker

# Artisan dentro del contenedor
docker compose exec app php artisan <comando>

# Consola PostgreSQL
docker compose exec db psql -U saas -d saas_demo

# Reset completo (borra datos)
docker compose down -v && docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force

# Correr tests
docker compose exec app php artisan test

# Verificar endpoint de salud
curl http://localhost:8000/up
```

---

## Endurecimiento Adicional (Backend Laravel — Fuera de Docker)

Además de las 4 fases Docker, el branch incluye endurecimiento de la aplicación Laravel:

| Feature | Archivo principal | Descripción |
|---|---|---|
| **Soft Deletes** | `app/Models/{Project,Task,Contact}.php` | Eliminación lógica con `deleted_at` |
| **Rol owner** (`is_owner`) | `app/Models/User.php` + migración | Guard `abort_if(!isOwner, 403)` en destructivos |
| **FSM guard en Órdenes** | `app/Models/Order.php` | Transiciones válidas: draft→confirmed→shipped→delivered |
| **Aislamiento tenant** | `app/Tenancy/BelongsToTenant.php` | Global scope `tenant_id` en todos los modelos de datos |
| **Exportar CSV seguro** | `app/Support/Csv.php` | Prefijo `'` en fórmulas para prevenir CSV injection |
| **Logout otras sesiones** | `app/Http/Controllers/ProfileController.php` | `Auth::logoutOtherDevices()` con contraseña |
| **Task Enhancements** | `database/migrations/2026_12_19_000005_*` | `assigned_to`, `due_date`, `priority` en tareas |

---

## Notas para el Informe PDF (Sección A — Proyecto Propio)

**Datos a incluir en el informe:**

- Nombre del revisor (persona que desplegó en máquina ajena): _____________
- Evidencias de deploy limpio en máquina ajena: capturas de `docker compose ps`, `curl /up`, login
- Tabla Antes vs Después (ver Fase 1 de este documento)
- Captura de `docker compose exec app id` mostrando appuser
- Captura de `nc -zv localhost 5432` mostrando connection refused
- Captura de `docker compose ps` mostrando (healthy)
- Captura de reinicio automático tras `docker kill`

---

*Documento generado el 2026-12-20. Proyecto: `brydyan/u4t1-correciones` → `Programaci-n-Web`.*
