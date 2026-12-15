<?php

namespace App\Http\Resources;

use App\Models\Subscriber;
use App\Services\Telegram;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * El suscriptor tal como lo lee el bot de Python: las mismas claves y el mismo texto que un bloque de perfiles.ini
 * (listas separadas por coma), así el bot las valida con las reglas de siempre.
 *
 * @mixin Subscriber
 */
class BotProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $join = fn (?array $list) => implode(',', $list ?? []);
        // Desde la app el suscriptor puede apagar las compras públicas o los empleos: lo apagado no se le busca.
        $purchases = $this->wants_purchases ?? true;
        $jobs = $this->wants_jobs ?? true;
        $entities = $purchases ? array_merge($this->include_uniq ? ['UNIQ'] : [], $this->entities ?? []) : [];
        // sin regiones de empleo el bot usa las de compras: si las compras están apagadas, se mandan aquí
        $jobRegions = $this->job_regions ?: ($purchases ? [] : ($this->regions ?? []));

        return array_filter([
            'nombre' => $this->name,
            'clave' => $this->state_key ?? $this->name,
            'nota' => $this->note,
            'correos' => implode(', ', $this->emails),
            'palabras_clave' => $purchases ? $join($this->keywords) : '',
            'entidades' => $join($entities),
            'regiones' => $purchases ? $join($this->regions) : '',
            'empleo_palabras' => $jobs ? $join($this->job_keywords) : '',
            'empleo_regiones' => $jobs ? $join($jobRegions) : '',
            'empleo_sueldo_min' => $jobs && $this->job_min_salary ? (string) $this->job_min_salary : '',
            'completo' => $this->full_report ? 'si' : 'no',
            'telegram' => $this->telegram_chat_id,
            // Sin Telegram vinculado: el informe lleva este enlace en la cabecera para vincularlo con un toque.
            // página pública para instalar la app de Android (APP_URL es la dirección pública: https://IP:8443)
            'app_enlace' => is_file(config('panel.app.apk_path')) ? rtrim(config('app.url'), '/').'/app' : null,
            'telegram_enlace' => $this->telegram_chat_id || ! $this->telegram_link_code ? null : app(Telegram::class)->linkFor($this->telegram_link_code),
            'vence' => $this->paid_until?->toDateString(),
        ], fn ($v) => $v !== null && $v !== '');
    }
}
