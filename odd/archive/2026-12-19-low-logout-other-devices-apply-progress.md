# Apply Progress — ODD-019 Cerrar sesión en otros dispositivos

**ODD**: `odd/tasks/2026-12-19-low-logout-other-devices.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit)
**Runner**: `php artisan test` sobre Postgres
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. `AuthenticateSession` | hecho | Añadido al grupo `web` en `bootstrap/app.php` (requisito de `logoutOtherDevices`). |
| B. Acción en controller | hecho | `ProfileController::logoutOtherDevices` valida `current_password` (bag `logoutOtherDevices`) y llama `Auth::logoutOtherDevices($password)`. |
| B. Flash | hecho | Redirige a `profile.edit` con `status = other-devices-logged-out`. |
| C. Ruta | hecho | `POST /profile/logout-other-devices` (`profile.logout-other-devices`). |
| D. UI | hecho | Nueva sección "Sesiones activas" en `/profile/edit` con campo de contraseña, botón "Cerrar otras sesiones" y mensaje de confirmación. |

## RED observado

`ProfileTest` (4 tests nuevos): 4 fallaban antes, 9/9 verdes después (incluye los 5 existentes).

## Evidencia

- Sesión actual se mantiene autenticada tras la operación (`assertAuthenticatedAs`).
- Contraseña incorrecta devuelve error de validación en el bag correcto.
- Middleware presente en el grupo `web` (test dedicado).

## Cambios

- `bootstrap/app.php`, `ProfileController`, `routes/web.php`, `profile/edit.blade.php` y el partial nuevo `profile/partials/logout-other-devices-form.blade.php`.
- `tests/Feature/ProfileTest.php` (+4 tests).

## Decisiones

- No existe `<x-action-section>` en esta instalación de Breeze (usa partials), así que la sección se implementó como partial siguiendo el patrón de `update-password-form`.
- `AuthenticateSession` se agrega al final del grupo `web` (después de `StartSession`), consistente con `ResolveTenant`.

## Blockers / notas

- Subagentes no disponibles en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
