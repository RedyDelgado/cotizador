<?php

namespace App\Support;

use App\Models\AppDevice;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Avisos push con Firebase Cloud Messaging (API HTTP v1), como los de WhatsApp: llegan aunque la app esté cerrada.
 * Usa la clave de una cuenta de servicio (JSON) que vive solo en el servidor: FCM_CREDENTIALS apunta al archivo.
 * Sin ese archivo no se envía nada (la app igual revisa sola cada cierto tiempo).
 */
class Push
{
    public const CHANNEL = 'novedades';

    public static function enabled(): bool
    {
        return self::credentials() !== null;
    }

    /** Avisa a todos los celulares del suscriptor; quita los que Firebase ya no reconoce. Devuelve cuántos recibieron. */
    public static function toSubscriber(Subscriber $subscriber, string $title, string $body, array $data = []): int
    {
        $credentials = self::credentials();
        if (! $credentials) {
            return 0;
        }
        $sent = 0;
        foreach ($subscriber->devices as $device) {
            $sent += self::send($credentials, $device, $title, $body, $data) ? 1 : 0;
        }

        return $sent;
    }

    private static function send(array $credentials, AppDevice $device, string $title, string $body, array $data): bool
    {
        try {
            $response = Http::withToken(self::accessToken($credentials))->timeout(15)
                ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", ['message' => [
                    'token' => $device->token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => array_map('strval', $data),
                    'android' => ['priority' => 'high', 'notification' => [
                        'channel_id' => self::CHANNEL, 'sound' => 'default', 'tag' => 'novedades',
                        'notification_priority' => 'PRIORITY_HIGH', 'default_vibrate_timings' => true,
                    ]],
                    'apns' => ['payload' => ['aps' => ['sound' => 'default']]],
                ]]);
        } catch (\Throwable $e) {
            Log::warning('Push: no se pudo enviar', ['error' => $e->getMessage()]);

            return false;
        }
        if ($response->successful()) {
            return true;
        }
        $code = $response->json('error.details.0.errorCode') ?? $response->json('error.status');
        if (in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'], true) || $response->status() === 404) {
            $device->delete(); // la app se desinstaló o el token cambió
        } else {
            Log::warning('Push: Firebase respondió con error', ['status' => $response->status(), 'code' => $code]);
        }

        return false;
    }

    /** Token OAuth de la cuenta de servicio (JWT firmado con su clave privada), guardado 50 minutos. */
    private static function accessToken(array $credentials): string
    {
        return Cache::remember('fcm-access-token', now()->addMinutes(50), function () use ($credentials) {
            $now = time();
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode([
                'iss' => $credentials['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
            ]));
            openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

            return Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$b64($signature),
            ])->throw()->json('access_token');
        });
    }

    private static function credentials(): ?array
    {
        $path = config('panel.fcm.credentials');
        if (! $path || ! is_readable($path)) {
            return null;
        }
        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json) && isset($json['project_id'], $json['client_email'], $json['private_key']) ? $json : null;
    }
}
