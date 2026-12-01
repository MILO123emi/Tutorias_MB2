<?php

namespace App\Services;

use App\Models\User;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushService
{
    /** @param array<string, string> $data */
    public function enviar(User $user, string $titulo, string $mensaje, array $data): void
    {
        try {
            $projectId = config('services.fcm.project_id');
            $credentialsPath = config('services.fcm.credentials');
            if (! $projectId || ! $credentialsPath || ! is_file($credentialsPath)) {
                Log::info('FCM sin configuración disponible.');

                return;
            }
            $dispositivos = $user->dispositivos;
            if ($dispositivos->isEmpty()) {
                Log::info('Usuario sin dispositivos FCM.');

                return;
            }
            $token = Cache::remember('fcm_access_token', now()->addMinutes(50), function () use ($credentialsPath) {
                $contents = file_get_contents($credentialsPath);
                if ($contents === false) {
                    throw new \RuntimeException('No se pudo leer la cuenta de servicio FCM.');
                }
                $json = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
                $credentials = new ServiceAccountCredentials(['https://www.googleapis.com/auth/firebase.messaging'], $json);
                $access = $credentials->fetchAuthToken();
                if (empty($access['access_token'])) {
                    throw new \RuntimeException('No se obtuvo el token OAuth de FCM.');
                }

                return $access['access_token'];
            });
            $payload = array_map(static fn (string $value) => $value, $data);
            $payload['titulo'] = $titulo;
            $payload['mensaje'] = $mensaje;

            foreach ($dispositivos as $dispositivo) {
                $response = Http::timeout(5)->withToken($token)->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $dispositivo->fcm_token,
                        'notification' => ['title' => $titulo, 'body' => $mensaje],
                        'data' => $payload,
                        'android' => ['priority' => 'high'],
                    ],
                ]);
                if ($response->status() === 404 || $this->tokenInvalido($response->json())) {
                    $dispositivo->delete();
                } elseif ($response->failed()) {
                    Log::warning('FCM rechazó el envío.', ['status' => $response->status()]);
                }
            }
        } catch (Throwable $exception) {
            Log::warning('No se pudo enviar la notificación FCM.', ['error' => $exception->getMessage()]);
        }
    }

    /** @param array<string, mixed>|null $body */
    private function tokenInvalido(?array $body): bool
    {
        $error = data_get($body, 'error');
        $details = json_encode(data_get($error, 'details', []));

        return str_contains((string) $details, 'UNREGISTERED') || str_contains((string) $details, 'INVALID_ARGUMENT');
    }
}
