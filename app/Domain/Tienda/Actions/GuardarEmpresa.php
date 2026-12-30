<?php

namespace App\Domain\Tienda\Actions;

use App\Domain\Tienda\Models\Empresa;
use App\Support\GuardaImagen;
use Illuminate\Http\UploadedFile;

class GuardarEmpresa
{
    private const LADO_MAXIMO = ['logo' => 800, 'favicon' => 256];

    public function __construct(private readonly GuardaImagen $imagenes) {}

    /**
     * @param  array<string, mixed>  $datos
     * @param  array<string, UploadedFile|null>  $archivos  por columna: `logo`, `favicon`
     * @param  array<string, bool>  $quitar
     */
    public function ejecutar(array $datos, array $archivos, array $quitar): Empresa
    {
        $empresa = Empresa::actual();
        $anteriores = [];

        $redes = array_filter(['facebook' => $datos['facebook'] ?? null, 'instagram' => $datos['instagram'] ?? null, 'tiktok' => $datos['tiktok'] ?? null]);
        unset($datos['facebook'], $datos['instagram'], $datos['tiktok']);

        $empresa->fill([...$datos, 'redes_sociales' => $redes]);

        foreach ($archivos as $columna => $archivo) {
            if ($archivo === null && ! ($quitar[$columna] ?? false)) {
                continue;
            }

            $anteriores[] = $empresa->{$columna};
            $empresa->{$columna} = $archivo === null ? null : $this->imagenes->guardar($archivo, 'marca', self::LADO_MAXIMO[$columna]);
        }

        $empresa->save();
        array_map($this->imagenes->borrar(...), $anteriores);

        return $empresa;
    }
}
