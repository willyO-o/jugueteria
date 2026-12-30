---
paths:
  - 'resources/js/Components/**'
---

# Components

## Clases de @layer components: escríbelas completas en el template
Tailwind 3 elimina del CSS compilado las reglas de `@layer components` cuyo nombre de clase no aparece escrito literalmente en algún archivo escaneado. Una clase armada en runtime (`` `mp-x-nivel-${n}` ``) o generada por Vue desde `<Transition name="x">` (`x-enter-active`…) desaparece SIN error y el estilo simplemente no se aplica. Usa nombres completos en un objeto/array (`{ 'mp-x-activa': cond }`), pasa `enter-active-class`/`leave-active-class`/`enter-from-class`/`leave-to-class` explícitos al `<Transition>`, o resuelve la variación con elementos (ej. una guía por nivel en `AdminSelectArbol`) en vez de una clase por valor. Tras añadir CSS nuevo, comprueba con `grep` que la clase salga en `public/build/assets/app-*.css`.
