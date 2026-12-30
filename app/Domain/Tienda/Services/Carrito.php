<?php

namespace App\Domain\Tienda\Services;

use App\Domain\Catalogo\Models\Producto;
use App\Domain\Catalogo\Queries\ProductoTiendaQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Carrito del visitante en una cookie cifrada: sólo guarda `producto => cantidad`, así no pide cuenta ni ocupa la
 * base de datos. Nombres, precios y stock se leen siempre del catálogo. Es `scoped`: uno por petición.
 */
class Carrito
{
    public const COOKIE = 'mp_carrito';

    public const MAXIMO_LINEAS = 40;

    public const MAXIMO_POR_LINEA = 20;

    private const MINUTOS = 60 * 24 * 30;

    /** @var array<int, int>|null */
    private ?array $cantidades = null;

    public function __construct(private readonly Request $request, private readonly ProductoTiendaQuery $productos) {}

    /** @return array<int, int> producto_id => cantidad */
    public function cantidades(): array
    {
        if ($this->cantidades === null) {
            $this->cantidades = [];
            $guardado = json_decode((string) $this->request->cookie(self::COOKIE, '[]'), true);

            foreach (array_slice(is_array($guardado) ? $guardado : [], 0, self::MAXIMO_LINEAS, true) as $id => $cantidad) {
                if ((int) $id > 0 && (int) $cantidad > 0) {
                    $this->cantidades[(int) $id] = min((int) $cantidad, self::MAXIMO_POR_LINEA);
                }
            }
        }

        return $this->cantidades;
    }

    public function unidades(): int
    {
        return array_sum($this->cantidades());
    }

    /** Fija la cantidad de un producto, sin pasar de lo que hay. Cero o menos lo quita. */
    public function fijar(Producto $producto, int $cantidad): int
    {
        $cantidades = $this->cantidades();
        $cantidad = min($cantidad, $producto->stock, self::MAXIMO_POR_LINEA);

        if ($cantidad <= 0) {
            unset($cantidades[$producto->id]);
        } elseif (isset($cantidades[$producto->id]) || count($cantidades) < self::MAXIMO_LINEAS) {
            $cantidades[$producto->id] = $cantidad;
        } else {
            $cantidad = 0;
        }

        $this->guardar($cantidades);

        return max(0, $cantidad);
    }

    public function quitar(int $productoId): void
    {
        $cantidades = $this->cantidades();
        unset($cantidades[$productoId]);
        $this->guardar($cantidades);
    }

    public function vaciar(): void
    {
        $this->guardar([]);
    }

    /**
     * Líneas con datos frescos. Lo que ya no se vende o se agotó sale del carrito y lo que supera el stock se
     * ajusta; cada cambio se explica en `avisos`.
     *
     * @return array{lineas: list<array{producto: Producto, cantidad: int, subtotal: string}>, total: string, avisos: list<string>}
     */
    public function detalle(): array
    {
        $cantidades = $this->cantidades();
        $productos = $cantidades === [] ? collect() : $this->productos->visibles()->with(['marca:id,nombre', 'portada'])->whereKey(array_keys($cantidades))->get()->keyBy('id');

        $lineas = [];
        $avisos = [];
        $vigentes = [];
        $total = '0.00';

        foreach ($cantidades as $id => $cantidad) {
            $producto = $productos->get($id);

            if ($producto === null || $producto->stock <= 0) {
                $avisos[] = $producto === null ? 'Quitamos un juguete que ya no está a la venta.' : "Quitamos «{$producto->nombre}» porque se agotó.";

                continue;
            }

            if ($cantidad > $producto->stock) {
                $cantidad = $producto->stock;
                $avisos[] = "De «{$producto->nombre}» sólo quedan {$cantidad}: ajustamos la cantidad.";
            }

            $subtotal = bcmul((string) $producto->precio_venta, (string) $cantidad, 2);
            $total = bcadd($total, $subtotal, 2);
            $vigentes[$id] = $cantidad;
            $lineas[] = ['producto' => $producto, 'cantidad' => $cantidad, 'subtotal' => $subtotal];
        }

        if ($vigentes !== $cantidades) {
            $this->guardar($vigentes);
        }

        return ['lineas' => $lineas, 'total' => $total, 'avisos' => $avisos];
    }

    /** @param  array<int, int>  $cantidades */
    private function guardar(array $cantidades): void
    {
        $this->cantidades = $cantidades;
        Cookie::queue(self::COOKIE, (string) json_encode($cantidades, JSON_FORCE_OBJECT), self::MINUTOS);
    }
}
