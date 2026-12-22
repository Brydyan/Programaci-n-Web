# Rutas HTTP — Contratos y Comportamiento

> Todas las rutas usan sesión web (Laravel Breeze / Blade).
> No hay API REST con tokens; la autenticación es por sesión de browser.
> Las rutas de datos requieren estar **autenticado** y en el **subdominio del tenant**.

## Resumen de rutas por módulo

| Módulo | Método | URL | Auth | Tenant | Descripción |
|---|---|---|---|---|---|
| **Health** | GET | `/up` | No | No | Healthcheck de la app (usado por Docker) |
| **Welcome** | GET | `/` | No | No | Página de bienvenida |
| **Auth** | GET | `/login` | No | No | Formulario de login |
| **Auth** | POST | `/login` | No | No | Procesar login |
| **Auth** | POST | `/logout` | Sí | No | Cerrar sesión |
| **Auth** | GET | `/register` | No | No | Formulario de registro |
| **Auth** | POST | `/register` | No | No | Crear cuenta nueva |
| **Dashboard** | GET | `/dashboard` | Sí | No* | Resumen del tenant |
| **Perfil** | GET | `/profile` | Sí | No | Ver/editar perfil |
| **Perfil** | PATCH | `/profile` | Sí | No | Actualizar nombre/email |
| **Perfil** | DELETE | `/profile` | Sí | No | Eliminar cuenta |
| **Perfil** | POST | `/profile/logout-other-devices` | Sí | No | Cerrar otras sesiones |
| **Proyectos** | GET | `/projects` | Sí | ✅ | Listado con accordion de tareas |
| **Proyectos** | GET | `/projects/export` | Sí | ✅ | Descargar CSV |
| **Proyectos** | POST | `/projects` | Sí | ✅ | Crear proyecto |
| **Proyectos** | PATCH | `/projects/{project}` | Sí | ✅ | Editar proyecto |
| **Proyectos** | DELETE | `/projects/{project}` | Sí | ✅ | Eliminar (soft delete, solo owner) |
| **Tareas** | POST | `/projects/{project}/tasks` | Sí | ✅ | Crear tarea en un proyecto |
| **Tareas** | PATCH | `/tasks/{task}` | Sí | ✅ | Editar tarea |
| **Tareas** | PATCH | `/tasks/{task}/toggle` | Sí | ✅ | Marcar como hecha/pendiente |
| **Tareas** | DELETE | `/tasks/{task}` | Sí | ✅ | Eliminar (soft delete) |
| **Contactos** | GET | `/contacts` | Sí | ✅ | Listado con búsqueda (Livewire) |
| **Contactos** | GET | `/contacts/export` | Sí | ✅ | Descargar CSV |
| **Contactos** | POST | `/contacts` | Sí | ✅ | Crear contacto |
| **Contactos** | PATCH | `/contacts/{contact}` | Sí | ✅ | Editar contacto |
| **Contactos** | DELETE | `/contacts/{contact}` | Sí | ✅ | Eliminar (soft delete, solo owner) |
| **Reservaciones** | GET | `/reservations` | Sí | ✅ | Listado |
| **Reservaciones** | GET | `/reservations/{id}` | Sí | ✅ | Detalle de una reservación |
| **Reservaciones** | POST | `/reservations` | Sí | ✅ | Crear reservación |
| **Reservaciones** | PUT | `/reservations/{id}/status` | Sí | ✅ | Cambiar estado |
| **Reservaciones** | DELETE | `/reservations/{id}` | Sí | ✅ | Eliminar |
| **Órdenes** | GET | `/orders` | Sí | ✅ | Listado con caché |
| **Órdenes** | GET | `/orders/{id}` | Sí | ✅ | Detalle |
| **Órdenes** | POST | `/orders` | Sí | ✅ | Crear orden |
| **Órdenes** | PUT | `/orders/{id}/status` | Sí | ✅ | Avanzar estado (FSM) |
| **Órdenes** | DELETE | `/orders/{id}` | Sí | ✅ | Eliminar (solo draft/confirmed) |

> `*` Dashboard redirige al subdominio del tenant si accede desde el dominio central.

---

## Contratos de las rutas más importantes

### POST `/login`

**Request (form)**:
```
email=ana@acme.test
password=password
```
**Redirect en éxito**: → `/dashboard`
**Redirect en fallo**: → `/login` con errores de validación

---

### POST `/projects`

