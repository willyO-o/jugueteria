<?php

namespace App\Domain\Tienda\Models;

use App\Domain\Tienda\Enums\Departamento;
use App\Domain\Tienda\Enums\Moneda;
use App\Support\Concerns\ResuelveRutaPublica;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Datos de la plataforma — **fila única** (singleton, `id = 1`): identidad de marca, contacto y SEO.
 * Se lee siempre con {@see self::actual()}.
 */
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;

    use ResuelveRutaPublica;

    protected $table = 'empresa';

    protected $fillable = [
        'nombre_comercial', 'eslogan', 'logo', 'logo_oscuro', 'favicon',
        'moneda', 'idioma', 'zona_horaria',
        'correo_contacto', 'telefono', 'whatsapp', 'direccion', 'horario_atencion', 'mensaje_entrega', 'redes_sociales',
        'razon_social', 'nit', 'domicilio_fiscal', 'ciudad_fiscal', 'departamento_fiscal',
        'meta_titulo', 'meta_descripcion', 'imagen_og', 'verificacion_google',
    ];

    protected $casts = [
        'moneda' => Moneda::class,
        'departamento_fiscal' => Departamento::class,
        'redes_sociales' => 'array',
    ];

    protected static function newFactory(): EmpresaFactory
    {
        return EmpresaFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (Empresa $empresa) {
            if ($empresa->getKey() !== 1 && static::query()->exists()) {
                throw new RuntimeException('La tabla `empresa` es un singleton: ya existe una fila.');
            }
        });
    }

    /** Instancia única de configuración. */
    public static function actual(): self
    {
        $empresa = static::query()->firstOrCreate(['id' => 1]);

        // Recién creada, la instancia no trae los DEFAULT de la base de datos: quedarían en null hasta recargarla.
        return $empresa->wasRecentlyCreated ? $empresa->refresh() : $empresa;
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->logo));
    }

    protected function logoOscuroUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->logo_oscuro));
    }

    protected function faviconUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->favicon));
    }

    protected function imagenOgUrl(): Attribute
    {
        return Attribute::get(fn () => $this->urlPublica($this->imagen_og));
    }
}
