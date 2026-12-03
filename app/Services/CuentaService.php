<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CuentaService
{
    public function __construct(private CodigoVerificacionService $codigos) {}

    public function reenviarRevision(User $user, array $datos): User
    {
        abort_unless($user->estado_cuenta === 'RECHAZADA', 409, 'Su cuenta no está rechazada.');

        return DB::transaction(function () use ($user, $datos) {
            if (isset($datos['foto']) && $datos['foto'] instanceof UploadedFile) {
                $datos['foto_url'] = Storage::disk('public')->url($datos['foto']->store('fotos', 'public'));
            }
            unset($datos['foto']);
            $user->forceFill($datos + ['estado_cuenta' => 'PENDIENTE', 'revision_solicitada_at' => now()])->save();
            app(BitacoraService::class)->registrar($user, 'CUENTA_SOLICITADA', 'users', $user->id, requiereAtencion: true);

            return $user->refresh();
        });
    }

    /**
     * Completa el registro: consume el registro_token (un solo uso), crea el usuario
     * ESTUDIANTE ya verificado y devuelve el usuario con un token de Sanctum.
     *
     * @param  array<string, mixed>  $datos
     * @return array{user: User, token: string}
     */
    public function completarRegistro(string $token, array $datos, string $dispositivo): array
    {
        try {
            $user = $this->crearEstudianteDesdeRegistro($token, $datos);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['numero_cuenta' => ['Este número de cuenta ya está registrado.']]);
        }

        return [
            'user' => $user,
            'token' => $user->createToken($dispositivo)->plainTextToken,
        ];
    }

    /**
     * Consume el registro_token (un solo uso) y crea el usuario ESTUDIANTE ya
     * verificado, dentro de una transacción. Lo comparten la API (que le agrega un
     * token de Sanctum) y la web (que inicia sesión por cookie).
     *
     * @param  array<string, mixed>  $datos
     */
    public function crearEstudianteDesdeRegistro(string $token, array $datos): User
    {
        try {
            return DB::transaction(function () use ($token, $datos) {
                $registro = $this->codigos->validarTokenRegistro($token, 'VERIFICAR_CORREO');

                // 'rol' y 'activo' no están en fillable: se asignan con forceFill a propósito.
                $user = new User;
                $user->forceFill([
                    'name' => $datos['name'],
                    'email' => $registro->correo,
                    'password' => $datos['password'],   // el cast 'hashed' del modelo la guarda con hash
                    'carrera_id' => $datos['carrera_id'],
                    'telefono' => $datos['telefono'],
                    'rol' => 'ESTUDIANTE',
                    'activo' => true,
                    'email_verified_at' => now(),       // la cuenta nace verificada
                    'campus_id' => $datos['campus_id'],
                    'numero_cuenta' => $datos['numero_cuenta'],
                    'estado_cuenta' => 'PENDIENTE',
                    'revision_solicitada_at' => now(),
                ])->save();
                if (($datos['foto'] ?? null) instanceof UploadedFile) {
                    $user->forceFill(['foto_url' => Storage::disk('public')->url($datos['foto']->store('fotos', 'public'))])->save();
                }
                app(BitacoraService::class)->registrar($user, 'CUENTA_SOLICITADA', 'users', $user->id, requiereAtencion: true);

                $this->codigos->consumirTokenRegistro($registro);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['numero_cuenta' => ['Este número de cuenta ya está registrado.']]);
        }
    }

    /**
     * Valida las credenciales y devuelve el usuario con un token de Sanctum.
     * Lanza 422 si no coinciden y 403 si la cuenta está suspendida.
     *
     * @return array{user: User, token: string}
     */
    public function login(string $email, string $password, string $dispositivo): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales no coinciden.'],
            ]);
        }

        if (! $user->activo) {
            abort(403, 'Su cuenta está suspendida. Comuníquese con Bienestar.');
        }

        return [
            'user' => $user,
            'token' => $user->createToken($dispositivo)->plainTextToken,
        ];
    }

    /**
     * Verifica el código de recuperación, cambia la contraseña y cierra todas las
     * sesiones de la app (borra los tokens de Sanctum).
     */
    public function restablecerPassword(string $correo, string $codigo, string $password): void
    {
        $this->codigos->verificarCodigo($correo, $codigo, 'RECUPERAR_PASS');

        $user = User::where('email', $correo)->first();

        if ($user) {
            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();
        }
    }
}
