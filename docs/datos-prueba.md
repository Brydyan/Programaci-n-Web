# Datos de Prueba — Credenciales, Seed y Escenarios

## URLs por tenant

| Tenant | URL base | Slug |
|---|---|---|
| Acme Corp | `http://acme.localhost:8000` | `acme` |
| Globex | `http://globex.localhost:8000` | `globex` |
| Dominio central | `http://localhost:8000` | — |

> **Requisito previos**: tener en `/etc/hosts` (o equivalent Windows):
> ```
> 127.0.0.1  acme.localhost
> 127.0.0.1  globex.localhost
> ```

---

## Credenciales de acceso

Creadas por el seeder (`php artisan db:seed --force`):

| Email | Contraseña | Tenant | Rol | URL de login |
|---|---|---|---|---|
| `ana@acme.test` | `password` | Acme Corp | **Owner** | http://acme.localhost:8000/login |
| `gil@globex.test` | `password` | Globex | **Owner** | http://globex.localhost:8000/login |

> Ambos son owners (`is_owner = true`), por lo que pueden eliminar recursos.

---

## Datos creados por el Seeder

### Tenant: Acme Corp (`acme`)

**Proyectos:**
- `Rediseño sitio web` — Migración del sitio corporativo a Laravel.
  - Tarea: `Definir paleta de colores` — asignada a Ana, prioridad **high**, fecha límite: hoy + 3 días
  - Tarea: `Maquetar landing` — completada (`is_done: true`), prioridad **low**, fecha límite: ayer

**Contactos:**
- Carlos Mendoza (`carlos@cliente-acme.com`) — Inversiones Norte, +51 987 654 321
- Lucía Torres (`lucia@proveedores.pe`) — Cloud Hosting SAC, +51 912 345 678

---

### Tenant: Globex (`globex`)

**Proyectos:**
- `Módulo inventario ERP` — Nuevo módulo de stock para el ERP interno.
  - Tarea: `Modelo de datos de stock` — asignada a Gil, prioridad **medium**, fecha límite: hoy + 7 días
  - Tarea: `Endpoint de movimientos` — prioridad **high**, fecha límite: mañana

**Contactos:**
- Roberto Paredes (`roberto@logistica-sur.com`) — Logística Sur, +51 955 111 222

---

## Escenarios de Prueba

### 1. Login y navegación básica

```
1. Ir a http://acme.localhost:8000/login
2. Ingresar: ana@acme.test / password
3. Redirige a /dashboard → ver proyectos activos y mis tareas pendientes
4. Click en "Proyectos" → ver acordeón con Rediseño sitio web + tareas
5. Click en "Contactos" → ver listado de Carlos Mendoza y Lucía Torres
```

---

### 2. Aislamiento de tenant (crítico)

```
1. Login como ana@acme.test en http://acme.localhost:8000
2. Intentar ir a http://globex.localhost:8000/contacts
   → Debe redirigir de vuelta a http://acme.localhost:8000/contacts
   (Ana pertenece a Acme, no puede ver datos de Globex)

3. Login como gil@globex.test en http://globex.localhost:8000
4. Ir a /contacts → solo ve a Roberto Paredes, NO a Carlos ni Lucía
```

---

### 3. Soft Deletes (proyectos y contactos)

```
1. Login como ana@acme.test (owner)
2. Ir a /contacts → eliminar a Lucía Torres
3. El registro desaparece de la lista de la app
4. Verificar en la BD que el registro sigue con deleted_at:
   docker compose exec db psql -U saas -d saas_demo \
     -c "SELECT id, name, deleted_at FROM contacts WHERE name='Lucía Torres';"
   → debe mostrar una fila con deleted_at != NULL
```

---

### 4. Control de propietario (`is_owner`)

```
# Crear usuario sin is_owner para probar:
docker compose exec app php artisan tinker
>>> App\Models\User::create([
...   'name' => 'Bob Test',
...   'email' => 'bob@acme.test',
...   'password' => bcrypt('password'),
...   'tenant_id' => App\Models\Tenant::where('slug','acme')->first()->id,
...   'is_owner' => false
... ]);

# Ahora login con bob@acme.test / password en acme.localhost:8000
# Intentar eliminar un contacto → debe recibir HTTP 403 Forbidden
```

---

### 5. Tareas con asignación, fecha y prioridad

```
1. Login como ana@acme.test
2. Ir a /projects → expandir "Rediseño sitio web"
3. Crear tarea nueva:
   - Título: "Revisar copy de landing"
   - Asignada a: Ana (Acme)
   - Fecha límite: 2026-12-25
   - Prioridad: high
4. Verificar que aparece en el dashboard en "Mis tareas pendientes"
5. Hacer click en el checkbox → tarea se marca como completada
6. Verificar que desaparece del dashboard (solo muestra pendientes)
```

---

### 6. Exportar CSV

```
1. Login como ana@acme.test
2. Ir a /contacts → click "Exportar CSV"
   → Descarga contacts-2026-12-20.csv
   → Verificar que contiene: name,email,phone,company,notes,created_at
   → Verificar que NO hay fórmulas de Excel (=, +, -, @) sin el prefijo '

3. Ir a /projects → click "Exportar CSV"
   → Descarga projects-2026-12-20.csv
```

---

### 7. Órdenes — FSM de estados

```
1. Login como ana@acme.test
2. Ir a /orders → crear una orden:
   - Item: "Servidor VPS"
   - Cantidad: 1
   - Total: 299.00

3. Ver la orden creada en estado "draft"
4. Cambiar estado a "confirmed" → funciona
5. Cambiar estado a "shipped" → funciona
6. Intentar cambiar de "shipped" a "confirmed" → debe fallar (transición inválida)
7. Cambiar a "delivered" → funciona
8. Intentar eliminar una orden en "shipped" o "delivered" → debe rechazar (403)
```

---

### 8. Logout otras sesiones

```
1. Abrir dos browsers (Chrome + Firefox) y login con ana@acme.test en ambos
2. En browser 1: ir a /profile → "Cerrar otras sesiones"
   → Ingresar contraseña: password → submit
3. Browser 2: intentar cualquier ruta → redirige a /login
   (la sesión fue invalidada)
```

---

### 9. Reinicio automático del contenedor (Fase 4 Docker)

```bash
docker kill unidad3-app
sleep 12
docker compose ps
# app debe estar de nuevo "Up" con estado (healthy)
curl http://localhost:8000/up
# Respuesta: "Application up"
```

---

## Crear datos manualmente con Tinker

```bash
docker compose exec app php artisan tinker
```

```php
// Crear un tenant nuevo
$t = App\Models\Tenant::create(['name' => 'Mi Empresa', 'slug' => 'mi-empresa']);

// Crear un usuario owner para ese tenant
App\Models\User::create([
    'name'      => 'Admin Test',
    'email'     => 'admin@mi-empresa.test',
    'password'  => bcrypt('password'),
    'tenant_id' => $t->id,
    'is_owner'  => true,
]);

// Ver todos los tenants
App\Models\Tenant::all(['id', 'name', 'slug']);

// Contar contactos por tenant
App\Models\Contact::withoutGlobalScopes()->selectRaw('tenant_id, count(*) as total')->groupBy('tenant_id')->get();
```

---

## Reset de datos

```bash
# Reset total (borra toda la BD y recrea)
docker compose exec app php artisan migrate:fresh --seed --force
# o
docker compose down -v
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```
