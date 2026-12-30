<?php

namespace App\Domain\Acceso\Models;

use App\Domain\Acceso\Enums\EstadoCuenta;
use Database\Factories\AdministradorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

/**
 * Personal del panel administrativo. Autentica con el guard `admin` y sus roles/permisos de
 * spatie viven bajo ese mismo guard. Es una tabla aparte de `users` (las cuentas de clientes) (ver D-003 en `docs/bitacora/DECISIONES.md`).
 */
class Administrador extends Authenticatable
{
    /** @use HasFactory<AdministradorFactory> */
    use HasFactory;

    use HasRoles;

    // Notificaciones internas del panel (la campanita): tabla nativa `notifications`.
    use Notifiable;
    use SoftDeletes;

    /** Guard de spatie: todos los roles y permisos del panel se crean con este nombre. */
    public const GUARD = 'admin';

    protected $table = 'administrador';

    protected string $guard_name = self::GUARD;

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'telefono',
        'estado',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'estado' => EstadoCuenta::class,
            'ultimo_acceso_en' => 'datetime',
        ];
    }

    protected static function newFactory(): AdministradorFactory
    {
        return AdministradorFactory::new();
    }

    public function estaActivo(): bool
    {
        return $this->estado !== EstadoCuenta::Inactivo;
    }

    /** Iniciales para el avatar del topbar (máx. 2). */
    public function iniciales(): string
    {
        return Str::of($this->nombre)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $parte) => Str::upper(Str::substr($parte, 0, 1)))
            ->implode('');
    }

    /** @param  Builder<Administrador>  $consulta */
    public function scopeActivos(Builder $consulta): void
    {
        $consulta->where('estado', EstadoCuenta::Activo->value);
    }
}
