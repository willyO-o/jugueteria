<?php

namespace App\Domain\Tienda\Services;

use Illuminate\Support\Facades\DB;

/** Numeración correlativa por serie («P-00012»). Debe llamarse dentro de la transacción que crea el documento. */
class Numerador
{
    public const COMPRA = 'C';

    public const PEDIDO = 'P';

    public function siguiente(string $serie): string
    {
        return DB::transaction(function () use ($serie): string {
            DB::table('numeracion')->insertOrIgnore(['serie' => $serie, 'ultimo' => 0, 'created_at' => now(), 'updated_at' => now()]);

            $ultimo = (int) DB::table('numeracion')->where('serie', $serie)->lockForUpdate()->value('ultimo') + 1;
            DB::table('numeracion')->where('serie', $serie)->update(['ultimo' => $ultimo, 'updated_at' => now()]);

            return $serie.'-'.str_pad((string) $ultimo, 5, '0', STR_PAD_LEFT);
        });
    }
}
