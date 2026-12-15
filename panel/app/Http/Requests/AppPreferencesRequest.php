<?php

namespace App\Http\Requests;

use App\Rules\ValidRegion;
use App\Support\Regions;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/** Lo que el suscriptor elige recibir desde la app: compras públicas, empleos o ambos. La UNIQ no se ofrece. */
class AppPreferencesRequest extends FormRequest
{
    private const LISTS = ['purchases.keywords', 'purchases.regions', 'purchases.entities', 'jobs.keywords', 'jobs.regions'];

    public function authorize(): bool
    {
        return true; // la ruta exige el token de la app
    }

    protected function prepareForValidation(): void
    {
        $data = $this->all();
        foreach (self::LISTS as $field) {
            $value = data_get($data, $field);
            if ($value === null) {
                continue;
            }
            $items = is_array($value) ? $value : preg_split('/[\r\n,]+/', (string) $value);
            $items = array_map(fn ($i) => is_string($i) ? trim(preg_replace('/\s+/', ' ', str_replace(',', ' ', $i))) : $i, $items);
            $items = array_values(array_unique(array_filter($items, fn ($i) => $i !== '' && $i !== null)));
            if (str_ends_with($field, 'regions')) {
                $items = array_map(fn ($r) => is_string($r) ? (Regions::canonical($r) ?? $r) : $r, $items);
            }
            data_set($data, $field, $items);
        }
        if (data_get($data, 'jobs.min_salary') === '') {
            data_set($data, 'jobs.min_salary', null);
        }
        $this->replace($data);
    }

    public function rules(): array
    {
        $words = ['nullable', 'array', 'max:60'];
        $word = ['string', 'max:80'];

        return [
            'purchases' => ['required', 'array'],
            'purchases.enabled' => ['required', 'boolean'],
            'purchases.keywords' => $words, 'purchases.keywords.*' => $word,
            'purchases.regions' => $words, 'purchases.regions.*' => [new ValidRegion],
            'purchases.entities' => $words, 'purchases.entities.*' => [...$word, function (string $attribute, mixed $value, \Closure $fail) {
                $entity = Str::upper(Str::ascii((string) $value));
                if (preg_match('/\bUNIQ\b/', $entity) || str_contains($entity, 'INTERCULTURAL DE QUILLABAMBA')) {
                    $fail('Las cotizaciones de la UNIQ no están disponibles en la app.');
                }
            }],
            'jobs' => ['required', 'array'],
            'jobs.enabled' => ['required', 'boolean'],
            'jobs.keywords' => $words, 'jobs.keywords.*' => $word,
            'jobs.regions' => $words, 'jobs.regions.*' => [new ValidRegion],
            'jobs.min_salary' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /** Cada parte encendida tiene que buscar algo, y al menos una tiene que estar encendida. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $purchases = $this->boolean('purchases.enabled');
            $jobs = $this->boolean('jobs.enabled');
            if (! $purchases && ! $jobs) {
                $validator->errors()->add('purchases.enabled', 'Elige qué quieres recibir: cotizaciones, empleos o ambos.');

                return;
            }
            if ($purchases && ! $this->filled('purchases.keywords') && ! $this->filled('purchases.regions') && ! $this->filled('purchases.entities')) {
                $validator->errors()->add('purchases.keywords', 'Para cotizaciones agrega al menos una palabra clave, región o entidad.');
            }
            if ($jobs && ! $this->filled('jobs.keywords') && ! $this->filled('jobs.regions') && ! $this->filled('jobs.min_salary')) {
                $validator->errors()->add('jobs.keywords', 'Para empleos agrega al menos una palabra del puesto, una región o un sueldo mínimo.');
            }
        }];
    }

    /** Los datos con los nombres de columna del suscriptor; lo que no se manda se conserva (p. ej. al apagar una parte). */
    public function toSubscriberData(): array
    {
        $map = [
            'purchases.keywords' => 'keywords', 'purchases.regions' => 'regions', 'purchases.entities' => 'entities',
            'jobs.keywords' => 'job_keywords', 'jobs.regions' => 'job_regions', 'jobs.min_salary' => 'job_min_salary',
        ];
        $data = ['wants_purchases' => $this->boolean('purchases.enabled'), 'wants_jobs' => $this->boolean('jobs.enabled')];
        foreach ($map as $input => $column) {
            if ($this->has($input)) {
                $data[$column] = $this->input($input);
            }
        }

        return $data;
    }
}
