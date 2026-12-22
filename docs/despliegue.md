# Despliegue — Guía Paso a Paso

> Tiempo estimado: ~5-10 min en conexión normal (descarga de imágenes Docker).
> No se necesita PHP, Composer, Node ni PostgreSQL instalados localmente.

## Requisitos previos

- **Docker Desktop** (Mac/Windows) o Docker Engine + plugin `compose` (Linux) — corriendo
- **Git**
- Puertos libres: `8000` (app), `5173` (Vite dev)
- Conexión a internet para descargar imágenes

## 1. Clonar el repositorio

```bash
git clone https://github.com/Brydyan/Programaci-n-Web.git
cd Programaci-n-Web/unidad3-saas-demo
git checkout brydyan/u4t1-correciones
```

## 2. Configurar variables de entorno

```bash
# Raíz del proyecto (junto a docker-compose.yml)
cp .env.example .env

# Laravel — dentro de src/
cp src/.env.example src/.env
```

Verificar que `src/.env` tenga estas variables (ya están en el ejemplo):

```dotenv
APP_URL=http://localhost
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

> `DB_HOST=db` y `REDIS_HOST=redis` son los nombres DNS internos de Docker.
> No usar `localhost` o `127.0.0.1` dentro del contenedor.

## 3. Configurar subdominios en /etc/hosts

El sistema de tenancy usa subdominios. Agregar al archivo hosts:

**Linux / Mac** (`/etc/hosts`):
```
127.0.0.1  acme.localhost
127.0.0.1  globex.localhost
```

```bash
echo "127.0.0.1 acme.localhost globex.localhost" | sudo tee -a /etc/hosts
```

**Windows** (PowerShell como administrador):
```powershell
Add-Content C:\Windows\System32\drivers\etc\hosts "127.0.0.1 acme.localhost globex.localhost"
```

## 4. Construir y levantar los servicios

### Opción A — Desarrollo (con hot-reload y Vite en :5173)

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml build
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d
```

### Opción B — Solo endurecido (sin Vite, verifica hardening F1-F4)

```bash
docker compose build
docker compose up -d
```

## 5. Ejecutar migraciones y datos semilla

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

## 6. Verificar que todo está sano

```bash
docker compose ps
# Esperado: app (healthy), db (healthy), redis (healthy)

curl http://localhost:8000/up
# Esperado: HTML con "Application up"
```

## 7. Acceder a la app

| URL | Descripción |
|---|---|
| `http://acme.localhost:8000` | Tenant Acme Corp |
| `http://acme.localhost:8000/login` | Login de Acme |
| `http://globex.localhost:8000` | Tenant Globex |
| `http://localhost:8000` | Dominio central (welcome) |

Ver [datos-prueba.md](datos-prueba.md) para las credenciales.

---

## Comandos útiles post-despliegue

```bash
# Ver logs en tiempo real
docker compose logs -f app
docker compose logs -f queue-worker

# Artisan dentro del contenedor
docker compose exec app php artisan <comando>
docker compose exec app php artisan migrate:status
docker compose exec app php artisan queue:failed

# Consola de base de datos
docker compose exec db psql -U saas -d saas_demo

# Listar tablas en PostgreSQL
docker compose exec db psql -U saas -d saas_demo -c "\dt"

# Detener sin borrar datos
docker compose down

# Reset total (borra BD, volumes)
docker compose down -v
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

---

## Troubleshooting

| Problema | Causa probable | Solución |
|---|---|---|
| `Connection refused` a 8000 | Contenedor no levantó | `docker compose ps` → `docker compose logs app` |
| `Failed opening vendor/autoload.php` | Volumen `vendor` vacío | `docker compose run --rm app composer install` |
| Página sin estilos (en modo dev) | Vite no levantó | `docker compose logs vite` |
| `RuntimeException ... does not support tags` | `CACHE_STORE` incorrecto | Poner `CACHE_STORE=redis` en `src/.env` |
| `Nothing to migrate` | Ya corrieron | Normal; verificar con `migrate:status` |
| Subdominio no resuelve | Falta entrada en `/etc/hosts` | Paso 3 de esta guía |
| `419 Page Expired` | CSRF — solo en tests via HTTP | No aplica al uso normal en navegador |
