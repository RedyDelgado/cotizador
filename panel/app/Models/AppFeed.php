<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Lo último que el bot encontró para un suscriptor, tal como lo muestra la app móvil. */
class AppFeed extends Model
{
    protected $fillable = ['subscriber_id', 'generated_at', 'purchases', 'jobs', 'notified'];

    protected function casts(): array
    {
        return ['generated_at' => 'datetime', 'purchases' => 'array', 'jobs' => 'array', 'notified' => 'array'];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }

    /** Cotizaciones de la UNIQ (las de su portal y sus procesos en el SEACE): la app solo las muestra a quien las eligió. */
    public static function isUniq(array $item): bool
    {
        $source = Str::upper(Str::ascii((string) ($item['fuente'] ?? '')));
        $entity = Str::upper(Str::ascii((string) ($item['entidad'] ?? '')));

        return $source === 'UNIQ' || str_contains($entity, 'INTERCULTURAL DE QUILLABAMBA') || preg_match('/\bUNIQ\b/', $entity) === 1;
    }
}
