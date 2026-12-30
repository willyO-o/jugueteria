---
paths:
  - 'app/Http/Resources/**'
---

# Resources

## Nunca un array de claves enteras como valor de un JsonResource — se reindexa a lista
`JsonResource::resolve()` reindexa a una lista plana CUALQUIER array anidado cuyas claves sean enteras, aunque no arranquen en 0 o no sean secuenciales — hasta `[5 => 10]` se convierte en `[10]`, perdiendo el 5 (verificado con tinker: `Illuminate\Http\Resources\Json\JsonResource`). Un mapa `{categoriaId: total}`, etc. construido con `->mapWithKeys()` y devuelto tal cual desde `toArray()` se ve bien en PHP y llega roto al cliente. Regla: cualquier "mapa por id" que salga de un Resource va como **lista** `[{id, ...}, …]`, nunca como array asociativo de claves enteras; quien lo consume (JS) arma el mapa `Object.fromEntries(lista.map(x => [x.id, x.valor]))` una sola vez donde de verdad hace falta el acceso por id. Cualquier test que sólo revise valores agregados en la BD no detecta esto — hay que afirmar la FORMA del JSON de respuesta (`assertInertia`) con ids reales, no secuenciales desde 1, para que el bug no pase inadvertido.
