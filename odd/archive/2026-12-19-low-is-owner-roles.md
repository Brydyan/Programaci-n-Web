# ODD-018 — Roles mínimos: is_owner en users + UI condicional

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review

## Problema

Todos los usuarios del tenant tienen exactamente los mismos permisos. Un miembro nuevo puede eliminar proyectos completos o borrar el directorio de contactos. Sin ninguna distinción de roles, la app no es apta para equipos reales.

**Scope deliberadamente mínimo**: un booleano `is_owner` en `users`. Sin Policies formales de Laravel, sin tabla de roles — eso sería SDD. Solo: el dueño puede hacer acciones destructivas, los miembros no.

## Scope

**A.** Migration:
- Agregar `is_owner` boolean default `false` a `users`
- Seeder: `ana@acme.test` y `gil@globex.test` → `is_owner = true`

**B.** `RegisteredUserController::store()`:
- Al crear el primer usuario de un tenant, setear `is_owner = true`
- Condición: `User::where('tenant_id', $tenant->id)->doesntExist()`

**C.** Helper en `User` model:
- `isOwner(): bool` → `return (bool) $this->is_owner`

**D.** UI condicional en vistas (solo ocultar botones — no es el guard de seguridad, es UX):
- `projects/index.blade.php`: botones Delete de proyecto solo visibles `@if(auth()->user()->isOwner())`
- `livewire/contact-form.blade.php`: botón Delete de contacto solo visible `@if(auth()->user()->isOwner())`
- **Importante**: el guard real está en los controllers/Livewire — la UI es solo feedback visual

**E.** Guards en controllers/Livewire:
- `ProjectController::destroy()`: `abort_if(!auth()->user()->isOwner(), 403)`
- `ContactForm::deleteContact()`: `throw_if(!auth()->user()->isOwner(), \Illuminate\Auth\Access\AuthorizationException::class)`

## Archivos a tocar

- `src/database/migrations/XXXX_add_is_owner_to_users_table.php` (nuevo)
- `src/database/seeders/DatabaseSeeder.php`
- `src/app/Http/Controllers/Auth/RegisteredUserController.php`
- `src/app/Models/User.php`
- `src/app/Http/Controllers/ProjectController.php`
- `src/app/Livewire/ContactForm.php`
- `src/resources/views/projects/index.blade.php`
- `src/resources/views/livewire/contact-form.blade.php`

## Checklist

- [ ] A: columna `is_owner` existe en `users`
- [ ] B: primer usuario de un tenant nuevo recibe `is_owner = true` al registrarse
- [ ] C: `auth()->user()->isOwner()` retorna bool correcto
- [ ] D: botón Delete de proyecto invisible para miembro no-owner
- [ ] D: botón Delete de contacto invisible para miembro no-owner
- [ ] E: `ProjectController::destroy()` retorna 403 si no es owner (aunque llegue directo por URL)
- [ ] E: `ContactForm::deleteContact()` lanza 403 si no es owner
- [ ] Seeder: ana y gil tienen `is_owner = true`

## Apply-progress

Ver: `2026-12-19-low-is-owner-roles-apply-progress.md` (crear al ejecutar)
