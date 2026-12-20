# ODD-010 — Dashboard: contenido útil, cards navegables y empty state

**Severidad**: LOW  
**Fecha**: 2026-12-19  
**Skill fuente**: ux-designer (onboarding, empty states, interaction) + taste-skill (app-screen rules)

## Problema

El dashboard (`resources/views/dashboard.blade.php`) tiene tres deficiencias UX:

1. **"You're logged in!" como primera pantalla**: el texto de placeholder de Breeze quedó en producción. No provee ningún valor — el usuario ya sabe que está logueado. Por las reglas de onboarding: guiar al usuario al primer valor real, no mostrar confirmaciones inútiles.

2. **Stat cards no son navegables**: los 4 contadores (Projects, Tasks, Completed, Contacts) son bloques estáticos. Un usuario que ve "3 Projects" no puede clickear para ir a Projects. Las cards deben ser links.

3. **Sin empty state guidance**: cuando todos los contadores son 0 (usuario nuevo), la app muestra ceros sin dirección. Por las reglas de empty states: el estado vacío debe dar la siguiente acción.

## Scope

**A.** Eliminar el bloque `<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6 text-gray-900">You're logged in!</div></div>`.

**B.** Envolver las stat cards en `<a href="...">` para que Projects y Completed enlacen a `route('projects.index')` y Contacts a `route('contacts.index')`. Tasks también enlaza a projects (las tareas viven dentro de proyectos).

**C.** Agregar un bloque de empty state condicional (`@if ($projectsCount === 0 && $tasksCount === 0 && $contactsCount === 0)`) con un mensaje de bienvenida y los dos CTAs ya existentes más prominentes.

## Archivos a tocar

- `unidad3-saas-demo/src/resources/views/dashboard.blade.php`

Sin cambios de PHP (DashboardController ya pasa las variables necesarias).

## Checklist

- [ ] A: el bloque "You're logged in!" no existe en el HTML renderizado
- [ ] B: las 4 stat cards son `<a>` con hover visual (`hover:shadow-md transition`)
- [ ] C: empty state visible cuando todos los contadores son 0
- [ ] C: empty state tiene al menos un CTA primario a `/projects`
- [ ] Los CTAs del bloque de quick-links siguen existiendo para usuarios con datos
- [ ] No hay cambios de comportamiento en DashboardController

## Apply-progress

Ver: `2026-12-19-low-dashboard-ux-apply-progress.md` (crear al ejecutar)
