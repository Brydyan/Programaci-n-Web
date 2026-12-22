# Apply Progress — ODD-012 Auth & navbar identity

**ODD**: `odd/tasks/2026-12-19-low-auth-navbar-identity.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit; cambios en el worktree)
**Runner**: `php artisan test` (Laravel/PHPUnit) sobre Postgres + verificación en navegador con Playwright
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `ux-designer`, `modern-web-guidance`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Tenant badge en navbar | hecho | Pill con iniciales (`bg-indigo-600 text-white`, `aria-hidden`) junto al logo; nombre completo en desktop y `sr-only` en mobile. Lee del `TenantManager` resuelto o del tenant del usuario; se omite si no hay tenant. |
| B. Login con nombre del tenant | hecho | `AuthenticatedSessionController::create(TenantManager)` pasa `tenant` a la vista; subtítulo "Inicia sesión en {nombre}" solo si existe (en el dominio central no aparece). |
| C. Show/hide password | hecho | `x-data="{ show: false }"`, `x-bind:type`, botón con icono ojo/ojo-tachado, `aria-label` y `aria-pressed` dinámicos. |
| Sin regresión en `AuthenticationTest` | hecho | Tests originales verdes; se agregaron 3 nuevos. |

## RED observado

- `test_login_page_on_tenant_subdomain_shows_tenant_name`: fallaba (sin subtítulo).
- `test_login_page_has_password_visibility_toggle`: fallaba (sin toggle).
- `test_navigation_shows_tenant_badge`: fallaba (sin badge).
- `test_login_page_on_central_domain_has_no_tenant_subtitle`: pasa y queda como regresión.

Foco: 13 tests, 10 passed antes; 13/13 después.

## Evidencia

- PHPUnit (AuthenticationTest + DashboardTest): 13 tests, 13 passed, 35 assertions.
- Suite completa: 106 tests, 105 passed, 1 failed (`RegistrationTest`, preexistente).
- Playwright (navegador real, stack endurecido):
  - Login en subdominio: subtítulo "Inicia sesión en" + "Acme".
  - Toggle: `type` password → text → password con `Show/Hide password`.
  - Navbar desktop: nombre "Acme" visible junto al badge "A".
  - Navbar mobile (320px): iniciales "A" visibles y nombre completo oculto.

## Cambios

- `resources/views/layouts/navigation.blade.php`: badge de tenant.
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`: pasa `tenant` a la vista.
- `resources/views/auth/login.blade.php`: subtítulo de tenant + toggle de contraseña.
- Tests: `AuthenticationTest` (3 nuevos), `DashboardTest` (badge).

## Decisiones

- El subtítulo usa el texto literal del ODD ("Inicia sesión en ..."), aunque el resto de la UI está en inglés vía `__()`; si se prefiere consistencia de idioma, basta cambiarlo por una cadena traducida.
- El nombre del tenant en mobile se expone con `sr-only` (no solo iniciales) para lectores de pantalla; en desktop se evita la doble lectura con `sm:hidden` en el sr-only.
- El badge lee del `TenantManager` resuelto y cae al tenant del usuario autenticado, igual que el patrón usado en el dashboard.

## Blockers / notas

- Delegación a subagentes no disponible en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
- Para verificar en navegador fue necesario recompilar assets (Tailwind no generaba `sm:inline` con el CSS previo).
