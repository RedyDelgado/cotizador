<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Código de 6 dígitos que llega por correo para entrar a la app (se guarda cifrado y vence en minutos). */
class AppLoginCode extends Model
{
    public const MAX_ATTEMPTS = 5;

    protected $fillable = ['subscriber_id', 'email', 'code_hash', 'attempts', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'attempts' => 'integer'];
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class);
    }
}
