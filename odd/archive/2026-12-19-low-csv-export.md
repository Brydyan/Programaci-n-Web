# ODD-016 — Exportar CSV: Contactos y Proyectos/Tareas

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review

## Problema

No hay forma de sacar los datos de la app. Para el dueño del tenant esto genera desconfianza: siente que sus datos están "atrapados". Un export CSV es el mínimo de portabilidad esperado en cualquier SaaS serio.

## Scope

**A.** Ruta + acción en `ContactController` para export:
- `GET /contacts/export` → `ContactController::export()`
- Query: `Contact::orderBy('name')->get()`
- Columnas: `name, email, phone, company, notes, created_at`
- Response: `StreamedResponse` con `Content-Type: text/csv` y `Content-Disposition: attachment; filename="contacts-{date}.csv"`
- Protegido por `auth` + `EnsureTenantContext` (ya aplican en el grupo de rutas)

**B.** Ruta + acción en `ProjectController` para export:
- `GET /projects/export` → `ProjectController::export()`
- Query: `Project::with('tasks')->orderBy('name')->get()`
- Columnas: `project_name, project_description, task_title, task_priority (pending), is_done, assigned_to_name, due_date, created_at`
- Una fila por tarea; proyectos sin tareas tienen una fila con las columnas de tarea vacías

**C.** Botones de descarga en las vistas:
- En `contacts/index.blade.php`: botón secundario `Exportar CSV` junto al header de la sección Directory
- En `projects/index.blade.php`: botón secundario `Exportar CSV` junto al header de la página
- Ambos son `<a href="...">` simples — no Livewire, no AJAX

## Archivos a tocar

- `src/app/Http/Controllers/ContactController.php`
- `src/app/Http/Controllers/ProjectController.php`
- `src/routes/web.php`
- `src/resources/views/contacts/index.blade.php`
- `src/resources/views/projects/index.blade.php`

## Checklist

- [ ] A: `GET /contacts/export` descarga CSV con todos los contactos del tenant
- [ ] A: CSV tiene headers en primera fila
- [ ] A: filename incluye fecha (`contacts-2026-12-19.csv`)
- [ ] B: `GET /projects/export` descarga CSV con proyectos + tareas del tenant
- [ ] B: proyectos sin tareas aparecen con una fila (columnas de tarea vacías)
- [ ] C: botón "Exportar CSV" visible en ambas páginas
- [ ] Cross-tenant: usuario de Acme no puede exportar datos de Globex (garantizado por BelongsToTenant + EnsureTenantContext)

## Apply-progress

Ver: `2026-12-19-low-csv-export-apply-progress.md` (crear al ejecutar)
