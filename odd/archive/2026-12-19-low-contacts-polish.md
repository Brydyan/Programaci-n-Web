# ODD-015 — Contacts: avatares, paginación y copiar al portapapeles

**Severidad**: LOW
**Fecha**: 2026-12-19
**Skill fuente**: 01-qa-review + ux-designer

## Problema

Tres deficiencias en el módulo de contactos:

1. **Sin avatares**: la lista es una pared de texto sin jerarquía visual.
2. **Sin paginación**: `Contact::query()->...->get()` carga todos los contactos en memoria. Con 100+ contactos es un problema real de performance.
3. **Empty state de búsqueda sin acción**: cuando la búsqueda no encuentra resultados no hay forma de limpiarla desde la UI.
4. **Sin copiar al portapapeles**: emails y teléfonos son texto plano sin acción rápida.

## Scope

**A.** Avatares con iniciales en `livewire/contact-form.blade.php`:
- Círculo `w-10 h-10 rounded-full` con las 2 primeras iniciales del nombre
- Color de fondo determinístico por primera letra: `A-G → bg-indigo-100 text-indigo-700`, `H-N → bg-emerald-100 text-emerald-700`, `O-Z → bg-amber-100 text-amber-700`
- Colocado a la izquierda del bloque de datos del contacto

**B.** Paginación en `app/Livewire/ContactForm.php`:
- Agregar `use Livewire\WithPagination`
- Cambiar `->get()` por `->paginate(15)` en `render()`
- Agregar `$this->resetPage()` al inicio de los métodos `save()`, `deleteContact()` y cuando cambia `$search` (via `updatedSearch()`)
- En `livewire/contact-form.blade.php`: agregar `{{ $contacts->links() }}` debajo de la lista
- Contador: `"Mostrando {{ $contacts->firstItem() }}–{{ $contacts->lastItem() }} de {{ $contacts->total() }}"` (solo si `$contacts->total() > 0`)

**C.** Botón "Limpiar búsqueda" en empty state de búsqueda:
- En el bloque `@empty` de la lista: diferenciar `$search !== ''`
- Si búsqueda activa: texto `"Sin resultados para '{{ $search }}'"` + botón `wire:click="$set('search', '')"` que limpia el campo

**D.** Copiar al portapapeles en email y teléfono:
- Envolver cada `<a href="mailto:...">` con un `x-data="{ copied: false }"` y agregar botón icono (SVG de clipboard)
- Al click: `navigator.clipboard.writeText('{{ $contact->email }}')` + `copied = true` → ícono cambia a check verde por 2 segundos (`setTimeout(() => copied = false, 2000)`)

## Archivos a tocar

- `src/app/Livewire/ContactForm.php`
- `src/resources/views/livewire/contact-form.blade.php`

## Checklist

- [ ] A: avatar con iniciales visible a la izquierda de cada contacto
- [ ] A: color de fondo consistente con la primera letra del nombre
- [ ] B: lista muestra máximo 15 contactos por página
- [ ] B: `{{ $contacts->links() }}` renderiza paginación de Livewire
- [ ] B: contador `Mostrando X–Y de Z` visible cuando `total > 0`
- [ ] B: cambiar `$search` resetea a página 1
- [ ] C: empty state de búsqueda muestra botón "Limpiar búsqueda"
- [ ] C: botón setea `search = ''` y vuelve a mostrar todos los contactos
- [ ] D: botón copiar cambia a check verde y vuelve a icono clipboard a los 2s
- [ ] No hay regresión en `ContactTest`

## Apply-progress

Ver: `2026-12-19-low-contacts-polish-apply-progress.md` (crear al ejecutar)
