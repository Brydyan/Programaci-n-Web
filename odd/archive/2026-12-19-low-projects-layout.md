# ODD-008 — Projects page: layout de descripción y confirmación de borrado

**Severidad**: LOW  
**Fecha**: 2026-12-19  
**Skill fuente**: ux-designer + taste-skill (app-screen rules)

## Problema

Dos issues en `resources/views/projects/index.blade.php`:

1. **Layout bug**: la descripción del proyecto se muestra en un `<h5>` dentro del mismo `flex justify-between` que el nombre y los botones de acción. Con nombres/descripciones largos los tres elementos compiten por espacio horizontal y se apilan de forma inconsistente.

2. **Confirmación de borrado inconsistente**: el formulario de delete usa `onsubmit="return confirm(...)"` (diálogo nativo del browser), mientras que las tareas y contactos usan `wire:confirm` de Livewire. El diálogo nativo bloquea el hilo JS y tiene estilo diferente al resto de la app.

## Scope

**A.** Mover la descripción del proyecto fuera del flex row de cabecera — ponerla debajo del nombre/botones, en texto secundario.

**B.** Reemplazar `onsubmit="return confirm(...)"` en el form de delete por una confirmación Alpine (`x-on:submit.prevent` + `$el.submit()`) — Alpine ya está cargado en la app para el hamburger de nav.

**C.** Verificar que el form de edición inline sigue funcionando (no es tocado por A/B).

## Archivos a tocar

- `unidad3-saas-demo/src/resources/views/projects/index.blade.php`

Sin cambios de PHP, sin migraciones.

## Checklist

- [ ] A: descripción debajo del header del proyecto, con clase `text-sm text-gray-500`
- [ ] B: form de delete usa Alpine confirm, sin `onsubmit` nativo
- [ ] C: form de edición inline (`x-show="editing"`) no afectado
- [ ] Visual: layout no se rompe con nombre largo + descripción larga a 320px de ancho
- [ ] Funcional: borrar proyecto sigue funcionando (redirige, borra cascade tasks)

## Apply-progress

Ver: `2026-12-19-low-projects-layout-apply-progress.md` (crear al ejecutar)