**Request (form)**:
```
name=string (required, max:255)
description=string (optional, max:1000)
```
**Validación**: `name` required. `tenant_id` lo agrega automáticamente el modelo.
**Redirect en éxito**: → back con flash `status = "Project created."`

---

### PATCH `/projects/{project}`

**Request (form)**:
```
name=string (required)
description=string (optional)
```
**Autorización**: el proyecto debe pertenecer al tenant activo (global scope BelongsToTenant).
**Redirect en éxito**: → back con flash `status = "Project updated."`

---

### DELETE `/projects/{project}`

**Autorización**: solo usuarios con `is_owner = true` pueden eliminar.
**Comportamiento**: soft delete — `deleted_at` se llena, el registro NO se borra de la BD.
**Comportamiento en cascada**: las tareas del proyecto también reciben soft delete.
**HTTP 403**: si el usuario no es owner.

---

### POST `/projects/{project}/tasks`

**Request (form)**:
```
title=string (required, max:255)
assigned_to=int (optional, debe ser un user del mismo tenant)
due_date=date (optional, formato YYYY-MM-DD)
priority=string (optional: low|medium|high, default: medium)
```
**Redirect en éxito**: → back con flash `status = "Task created."`

---

### PATCH `/tasks/{task}/toggle`

**Comportamiento**: alterna `is_done` de `false` a `true` y viceversa.
**Request**: solo necesita CSRF token (no hay campos).
**Redirect**: → back con flash `status = "Task updated."`

---

### GET `/contacts/export` y GET `/projects/export`

**Response**: 
- Content-Type: `text/csv`
- Content-Disposition: `attachment; filename="contacts-2026-12-20.csv"`
- Columnas contacts: `name, email, phone, company, notes, created_at`
- Columnas projects: `name, description, tasks_count, created_at`

**Seguridad CSV injection**: valores que empiezan con `=`, `+`, `-` o `@` se prefinan con `'` (clase `App\Support\Csv::safe()`).

---

### PUT `/reservations/{id}/status`

**Request (form)**:
```
status=string (pending|confirmed|cancelled)
```
**Reglas de transición**:
- `pending` → `confirmed` ✅
- `pending` → `cancelled` ✅
- `confirmed` → `cancelled` ✅
- Cualquier otra combinación → validación falla

---

### PUT `/orders/{id}/status`

**Request (form)**:
```
status=string (confirmed|shipped|delivered)
```
**FSM (máquina de estados)**:
```
draft → confirmed → shipped → delivered
```
Solo transiciones hacia adelante. Retroceder es inválido.
**HTTP 422**: si la transición no es válida.

---

### POST `/profile/logout-other-devices`

**Request (form)**:
```
password=string (required — contraseña actual del usuario)
```
**Comportamiento**: invalida todas las sesiones activas excepto la actual.
**Redirect**: → back con flash `status = "Logged out of other devices."`
**Requerimiento**: middleware `AuthenticateSession` debe estar activo en el grupo web.

---

### GET `/up` (Healthcheck)

**Response**: HTML con texto "Application up" cuando todo está operativo.
**Usado por**: Docker healthcheck del servicio `app`.
**No requiere autenticación**.

---

## Rutas de Autenticación (Laravel Breeze)

Definidas en `routes/auth.php`:

| Ruta | Descripción |
|---|---|
| `GET /forgot-password` | Formulario para solicitar reset |
| `POST /forgot-password` | Enviar email de reset |
| `GET /reset-password/{token}` | Formulario de nueva contraseña |
| `POST /reset-password` | Guardar nueva contraseña |
| `GET /verify-email` | Pantalla de verificación pendiente |
| `GET /verify-email/{id}/{hash}` | Confirmar email |
| `POST /email/verification-notification` | Reenviar email de verificación |
| `GET /confirm-password` | Confirmar contraseña (para acciones sensibles) |
| `POST /confirm-password` | Validar confirmación |
| `PUT /password` | Cambiar contraseña desde el perfil |

---

## Comportamiento ante errores de tenant

| Situación | Respuesta |
|---|---|
| Sin subdominio en ruta protegida + usuario tiene tenant | Redirect al subdominio del usuario |
| Sin subdominio en ruta protegida + usuario sin tenant | HTTP 404 |
| Sin subdominio + request JSON | HTTP 400 `{"message": "Tenant context required."}` |
| Subdominio de otro tenant (usuario de Acme en Globex) | Redirect al subdominio propio del usuario |
| Recurso no encontrado (404 de modelo) | HTTP 404 |
| Acción owner-only sin `is_owner` | HTTP 403 |
