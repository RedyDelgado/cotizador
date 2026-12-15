<?php

namespace App\Http\Resources;

use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La cuenta tal como la ve el suscriptor en la app: su vigencia y lo que eligió recibir.
 * No incluye la UNIQ: la app no la ofrece.
 *
 * @mixin Subscriber
 */
class AppAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'emails' => $this->emails,
            'paid_until' => $this->paid_until?->toDateString(),
            'days_left' => $this->daysLeft(),
            'status' => match (true) {
                $this->paused => 'paused',
                default => $this->billingStatus(), // none, expired, expiring, ok
            },
            'active' => $this->isDeliverable(),
            'price' => config('panel.price'),
            'days_per_payment' => config('panel.days'),
            'currency' => config('panel.currency'),
            'telegram_linked' => (bool) $this->telegram_chat_id,
            'preferences' => [
                'purchases' => [
                    'enabled' => $this->wants_purchases,
                    'keywords' => $this->keywords ?? [],
                    'regions' => $this->regions ?? [],
                    'entities' => $this->entities ?? [],
                ],
                'jobs' => [
                    'enabled' => $this->wants_jobs,
                    'keywords' => $this->job_keywords ?? [],
                    'regions' => $this->job_regions ?? [],
                    'min_salary' => $this->job_min_salary,
                ],
            ],
        ];
    }
}
