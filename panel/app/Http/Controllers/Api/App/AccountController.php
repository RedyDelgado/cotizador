<?php

namespace App\Http\Controllers\Api\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\AppPreferencesRequest;
use App\Http\Resources\AppAccountResource;
use App\Models\AppFeed;
use App\Models\Subscriber;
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

    /** Lo último que encontró el bot, solo de lo que eligió y nunca de la UNIQ. Sin servicio vigente no hay resultados. */
    public function feed(Request $request): JsonResponse
    {
        $subscriber = $this->subscriber($request);
        if (! $subscriber->isDeliverable()) {
            $message = $subscriber->paused
                ? 'Tu servicio está en pausa. Escríbenos para reanudarlo.'
                : 'Tu servicio no está vigente. Renueva tu suscripción para volver a recibir resultados.';

            return response()->json(['message' => $message, 'account' => new AppAccountResource($subscriber)], 402);
        }

        $feed = $subscriber->appFeed;
        $keep = fn (array $items) => array_values(array_filter($items, fn ($item) => is_array($item) && ! AppFeed::isUniq($item)));

        return response()->json([
            'generated_at' => $feed?->generated_at?->toIso8601String(),
            'purchases' => $feed && $subscriber->wants_purchases ? $keep($feed->purchases ?? []) : [],
            'jobs' => $feed && $subscriber->wants_jobs ? $keep($feed->jobs ?? []) : [],
            'pending' => (bool) $subscriber->send_now,
        ]);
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
