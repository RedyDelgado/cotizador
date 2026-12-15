<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppPreferencesRequest;
use App\Http\Resources\AppAccountResource;
use App\Models\AppDevice;
use App\Models\AppFeed;
use App\Models\Subscriber;
use App\Support\Push;
use App\Support\Regions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lo que el suscriptor ve y cambia en la app (token con la habilidad "app"). */
class AccountController extends Controller
{
    public function show(Request $request): AppAccountResource
    {
        return new AppAccountResource($this->subscriber($request));
    }

    /** Guarda qué quiere recibir; si su servicio está vigente, el bot le arma un informe nuevo en minutos. */
    public function updatePreferences(AppPreferencesRequest $request): AppAccountResource
    {
        $subscriber = $this->subscriber($request);
        $subscriber->fill($request->toSubscriberData());
        if ($subscriber->isDirty() && $subscriber->isDeliverable()) {
            $subscriber->send_now = true;
        }
        $subscriber->save();

        return new AppAccountResource($subscriber);
    }

    /** Lo último que encontró el bot, solo de lo que eligió (la UNIQ, si la eligió). Sin servicio vigente no hay resultados. */
    public function feed(Request $request): JsonResponse
    {
        $subscriber = $this->subscriber($request);
        if (! $subscriber->isDeliverable()) {
            $message = $subscriber->paused
                ? 'Tu servicio está en pausa. Escríbenos para reanudarlo.'
                : 'Tu servicio no está vigente. Renueva tu suscripción para volver a recibir resultados.';

            return response()->json(['message' => $message, 'account' => new AppAccountResource($subscriber)], 402);
        }

        $subscriber->forceFill(['app_seen_at' => now()])->saveQuietly(); // para el módulo «Uso de la app» del panel
        $feed = $subscriber->appFeed;
        $wantsUniq = $subscriber->include_uniq;
        $keep = fn (array $items) => array_values(array_filter($items, fn ($item) => is_array($item) && ($wantsUniq || ! AppFeed::isUniq($item))));

        return response()->json([
            'generated_at' => $feed?->generated_at?->toIso8601String(),
            'purchases' => $feed && $subscriber->wants_purchases ? $keep($feed->purchases ?? []) : [],
            'jobs' => $feed && $subscriber->wants_jobs ? $keep($feed->jobs ?? []) : [],
            'pending' => (bool) $subscriber->send_now,
        ]);
    }

    /** El celular se registra para recibir avisos (token de Firebase); el mismo token pasa al último que entró. */
    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'in:android,ios'],
        ]);
        $subscriber = $this->subscriber($request);
        AppDevice::updateOrCreate(['token' => $data['token']], [
            'subscriber_id' => $subscriber->id, 'platform' => $data['platform'] ?? 'android', 'last_seen_at' => now(),
        ]);

        return response()->json(['ok' => true, 'push' => Push::enabled()]);
    }

    public function forgetDevice(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $this->subscriber($request)->devices()->where('token', $data['token'])->delete();

        return response()->json(['ok' => true]);
    }

    /** Departamentos y provincias del SEACE, para elegir regiones. */
    public function regions(): JsonResponse
    {
        return response()->json(['data' => Regions::forForm()]);
    }

    private function subscriber(Request $request): Subscriber
    {
        $subscriber = $request->user();
        abort_unless($subscriber instanceof Subscriber, 403);

        return $subscriber;
    }
}
