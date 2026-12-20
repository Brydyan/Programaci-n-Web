# Apply Progress — ODD-018 Roles is_owner

**ODD**: `odd/tasks/2026-12-19-low-is-owner-roles.md`
**Fecha**: 2026-12-19
**Rama**: develop (sin commit)
**Runner**: `php artisan test` sobre Postgres
**Skill**: `02-builder-odd` (+ `test-driven-development`, `incremental-implementation`, `security-and-hardening`)

## Tasks

| Task | Estado | Detalle |
|------|--------|---------|
| A. Migración `is_owner` | hecho | `boolean default false` en `users` (`2026_12_19_000004`). |
| A. Seeder | hecho | `ana@acme.test` y `gil@globex.test` con `is_owner = true`. |
| B. Registro | hecho | El primer usuario de un tenant recibe `is_owner = true` (`doesntExist()`). |
| C. Helper | hecho | `User::isOwner(): bool` (+ cast boolean). |
| D. UI condicional | hecho | Delete de proyecto y de contacto solo visibles para owner. |
| E. Guards | hecho | `ProjectController::destroy` → 403; `ContactForm::deleteContact` → `AuthorizationException`. |

## RED observado

`OwnerRolesTest` (6 tests): 6/6 fallaban antes (columna inexistente / sin guards), 6/6 verdes después.

## Evidencia

- `OwnerRolesTest` 6/6; suite completa 132 tests, 131 passed (fallo `RegistrationTest` preexistente).
- Se actualizaron usuarios de tests existentes a `is_owner = true` donde ejecutan acciones destructivas (`ProjectControllerTest`, `ContactTest`, `SoftDeleteTest`).

## Cambios

- Migración, `User`, `DatabaseSeeder`, `RegisteredUserController`, `ProjectController`, `ContactForm`, dos vistas.
- `tests/Feature/OwnerRolesTest.php` (nuevo).

## Decisiones

- La UI oculta el botón, pero el guard real vive en controller/Livewire (defensa en profundidad, como pide el ODD).
- `AuthorizationException` en Livewire se enruta por el handler de Laravel: el test usa `withoutExceptionHandling()` para observarla (misma técnica que `TaskListTest`).
- Scope mínimo deliberado: booleano, sin Policies ni tabla de roles (eso sería SDD).

## Blockers / notas

- Subagentes no disponibles en el runtime (`Model not found: ollama/qwen-worker-12k`); ejecutado inline.
