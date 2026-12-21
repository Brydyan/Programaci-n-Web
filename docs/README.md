# Documentación — unidad3-saas-demo

> SaaS académico multi-tenant: Laravel 13 · PostgreSQL 16 · Redis 7 · Docker Compose

## Índice de documentos

| Archivo | Contenido |
|---|---|
| [despliegue.md](despliegue.md) | Cómo clonar, configurar y levantar el proyecto desde cero |
| [arquitectura.md](arquitectura.md) | Servicios Docker, modelo multi-tenant, middleware, BD |
| [rutas.md](rutas.md) | Todas las rutas HTTP con método, URL, auth y comportamiento |
| [datos-prueba.md](datos-prueba.md) | Credenciales, URLs por tenant, datos semilla, escenarios |
| [endurecimiento.md](endurecimiento.md) | Fases F1-F4 de hardening Docker con comandos de verificación |
| [U4T1/TAEOSBLDC.md](U4T1/TAEOSBLDC.md) | Enunciado de la tarea + guía de auditoría U4T1 |
| [diagramas/](diagramas/) | Diagramas interactivos (archify): despliegue, request multitenant, tarea+toast, FSM y ERD |

## Diagramas interactivos

En [diagramas/](diagramas/) están los diagramas HTML interactivos generados con archify (abrir en el navegador):

| Diagrama | Para entender |
|---|---|
| [01-arquitectura-despliegue.html](diagramas/01-arquitectura-despliegue.html) | Servicios Docker, red, puertos y volúmenes |
| [02-request-tenant.html](diagramas/02-request-tenant.html) | Cómo un request resuelve su tenant y consulta aislada |
| [03-tarea-crud-toast.html](diagramas/03-tarea-crud-toast.html) | Flujo Livewire: tarea creada/editada y toast |
| [04-fsm-pedidos-reservas.html](diagramas/04-fsm-pedidos-reservas.html) | Máquinas de estado de pedidos y reservas |
| [05-modelo-datos.html](diagramas/05-modelo-datos.html) | Modelo de datos y relaciones |

## Inicio rápido (3 pasos)

```bash
# 1. Clonar y cambiar de rama
git clone https://github.com/Brydyan/Programaci-n-Web.git
cd Programaci-n-Web/unidad3-saas-demo
git checkout brydyan/u4t1-correciones

# 2. Levantar (dev con hot-reload)
cp .env.example .env && cp src/.env.example src/.env
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force

# 3. Abrir en el navegador
# http://acme.localhost:8000  →  ana@acme.test / password
# http://globex.localhost:8000 →  gil@globex.test / password
```

> **Requisito**: agregar `127.0.0.1 acme.localhost globex.localhost` a `/etc/hosts` (Linux/Mac) o al archivo hosts de Windows.

## Stack resumido

| Componente | Versión |
|---|---|
| Laravel / PHP | 13 / 8.4 |
| PostgreSQL | 16-alpine |
| Redis | 7-alpine |
| Vite / Node | 8 / 22 |
| Docker Compose | v2 |
