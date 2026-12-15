<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BotProfileResource;
use App\Models\AppFeed;
use App\Models\Delivery;
use App\Models\Subscriber;
use App\Support\Push;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Lo que usa el bot de Python (token con la habilidad "bot"). */
class BotController extends Controller
{
    /** Suscriptores con servicio vigente (no pausados y con el pago al día), con las claves de perfiles.ini. Al vencer dejan de salir. */
    public function profiles(Request $request): AnonymousResourceCollection
    {
        $query = Subscriber::deliverable()->orderBy('name');
        if ($request->boolean('pending')) { // solo a quienes hay que enviarles ya (primer pago, reactivación, «Enviar ahora»)
            $query->where('send_now', true);
        }

        return BotProfileResource::collection($query->get());
    }

    /** El bot avisa que ya envió el informe de ese suscriptor (se ve en el panel como "último envío"). */
    public function sent(Request $request): JsonResponse
    {
        $data = $request->validate(['nombre' => ['required', 'string', 'max:60']]);
        $updated = Subscriber::where('name', $data['nombre'])->update(['last_sent_at' => now(), 'send_now' => false]);

        return response()->json(['updated' => $updated], $updated ? 200 : 404);
    }

    /** El bot informa cómo le fue con un suscriptor (módulo «Envíos»); si el correo salió, también su «último envío». */
    public function delivery(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            'clave' => ['nullable', 'string', 'max:60'],
            'tipo' => ['required', Rule::in(array_keys(Delivery::KINDS))],
            'correo' => ['required', Rule::in(['enviado', 'error'])],
            'telegram' => ['required', Rule::in(['enviado', 'error', 'sin_vincular', 'omitido'])],
            'detalle' => ['nullable', 'string', 'max:500'],
        ]);
        $subscriber = Subscriber::where('state_key', $data['clave'] ?? $data['nombre'])->first()
            ?? Subscriber::where('name', $data['nombre'])->first();

        $delivery = Delivery::create([
            'subscriber_id' => $subscriber?->id,
            'subscriber_name' => $subscriber->name ?? $data['nombre'],
            'run_date' => today(),
            'kind' => $data['tipo'],
            'email_status' => $data['correo'],
            'telegram_status' => $data['telegram'],
            'detail' => $data['detalle'] ?? null,
        ]);
        if ($subscriber && $delivery->succeeded()) {
            $subscriber->update(['last_sent_at' => now(), 'send_now' => false]);
        }

        return response()->json(['id' => $delivery->id], 201);
    }

    /** El bot deja lo que encontró para un suscriptor y la app móvil lo muestra; lo nuevo se le avisa al celular (push). */
    public function feed(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            'clave' => ['nullable', 'string', 'max:60'],
            'generado' => ['nullable', 'date'],
            'compras' => ['present', 'array', 'max:3000'],
            'compras.*' => ['array'],
            'empleos' => ['present', 'array', 'max:3000'],
            'empleos.*' => ['array'],
        ]);
        $subscriber = Subscriber::where('state_key', $data['clave'] ?? $data['nombre'])->first()
            ?? Subscriber::where('name', $data['nombre'])->first();
        if (! $subscriber) {
            return response()->json(['message' => 'Suscriptor no encontrado'], 404);
        }
        // la UNIQ solo para quien la eligió
        $wantsUniq = $subscriber->include_uniq && $subscriber->wants_purchases;
        $keep = fn (array $items) => array_values(array_filter($items, fn (array $item) => $wantsUniq || ! AppFeed::isUniq($item)));
        $purchases = $keep($data['compras']);
        $jobs = $keep($data['empleos']);
        $feed = AppFeed::firstOrNew(['subscriber_id' => $subscriber->id]);
        $notified = $feed->notified ?? [];
        // se avisa lo marcado como nuevo que todavía no se avisó (cada ítem una sola vez)
        $fresh = array_values(array_filter([...$purchases, ...$jobs],
            fn (array $item) => ! empty($item['nuevo']) && isset($item['id']) && ! in_array($item['id'], $notified, true)));
        $feed->fill([
            'generated_at' => $data['generado'] ?? now(),
            'purchases' => $purchases,
            'jobs' => $jobs,
            // se recuerda lo visible ahora más lo ya avisado (acotado) para no repetir si algo sale y vuelve
            'notified' => array_slice(array_values(array_unique([...array_column([...$purchases, ...$jobs], 'id'), ...$notified])), 0, 5000),
        ])->save();

        $pushed = 0;
        if ($fresh && $subscriber->isDeliverable()) {
            $pushed = Push::toSubscriber($subscriber, ...self::pushText($fresh));
        }

        return response()->json(['ok' => true, 'nuevos' => count($fresh), 'avisados' => $pushed]);
    }

    /**
     * Título, texto y datos del aviso: «3 oportunidades nuevas» y el primer título.
     *
     * @return array{0: string, 1: string, 2: array<string, string>}
     */
    private static function pushText(array $fresh): array
    {
        $jobs = count(array_filter($fresh, fn (array $i) => array_key_exists('sueldo', $i)));
        $buys = count($fresh) - $jobs;
        $parts = array_filter([
            $buys ? $buys.($buys === 1 ? ' oportunidad nueva' : ' oportunidades nuevas') : null,
            $jobs ? $jobs.($jobs === 1 ? ' oferta de empleo nueva' : ' ofertas de empleo nuevas') : null,
        ]);
        $first = $fresh[0];
        $body = Str::limit(Str::ucfirst(Str::lower((string) ($first['titulo'] ?? ''))), 110);
        if (count($fresh) > 1) {
            $body .= ' y '.(count($fresh) - 1).' más';
        }

        return [implode(' y ', $parts), $body, ['tipo' => 'novedades', 'id' => (string) ($first['id'] ?? '')]];
    }

    /**
     * La descarga compartida: el recolector (en una PC del Perú, porque el SEACE y SERVIR bloquean al VPS) sube lo
     * que bajó de las fuentes y el bot del VPS lo usa para armar los informes. Es un JSON comprimido con gzip.
     */
    public function storeSnapshot(Request $request): JsonResponse
    {
        $body = $request->getContent();
        $max = (int) config('panel.bot.snapshot_max_mb') * 1024 * 1024;
        if (! str_starts_with($body, "\x1f\x8b") || strlen($body) > $max) {
            return response()->json(['message' => 'Se espera un JSON comprimido con gzip de hasta '.config('panel.bot.snapshot_max_mb').' MB.'], 422);
        }
        $path = config('panel.bot.snapshot_path');
        @mkdir(dirname($path), 0775, true);
        file_put_contents($path.'.tmp', $body, LOCK_EX);
        rename($path.'.tmp', $path);

        return response()->json(['ok' => true, 'bytes' => strlen($body)], 201);
    }

    public function snapshot(): BinaryFileResponse|JsonResponse
    {
        $path = config('panel.bot.snapshot_path');
        if (! is_file($path)) {
            return response()->json(['message' => 'Todavía no hay una descarga.'], 404);
        }

        return response()->file($path, ['Content-Type' => 'application/gzip']);
    }
}
