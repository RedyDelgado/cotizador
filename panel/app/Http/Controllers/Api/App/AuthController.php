<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppAccountResource;
use App\Mail\AppLoginCodeMail;
use App\Models\AppLoginCode;
use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Ingreso a la app móvil con el correo con el que el suscriptor está registrado en el panel. */
class AuthController extends Controller
{
    private const NOT_REGISTERED = 'Ese correo no está registrado en NEOESTADO. Escríbenos para suscribirte.';

    /** Paso 1: le envía un código de 6 dígitos a su correo. */
    public function requestCode(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:120']]);
        $email = Str::lower(trim($data['email']));
        $subscriber = Subscriber::findByEmail($email);
        if (! $subscriber) {
            return response()->json(['message' => self::NOT_REGISTERED], 404);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutes = config('panel.app.code_minutes');
        AppLoginCode::where('email', $email)->delete(); // solo vale el último código pedido
        AppLoginCode::create([
            'subscriber_id' => $subscriber->id, 'email' => $email, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes($minutes),
        ]);
        try {
            Mail::to($email)->send(new AppLoginCodeMail($code, $minutes));
        } catch (Throwable $e) {
            Log::error('No se pudo enviar el código de la app', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'No pudimos enviarte el código ahora. Inténtalo en unos minutos.'], 503);
        }

        return response()->json(['message' => "Te enviamos un código a {$email}. Vence en {$minutes} minutos.", 'minutes' => $minutes]);
    }

    /** Paso 2: con el código correcto recibe su token de la app. */
    public function verifyCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:120'],
            'code' => ['required', 'digits:6'],
            'device' => ['nullable', 'string', 'max:60'],
        ]);
        $login = AppLoginCode::where('email', Str::lower(trim($data['email'])))->latest('id')->first();
        if (! $login || $login->expires_at->isPast() || $login->attempts >= AppLoginCode::MAX_ATTEMPTS) {
            $login?->delete();

            return response()->json(['message' => 'El código venció. Pide uno nuevo.'], 422);
        }
        if (! Hash::check($data['code'], $login->code_hash)) {
            $login->increment('attempts');

            return response()->json(['message' => 'El código no es correcto.'], 422);
        }
        $subscriber = $login->subscriber;
        $login->delete();

        return $this->issueToken($subscriber, $data['device'] ?? null);
    }

    /** Ingreso con Google: la app manda el ID token de Google Sign-In y aquí se comprueba con Google. */
    public function google(Request $request): JsonResponse
    {
        $data = $request->validate(['id_token' => ['required', 'string', 'max:4096'], 'device' => ['nullable', 'string', 'max:60']]);
        $clientIds = config('panel.app.google_client_ids');
        if (! $clientIds) {
            return response()->json(['message' => 'El ingreso con Google aún no está activado. Entra con el código por correo.'], 503);
        }
        try {
            $info = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $data['id_token']]);
        } catch (Throwable) {
            return response()->json(['message' => 'Google no respondió. Inténtalo de nuevo.'], 503);
        }
        $claims = $info->json() ?? [];
        $valid = $info->ok() && in_array($claims['aud'] ?? null, $clientIds, true)
            && in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) && (int) ($claims['exp'] ?? 0) > time();
        if (! $valid || empty($claims['email'])) {
            return response()->json(['message' => 'No se pudo comprobar tu cuenta de Google.'], 401);
        }
        $subscriber = Subscriber::findByEmail($claims['email']);
        if (! $subscriber) {
            return response()->json(['message' => self::NOT_REGISTERED], 404);
        }

        return $this->issueToken($subscriber, $data['device'] ?? null);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }

    private function issueToken(Subscriber $subscriber, ?string $device): JsonResponse
    {
        $token = $subscriber->createToken($device ?: 'app', ['app'])->plainTextToken;

        return response()->json(['token' => $token, 'account' => new AppAccountResource($subscriber)]);
    }
}
