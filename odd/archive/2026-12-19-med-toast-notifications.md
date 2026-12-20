# ODD-011 — Toast notification system (Livewire → Alpine)

**Severidad**: MEDIUM
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review + ux-designer

## Problema

`session()->flash()` dentro de Livewire solo se muestra si hay recarga de página completa. Las acciones Livewire puras (toggle tarea, delete contacto, update contacto) nunca recargan — el flash desaparece silenciosamente. El usuario no recibe confirmación de que su acción tuvo efecto. Es un bug de feedback, no solo cosmético.

## Scope

**A.** Crear componente Alpine de toast en `layouts/app.blade.php`:
- Escucha el evento Livewire `toast` via `@on` / `x-on:toast.window`
- Muestra banner flotante esquina inferior derecha
- Auto-cierre a los 3 segundos
- Variantes: `success` (verde), `error` (rojo), `info` (gris)

**B.** Reemplazar `session()->flash()` por `$this->dispatch('toast', ...)` en `app/Livewire/ContactForm.php`:
- `save()`: `dispatch('toast', message: 'Contact created.', type: 'success')`
- `updateContact()`: `dispatch('toast', message: 'Contact updated.', type: 'success')`
- `deleteContact()`: `dispatch('toast', message: 'Contact deleted.', type: 'success')`

**C.** Reemplazar `session()->flash()` por `$this->dispatch('toast', ...)` en `app/Livewire/TaskList.php`:
- `addTask()`: `dispatch('toast', message: 'Task added.', type: 'success')`
- `saveEdit()`: `dispatch('toast', message: 'Task updated.', type: 'success')`
- `deleteTask()`: `dispatch('toast', message: 'Task deleted.', type: 'success')`

**D.** Eliminar los bloques `@if (session('contact_status'))` del template `livewire/contact-form.blade.php` y `contacts/index.blade.php` (ya no se usan).

**E.** Los flash de `ProjectController` (acciones no-Livewire con recarga) siguen usando `session('status')` — no tocar. El banner estático de `projects/index.blade.php` se mantiene para ese caso.

## Archivos a tocar

- `src/resources/views/layouts/app.blade.php`
- `src/app/Livewire/ContactForm.php`
- `src/app/Livewire/TaskList.php`
- `src/resources/views/livewire/contact-form.blade.php`
- `src/resources/views/contacts/index.blade.php`

## Checklist

- [ ] A: toast aparece en esquina inferior derecha al crear/editar/borrar contacto
- [ ] A: toast desaparece automáticamente a los 3s
- [ ] A: color verde para success, rojo para error
- [ ] B: ContactForm no usa `session()->flash()` para ninguna acción
- [ ] C: TaskList dispara toast en add/saveEdit/delete
- [ ] D: bloques `@if (session('contact_status'))` eliminados
- [ ] E: flash de ProjectController intacto
- [ ] No hay regresión en `ContactTest` ni `TaskListTest`

## Apply-progress

Ver: `2026-12-19-med-toast-notifications-apply-progress.md` (crear al ejecutar)
