<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Lo último que el bot encontró para un suscriptor, tal como lo muestra la app móvil. */
class AppFeed extends Model
{
    protected $fillable = ['subscriber_id', 'generated_at', 'purchases', 'jobs'];

    protected function casts(): array
    {
        return ['generated_at' => 'datetime', 'purchases' => 'array', 'jobs' => 'array'];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /** La app nunca muestra cotizaciones de la UNIQ: ni las del portal de la UNIQ ni sus procesos en el SEACE. */
    public static function isUniq(array $item): bool
    {
        $source = Str::upper(Str::ascii((string) ($item['fuente'] ?? '')));
        $entity = Str::upper(Str::ascii((string) ($item['entidad'] ?? '')));

        return $source === 'UNIQ' || str_contains($entity, 'INTERCULTURAL DE QUILLABAMBA') || preg_match('/\bUNIQ\b/', $entity) === 1;
    }
}
