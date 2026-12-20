# ODD-017 — Soft Deletes en Projects y Contacts

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review

## Problema

Eliminar un proyecto borra en cascada todas sus tareas de forma irreversible. Un clic accidental destruye trabajo real. Laravel tiene `SoftDeletes` nativo que agrega `deleted_at` y mantiene los registros recuperables por 30 días.

## Scope

**A.** Migration para `projects`:
- `$table->softDeletes()` → columna `deleted_at` nullable
- Las tareas se siguen eliminando en cascada en hard delete; con soft delete el proyecto queda "oculto" pero las tareas permanecen (revisar si la FK de tasks tiene `cascadeOnDelete` — si es así, el soft delete del proyecto NO dispara la cascade, las tareas quedan huérfanas visibles)
- **Decisión**: al hacer soft delete de un proyecto, también soft-delete sus tareas en cascada en el observer/modelo, NO via FK cascade

**B.** Migration para `contacts`:
- `$table->softDeletes()` → columna `deleted_at` nullable

**C.** Modelos:
- `Project`: agregar `use SoftDeletes` + override de `delete()` para soft-deletear las tareas hijas: `$this->tasks()->update(['deleted_at' => now()])`
- `Contact`: agregar `use SoftDeletes`
- `Task`: agregar `use SoftDeletes` para soportar el cascade manual de proyectos

**D.** Verificar `BelongsToTenant`:
- El global scope de `BelongsToTenant` usa `whereRaw` / `where tenant_id`. Los soft deletes de Laravel agregan automáticamente `WHERE deleted_at IS NULL` vía su propio global scope. No hay conflicto — se apilan.
- Verificar con test que `Project::count()` y `Contact::count()` excluyen soft-deleted records

**E.** UI — sin papelera por ahora:
- El comportamiento visible para el usuario es idéntico: el registro desaparece de la lista
- No agregar pantalla de papelera ni botón "Restaurar" en este ODD (eso es un siguiente incremento)
- Ajustar mensajes de confirmación de delete: ya no es necesario enfatizar "permanente" (pero no mentir — sí se puede recuperar por DB, no hay UI de restore aún)

## Archivos a tocar

- `src/database/migrations/XXXX_add_soft_deletes_to_projects_table.php` (nuevo)
- `src/database/migrations/XXXX_add_soft_deletes_to_contacts_table.php` (nuevo)
- `src/database/migrations/XXXX_add_soft_deletes_to_tasks_table.php` (nuevo)
- `src/app/Models/Project.php`
- `src/app/Models/Contact.php`
- `src/app/Models/Task.php`

## Checklist

- [ ] A: migration `projects` tiene `deleted_at`
- [ ] B: migration `contacts` tiene `deleted_at`
- [ ] C: migration `tasks` tiene `deleted_at`
- [ ] C: `Project::delete()` soft-deletea las tareas hijas antes de soft-deletearse
- [ ] D: `Project::count()` excluye soft-deleted (test)
- [ ] D: `Contact::count()` excluye soft-deleted (test)
- [ ] D: BelongsToTenant + SoftDeletes no entran en conflicto (scope se apila)
- [ ] E: UI sin cambios visibles — el delete sigue funcionando igual para el usuario
- [ ] No hay regresión en `ProjectControllerTest` ni `BelongsToTenantTest`

## Apply-progress

Ver: `2026-12-19-low-soft-deletes-apply-progress.md` (crear al ejecutar)
