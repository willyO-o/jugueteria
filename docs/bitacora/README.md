# Bitácora de Mariplace

Registro de cambios con fecha y hora, para retomar el trabajo sin releer el repositorio.

| Archivo | Qué es | Cuándo se toca |
|---|---|---|
| `ESTADO-ACTUAL.md` | Foto del presente: qué hay, riesgos y siguiente paso. Se reescribe. | Siempre, al terminar una tarea. |
| `AAAA-MM-DD-<tema>.md` | Lo que pasó en una sesión. Inmutable: una corrección va en una entrada nueva. | Una por sesión o tema. |
| `DECISIONES.md` | Decisiones no obvias: motivo, alternativa descartada y coste. | Cuando se toma una. |

## Reglas

1. Toda modificación se registra dentro de la misma tarea, también las pequeñas.
2. Horas de Bolivia (UTC−4), leídas con `date`, no inventadas.
3. Cada entrada abre con una tabla de metadatos: fecha, hora de inicio y cierre, rama, alcance y estado al cerrar.
4. Sólo lo esencial: qué se hizo, por qué y qué queda pendiente. Sin copiar diffs.
5. Una regla permanente no va aquí: va a `.ai/rules/` (herramienta `record-rule` de Boost).
