---
paths:
  - '.ai/skills/**'
---

# Skills

## Actualizar impeccable por Boost: apuntar a pbakaus/impeccable/.claude/skills
Las skills se actualizan con Laravel Boost (no con `npx impeccable update`). Para `impeccable`: `php artisan boost:add-skill pbakaus/impeccable/.claude/skills --skill=impeccable --force` (descarga a `.ai/skills` y `boost:update` la copia a `.claude/skills`). NUNCA `boost:add-skill pbakaus/impeccable` a secas: la skill real vive en carpetas ocultas que Boost no recorre y lo que encuentra con ese nombre es un fixture de pruebas (`description: fixture`) que borra `reference/` y `scripts/`. Después de actualizar, comprobar `version:` en `.claude/skills/impeccable/SKILL.md` y que `.ai` y `.claude` tengan los mismos archivos; si algo salió mal, `git checkout -- .ai/skills/impeccable .claude/skills/impeccable`. Boost reescribe `boost.json` con CRLF: normalizarlo a LF.
