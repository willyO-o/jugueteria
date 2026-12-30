<?php

namespace App\Domain\Pedido\Models;

use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Comprador, identificado por su celular. Se crea solo con su primer pedido. */
class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory;

    protected $table = 'cliente';

    protected $fillable = [
        'nombre', 'telefono', 'correo', 'nit', 'ciudad', 'direccion',
        'nota',
    ];

    protected static function newFactory(): ClienteFactory
    {
        return ClienteFactory::new();
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }
}
