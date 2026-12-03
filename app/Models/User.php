<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Usuario del sistema Riolem.
 *
 * Roles posibles: administrador, responsable, operario (RQ01).
 */
#[Fillable(['name', 'apellido', 'email', 'password', 'rol', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROL_ADMINISTRADOR = 'administrador';
    public const ROL_RESPONSABLE = 'responsable';
    public const ROL_OPERARIO = 'operario';

    /**
     * Roles disponibles con su etiqueta para mostrar en pantalla.
     *
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROL_ADMINISTRADOR => 'Administrador',
        self::ROL_RESPONSABLE => 'Responsable del taller',
        self::ROL_OPERARIO => 'Operario',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /**
     * Nombre y apellido concatenados para mostrar en pantalla.
     */
    public function nombreCompleto(): string
    {
        return trim($this->name.' '.$this->apellido);
    }

    /**
     * Etiqueta legible del rol asignado.
     */
    public function etiquetaRol(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    public function esAdministrador(): bool
    {
        return $this->rol === self::ROL_ADMINISTRADOR;
    }

    public function esResponsable(): bool
    {
        return $this->rol === self::ROL_RESPONSABLE;
    }

    public function esOperario(): bool
    {
        return $this->rol === self::ROL_OPERARIO;
    }
}
