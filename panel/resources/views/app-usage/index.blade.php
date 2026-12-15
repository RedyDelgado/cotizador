@extends('layouts.app')
@section('title', 'Uso de la app')
@section('wide', '1')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-semibold text-marca-950">Uso de la app</h1>
        <p class="text-sm text-slate-500">Quién entra a la app, quién recibe avisos en su celular y qué es lo más buscado.</p>
    </div>

    @unless ($push)
        <div class="mb-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <b>Los avisos push están apagados:</b> falta la clave de Firebase en el servidor (<code class="rounded bg-white/70 px-1">FCM_CREDENTIALS</code>).
            La app igual revisa sola cada cierto tiempo.
        </div>
    @endunless

    <div class="grid gap-5 xl:grid-cols-[240px_minmax(0,1fr)_320px]">
        <aside class="grid grid-cols-2 content-start gap-3 md:grid-cols-4 xl:grid-cols-1" aria-label="Resumen">
            <x-kpi label="Usan la app" :value="$stats['users']" tone="good" hint="entraron alguna vez" />
            <x-kpi label="Esta semana" :value="$stats['week']" tone="default" hint="abrieron la app en 7 días" />
            <x-kpi label="Celulares con avisos" :value="$stats['devices']" tone="muted" />
            <x-kpi label="Siguen la UNIQ" :value="$stats['uniq']" tone="muted" hint="entre los vigentes" />
        </aside>

        <x-card class="!p-0">
            <div class="border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-semibold text-marca-950">Suscriptores</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-2 font-medium">Suscriptor</th>
                            <th class="px-4 py-2 font-medium">Última vez en la app</th>
                            <th class="px-4 py-2 font-medium">Celulares</th>
                            <th class="px-4 py-2 font-medium">Recibe</th>
                            <th class="px-4 py-2 font-medium">En la app ahora</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($subscribers as $s)
                            <tr>
                                <td class="px-4 py-2">
                                    <a href="{{ route('subscribers.edit', $s) }}" class="font-medium text-marca-800 hover:underline">{{ $s->name }}</a>
                                    @if ($s->unlimited) <x-badge tone="amber">Sin límites</x-badge> @endif
                                </td>
                                <td class="px-4 py-2 text-slate-600">{{ $s->app_seen_at?->diffForHumans() ?? '—' }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $s->devices_count ?: '—' }}</td>
                                <td class="px-4 py-2 text-slate-600">
                                    {{ collect([$s->wants_purchases ? 'Compras' : null, $s->include_uniq ? 'UNIQ' : null, $s->wants_jobs ? 'Empleos' : null])->filter()->join(' · ') ?: '—' }}
                                </td>
                                <td class="px-4 py-2 text-slate-600">
                                    @if ($s->appFeed)
                                        {{ count($s->appFeed->purchases ?? []) }} compras · {{ count($s->appFeed->jobs ?? []) }} empleos
                                        <span class="text-xs text-slate-400">({{ $s->appFeed->generated_at?->diffForHumans() }})</span>
                                    @else — @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="space-y-5">
            <x-card>
                <h2 class="mb-3 text-sm font-semibold text-marca-950">Palabras clave más seguidas</h2>
                <x-bar-list :items="$keywords" />
            </x-card>
            <x-card>
                <h2 class="mb-3 text-sm font-semibold text-marca-950">Regiones más seguidas</h2>
                <x-bar-list :items="$regions" color="#0EA5E9" />
            </x-card>
            <x-card>
                <h2 class="mb-3 text-sm font-semibold text-marca-950">Empleos más buscados</h2>
                <x-bar-list :items="$jobKeywords" color="#10B981" />
            </x-card>
        </div>
    </div>
@endsection
