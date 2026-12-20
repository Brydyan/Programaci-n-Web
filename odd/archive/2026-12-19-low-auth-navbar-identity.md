# ODD-012 — Auth & navbar: identidad multitenant + polish de login

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review + ux-designer

## Problema

Tres deficiencias de orientación e identidad:

1. **Navbar sin indicador de tenant**: el usuario no sabe visualmente en qué organización está trabajando. En una app multi-subdominio es desorientador.
2. **Login genérico**: el formulario de login no muestra en qué organización se está autenticando. En `acme.localhost` debería decir "Inicia sesión en Acme Corp".
3. **Sin show/hide password**: el campo de contraseña no tiene toggle de visibilidad, estándar en 2025.

## Scope

**A.** Tenant badge en `layouts/navigation.blade.php`:
- Junto al logo, agregar un pill/badge con las 2 iniciales del tenant en `bg-indigo-600 text-white` y el nombre completo visible en desktop
- Leer desde `auth()->user()->tenant->name` (ya disponible en sesión autenticada)
- Solo visible cuando hay tenant resuelto

**B.** Login con nombre del tenant en `Auth/AuthenticatedSessionController::create()`:
- Pasar `tenant: app(TenantManager::class)->tenant()` a `view('auth.login')`
- En `resources/views/auth/login.blade.php`: mostrar `"Inicia sesión en {{ $tenant->name }}"` como subtítulo si `$tenant` existe

**C.** Show/hide password en `resources/views/auth/login.blade.php`:
- `x-data="{ show: false }"` en el wrapper del campo
- Toggle `:type="show ? 'text' : 'password'"` en el input
- Botón icono (ojo) que cambia según estado

## Archivos a tocar

- `src/resources/views/layouts/navigation.blade.php`
- `src/app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `src/resources/views/auth/login.blade.php`

## Checklist

- [ ] A: badge con iniciales visible en navbar para usuario autenticado con tenant
- [ ] A: nombre del tenant visible en desktop, iniciales en mobile
- [ ] B: login en subdominio muestra nombre del tenant como subtítulo
- [ ] B: login en dominio central (`localhost`) no muestra subtítulo de tenant
- [ ] C: botón toggle cambia tipo del input entre `text` y `password`
- [ ] No hay regresión en `AuthenticationTest`

## Apply-progress

Ver: `2026-12-19-low-auth-navbar-identity-apply-progress.md` (crear al ejecutar)
