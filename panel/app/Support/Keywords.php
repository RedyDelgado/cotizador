<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Palabras clave tal como las escribe el usuario -> forma limpia (la misma regla que seace.limpiar_frase del bot). */
class Keywords
{
    /**
     * Comillas tipográficas, sueltas o vacías y espacios de más fuera; si toda la frase va entre comillas y tiene más
     * de una palabra, queda como frase exacta. 'ingeniero de sistemas ""' -> 'ingeniero de sistemas', '""' -> ''.
     */
    public static function clean(string $text): string
    {
        $text = str_replace(['“', '”', '„', '‟', '«', '»', '″', "''"], '"', $text);
        $text = trim(preg_replace('/\s+/u', ' ', str_replace(',', ' ', $text)));
        $exact = mb_strlen($text) > 1 && str_starts_with($text, '"') && str_ends_with($text, '"');
        $text = trim(preg_replace('/\s+/u', ' ', str_replace('"', ' ', $text)));
        if (! preg_match('/[\p{L}\p{N}]/u', $text)) {
            return '';
        }

        return $exact && str_contains($text, ' ') ? '"'.$text.'"' : $text;
    }

    /**
     * Limpia la lista y quita repetidas sin mirar tildes ni mayúsculas: «académico» y «ACADEMICO» son la misma.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, mixed>
     */
    public static function cleanList(array $items): array
    {
        $seen = [];
        $result = [];
        foreach ($items as $item) {
            if (! is_string($item)) {
                $result[] = $item; // lo que no es texto lo rechaza la validación

                continue;
            }
            $item = self::clean($item);
            $key = mb_strtolower(Str::ascii(trim($item, '"')));
            if ($item !== '' && ! isset($seen[$key])) {
                $seen[$key] = true;
                $result[] = $item;
            }
        }

        return $result;
    }
}
