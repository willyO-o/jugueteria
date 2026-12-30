<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

/**
 * Fija el orden de una lista de filas con UNA lectura y UNA sentencia `UPDATE … CASE`, dentro de una
 * transacción: o quedan todas en su nueva posición o ninguna. Sustituye al bucle «un `update` por fila» de
 * los reordenamientos del admin (atributos, valores, banners), que hacía N idas al servidor y podía dejar la
 * lista a medias si una fallaba.
 *
 * La posición de cada fila es su índice en la lista recibida. Un id que no pertenezca al alcance
 * (`$alcance`) se ignora —defensa contra un id ajeno colado en la petición— y no ocupa lugar en el orden.
 */
class Reordenador
{
    /**
     * @param  Builder<*>  $alcance  las filas que se pueden reordenar (p. ej. los valores de UN atributo)
     * @param  list<int|string>  $ids  en el nuevo orden
     */
    public function aplicar(Builder $alcance, array $ids, string $columna = 'orden'): void
    {
        $ids = array_map('intval', array_values($ids));

        if ($ids === []) {
            return;
        }

        $propios = array_flip($alcance->clone()->whereIn('id', $ids)->pluck('id')->map(fn ($id) => (int) $id)->all());

        // Ids y posiciones son enteros ya convertidos: se pueden escribir en el SQL sin riesgo.
        $casos = '';
        $aActualizar = [];

        foreach ($ids as $posicion => $id) {
            if (isset($propios[$id])) {
                $casos .= " when {$id} then {$posicion}";
                $aActualizar[] = $id;
            }
        }

        if ($aActualizar === []) {
            return;
        }

        DB::transaction(fn () => $alcance->clone()->whereIn('id', $aActualizar)->update([
            $columna => new Expression("case id{$casos} end"),
        ]));
    }
}
