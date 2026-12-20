# ODD-019 — Cerrar sesión en otros dispositivos

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review

## Problema

No hay forma de cerrar sesiones activas en otros dispositivos desde `/profile/edit`. Si un usuario pierde su laptop o sospecha que alguien accedió a su cuenta, no puede revocar esas sesiones. `Auth::logoutOtherDevices()` es nativo de Laravel/Breeze.

## Scope

**A.** Habilitar `AuthenticateSession` middleware en la aplicación:
- Verificar que `Illuminate\Session\Middleware\AuthenticateSession` esté en el grupo `web` de `bootstrap/app.php` (Laravel 11 lo tiene comentado por defecto)
- Sin esto, `Auth::logoutOtherDevices()` no funciona correctamente

**B.** Nueva sección en `ProfileController`:
- Acción `logoutOtherDevices(Request $request): RedirectResponse`
- Valida `password` con `current_password`
- Llama `Auth::logoutOtherDevices($request->password)`
- Redirige con flash `'status' => 'other-devices-logged-out'`

**C.** Ruta:
- `POST /profile/logout-other-devices` → `ProfileController::logoutOtherDevices`

**D.** UI en `profile/edit.blade.php`:
- Nueva sección tipo `<x-action-section>` (patrón Breeze) con:
  - Título: "Sesiones activas"
  - Descripción: "Cierra sesión en todos los otros dispositivos donde hayas iniciado sesión."
  - Formulario con campo de contraseña + botón "Cerrar otras sesiones"

## Archivos a tocar

- `src/bootstrap/app.php` (habilitar middleware AuthenticateSession)
- `src/app/Http/Controllers/ProfileController.php`
- `src/routes/web.php`
- `src/resources/views/profile/edit.blade.php`

## Checklist

- [ ] A: `AuthenticateSession` middleware activo en grupo `web`
- [ ] B: acción `logoutOtherDevices` valida contraseña actual
- [ ] B: llama `Auth::logoutOtherDevices()` correctamente
- [ ] C: ruta `POST /profile/logout-other-devices` registrada
- [ ] D: sección visible en `/profile/edit` con campo de contraseña
- [ ] D: mensaje de confirmación tras ejecutar la acción
- [ ] Sesión actual se mantiene activa después de la operación

## Apply-progress

Ver: `2026-12-19-low-logout-other-devices-apply-progress.md` (crear al ejecutar)
