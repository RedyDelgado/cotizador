@extends('layouts.app')
@section('title', 'Uso de la app')
@section('wide', '1')

@section('header', 'Uso de la app')
@section('subheader', 'Quién entra a la app, quién recibe avisos en su celular y qué es lo más buscado.')

@section('content')
    @unless ($push)
        <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <b>Los avisos push están apagados:</b> falta la clave de Firebase en el servidor (<code class="rounded bg-white/70 px-1">FCM_CREDENTIALS</code>).
            La app igual revisa sola cada cierto tiempo.
        </div>
    @endunless

    <section class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Resumen">
        <x-kpi label="Usan la app" icon="phone" :value="$stats['users']" tone="good" hint="entraron alguna vez" />
        <x-kpi label="Esta semana" icon="activity" :value="$stats['week']" tone="default" hint="abrieron la app en 7 días" />
        <x-kpi label="Celulares con avisos" icon="bell" :value="$stats['devices']" tone="muted" />
        <x-kpi label="Siguen la UNIQ" icon="school" :value="$stats['uniq']" tone="muted" hint="entre los vigentes" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        <x-card class="min-w-0 self-start overflow-hidden !p-0">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Suscriptores</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="panel-table w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr>
                            <th>Suscriptor</th>
                            <th>Última vez en la app</th>
                            <th>Celulares</th>
                            <th>Recibe</th>
                            <th>En la app ahora</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($subscribers as $s)
                            <tr>
                                <td>
                                    <a href="{{ route('subscribers.edit', $s) }}" class="font-medium text-slate-900 hover:text-marca-700">{{ $s->name }}</a>
                                    @if ($s->unlimited) <x-badge tone="amber">Sin límites</x-badge> @endif
                                </td>
                                <td class="text-slate-600">{{ $s->app_seen_at?->diffForHumans() ?? '—' }}</td>
                                <td class="text-slate-600">{{ $s->devices_count ?: '—' }}</td>
                                <td class="text-slate-600">
                                    {{ collect([$s->wants_purchases ? 'Compras' : null, $s->include_uniq ? 'UNIQ' : null, $s->wants_jobs ? 'Empleos' : null])->filter()->join(' · ') ?: '—' }}
                                </td>
                                <td class="text-slate-600">
                                    @if ($s->appFeed)
                                        {{ count($s->appFeed->purchases ?? []) }} compras · {{ count($s->appFeed->jobs ?? []) }} empleos
                                        <span class="text-xs text-slate-500">({{ $s->appFeed->generated_at?->diffForHumans() }})</span>
                                    @else — @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="space-y-4">
            <x-card title="Palabras clave más seguidas">
                <x-bar-list :items="$keywords" />
            </x-card>
            <x-card title="Regiones más seguidas">
                <x-bar-list :items="$regions" color="#0EA5E9" />
            </x-card>
            <x-card title="Empleos más buscados">
                <x-bar-list :items="$jobKeywords" color="#10B981" />
            </x-card>
        </div>
    </div>
@endsection
