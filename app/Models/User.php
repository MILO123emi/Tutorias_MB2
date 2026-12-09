<?php

namespace App\Models;

use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property int|null $campus_id
 * @property string|null $numero_cuenta
 * @property string $estado_cuenta
 * @property bool $es_admin_principal
 * @property Carbon|null $revision_solicitada_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'carrera_id', 'telefono', 'foto_url'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
#[ObservedBy([UserObserver::class])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'es_admin_principal' => 'boolean',
            'revision_solicitada_at' => 'datetime',
        ];
    }

    // 'rol' y 'activo' quedan fuera de Fillable a propósito (anti escalada de privilegios).

    /** Cierra la sesión en la app y en otros navegadores; $mantener es la sesión web actual. */
    public function cerrarOtrasSesiones(?string $mantener = null): void
    {
        $this->tokens()->delete();
        DB::table('sessions')
            ->where('user_id', $this->id)
            ->when($mantener, fn ($q) => $q->where('id', '!=', $mantener))
            ->delete();
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'ADMIN';
    }

    public function esAdminPrincipal(): bool
    {
        return $this->esAdmin() && $this->es_admin_principal;
    }

    public function esValidador(): bool
    {
        return $this->rol === 'VALIDADOR';
    }

    /** El correo se confirma cada `vigencia_correo_meses` meses (12 por defecto). */
    public function correoVigente(): bool
    {
        return $this->email_verified_at !== null
            && $this->email_verified_at->copy()->addMonths((int) config('tutorias.vigencia_correo_meses', 12))->isFuture();
    }

    public function cuentaAprobada(): bool
    {
        return $this->estado_cuenta === 'APROBADA';
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function validaciones(): HasMany
    {
        return $this->hasMany(ValidacionCuenta::class);
    }

    public function edicionesPerfil(): HasMany
    {
        return $this->hasMany(SolicitudEdicionPerfil::class);
    }

    public function esTutorAprobado(): bool
    {
        return $this->perfilTutor()->where('estado', 'APROBADO')->exists();
    }

    public function carrera(): BelongsTo
    {
        return $this->belongsTo(Carrera::class);
    }

    public function perfilTutor(): HasOne
    {
        return $this->hasOne(PerfilTutor::class);
    }

    public function materias(): BelongsToMany
    {
        return $this->belongsToMany(Materia::class, 'tutor_materias', 'tutor_id', 'materia_id');
    }

    public function disponibilidad(): HasMany
    {
        return $this->hasMany(Disponibilidad::class, 'tutor_id');
    }

    /** @return HasMany<Dispositivo, $this> */
    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class);
    }

    public function tutoriasComoEstudiante(): HasMany
    {
        return $this->hasMany(Tutoria::class, 'estudiante_id');
    }

    public function tutoriasComoTutor(): HasMany
    {
        return $this->hasMany(Tutoria::class, 'tutor_id');
    }
}
