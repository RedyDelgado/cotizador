<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Comprueba con Google un ID token de «Ingresar con Google» y devuelve el correo verificado. */
class GoogleIdToken
{
    /**
     * @return string|null el correo (en minúsculas) si el token es válido y de uno de nuestros clientes OAuth
     *
     * @throws RuntimeException si Google no responde
     */
    public static function email(string $idToken): ?string
    {
        $clientIds = config('panel.app.google_client_ids');
        if (! $clientIds) {
            return null;
        }
        try {
            $info = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        } catch (Throwable $e) {
            throw new RuntimeException('Google no respondió.', 0, $e);
        }
        $claims = $info->json() ?? [];
        $valid = $info->ok() && in_array($claims['aud'] ?? null, $clientIds, true)
            && in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) && (int) ($claims['exp'] ?? 0) > time();

        return $valid && ! empty($claims['email']) ? mb_strtolower($claims['email']) : null;
    }
}
