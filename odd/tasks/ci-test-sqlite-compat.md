# ODD — CI: SQLite Test Suite Compatibility

Branch: brydyan/u4t1-correciones
Delivery: inline, feature branch
Test runner: `php artisan test` (from `unidad3-saas-demo/src/`)

## Specs

**S1** — `RegistrationTest::test_new_users_can_register` falla porque el test usa el payload del Breeze estándar (`name`, `email`, `password`) pero el controlador multitenant `RegisteredUserController::store()` requiere `organization` (obligatorio) y NO autentica al usuario — redirige a `$tenant->url($request, '/login')`. El test debe reflejar el comportamiento real.

Cambios requeridos en `tests/Feature/Auth/RegistrationTest.php`:
- Agregar campo `organization` al payload del POST
- Reemplazar `assertAuthenticated()` → `assertGuest()` (el usuario NO queda autenticado)
- Reemplazar `assertRedirect(route('dashboard', absolute: false))` → `assertRedirect()` verificando que la URL contiene `/login`

**S2** — `ReservationConcurrencyTest::test_overlapping_writes_serialize...` falla en SQLite porque:
  - Usa `DatabaseTruncation` (requiere conexión real, no `:memory:`)
  - Configura una segunda conexión `pgsql_second`
  - Usa `SET lock_timeout = '300ms'` y el error code `55P03` (ambos son PostgreSQL-específicos)
  - SQLite `:memory:` no comparte esquema entre conexiones distintas

Fix: agregar guard al inicio de `setUp()` que llame `$this->markTestSkipped('Requires PostgreSQL')` cuando `DB::getDefaultConnection()` no sea `'pgsql'`.

**S3** — `ReservationTest::test_database_rejects_duplicate_active_slot` falla en SQLite porque la aserción busca `'idx_reservations_no_conflict'` en el mensaje de excepción. PostgreSQL incluye el nombre del índice; SQLite solo reporta `UNIQUE constraint failed: ...` sin nombre de índice.

Fix en `tests/Feature/ReservationTest.php`: eliminar la aserción sobre el nombre del índice. Solo verificar que se lanza `QueryException` (el `catch` ya lo garantiza) y que el test no llega al `fail()`.

## Tasks

| ID | Spec | Ruta | Status | Commit |
|----|------|------|--------|--------|
| T1 | S1 | inline | done | brydyan/u4t1-correciones |
| T2 | S2 | inline | done | brydyan/u4t1-correciones |
| T3 | S3 | inline | done | brydyan/u4t1-correciones |

## Log

L1 — Agente implementador ejecutó suite en PHP 8.4 + pdo_sqlite. Resultado: 135 tests, 132 passed, 3 failed. Fallos en RegistrationTest (payload multitenant desactualizado), ReservationConcurrencyTest (pgsql-only), ReservationTest (nombre de índice en mensaje de error). Se confirma que con PostgreSQL solo falla 1 (RegistrationTest). Los otros dos son problemas de portabilidad SQLite que no afectan al driver real de producción.

Evidence file paths:
- `unidad3-saas-demo/src/tests/Feature/Auth/RegistrationTest.php`
- `unidad3-saas-demo/src/app/Http/Controllers/Auth/RegisteredUserController.php`
- `unidad3-saas-demo/src/tests/Feature/ReservationConcurrencyTest.php`
- `unidad3-saas-demo/src/tests/Feature/ReservationTest.php` (línea 342: aserción del índice)
