# ODD-009 — Task list: accesibilidad, texto de botón y estados de carga

**Severidad**: LOW  
**Fecha**: 2026-12-19  
**Skill fuente**: ux-designer (Core rules: accessibility, interaction feedback)

## Problema

Tres deficiencias en `resources/views/livewire/task-list.blade.php`:

1. **Accesibilidad del toggle**: el botón de toggle usa caracteres Unicode `✔` / `○` como único indicador de estado. No hay `aria-pressed` ni `aria-label` con el estado actual; lectores de pantalla no pueden comunicar si una tarea está completada.

2. **Texto del botón "Add" sin contexto**: el botón de añadir tarea dice solo `Add`. Por las reglas de UX writing, los botones deben nombrar la acción sobre su objeto (`Add task`).

3. **Sin `wire:loading` en botones submit**: al hacer submit de Livewire (addTask, saveEdit) los botones no dan feedback visual de carga. El usuario puede clickear varias veces creyendo que no respondió.

## Scope

**A.** Agregar `aria-pressed="{{ $task->is_done ? 'true' : 'false' }}"` al botón toggle, y cambiar el `title` a un label más descriptivo.

**B.** Cambiar el texto del botón de addTask de `Add` a `Add task`.

**C.** Agregar `wire:loading.attr="disabled" wire:loading.class="opacity-50"` a los botones primary de addTask y saveEdit (apuntar con `wire:target` para no deshabilitar todos).

## Archivos a tocar

- `unidad3-saas-demo/src/resources/views/livewire/task-list.blade.php`

Sin cambios de PHP.

## Checklist

- [ ] A: botón toggle tiene `aria-pressed` correcto en estado done y not-done
- [ ] B: botón add dice "Add task"
- [ ] C: botones primary tienen `wire:loading.attr="disabled"` con `wire:target` apropiado
- [ ] Funcional: toggle, addTask, saveEdit siguen funcionando
- [ ] No hay regresión en `TaskListTest` (suite existente)

## Apply-progress

Ver: `2026-12-19-low-task-list-ux-apply-progress.md` (crear al ejecutar)
