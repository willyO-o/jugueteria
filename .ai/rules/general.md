---
paths:
  - '**'
---

# General

## Toda modificación se registra en docs/bitacora/ al terminar la tarea
Cada cambio que se haga al proyecto (código, migraciones, seeders, estilos, reglas `.ai/rules`, configuración) debe quedar registrado en `docs/bitacora/` DENTRO de la misma tarea, antes de darla por terminada. Sigue la convención de `docs/bitacora/README.md`: (1) una entrada nueva `AAAA-MM-DD-<tema-en-kebab-case>.md` con la tabla de metadatos (fecha, hora inicio/cierre, rama, alcance, estado al cerrar), qué se construyó y por qué, decisiones, archivos y tests tocados, y lo que quedó pendiente — lo esencial, sin copiar diffs; (2) actualizar SIEMPRE `docs/bitacora/ESTADO-ACTUAL.md` (foto del presente: fecha de actualización, módulos, riesgos, siguiente paso); (3) si hubo una decisión no obvia, añadir un `D-0NN` a `docs/bitacora/DECISIONES.md` con decisión, motivo, alternativa descartada y coste. Las entradas fechadas son inmutables: una corrección posterior va en una entrada nueva, no editando la anterior. Horas en Bolivia (UTC−4): léelas con `date`, no las inventes. Esto aplica a TODA modificación, también a las pequeñas (un ajuste de estilo cabe en una fila de la entrada del día). Una regla permanente no se cuenta en la bitácora: va a `.ai/rules` con `record-rule`.

## Responder siempre en español, nunca en inglés
Todas las respuestas al usuario (texto de chat, resúmenes, explicaciones) deben ir en español, nunca en inglés — el usuario y todo el proyecto (bitácora, comentarios, UI) son en español boliviano. Código, nombres de variables/clases y mensajes de commit en inglés siguen las convenciones normales de PHP/Laravel; esta regla es sólo sobre el idioma de la comunicación con el usuario.
