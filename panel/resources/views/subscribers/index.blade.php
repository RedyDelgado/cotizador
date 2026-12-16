@extends('layouts.app')
@section('wide', '1')
@section('header', 'Suscriptores')
@section('subheader', 'Quién recibe qué, hasta cuándo pagó y qué sigue cada uno.')

@php
    $k = $stats['kpis'];
    $money = config('panel.currency');
    $filters = ['' => 'Todos', 'vigentes' => 'Vigentes', 'por-vencer' => 'Por vencer', 'vencidos' => 'Vencidos', 'sin-pago' => 'Sin pago', 'pausados' => 'En pausa'];
    $avatarColors = ['bg-marca-100 text-marca-800', 'bg-sky-100 text-sky-800', 'bg-emerald-100 text-emerald-800', 'bg-amber-100 text-amber-800', 'bg-rose-100 text-rose-800', 'bg-indigo-100 text-indigo-800'];
@endphp

@section('actions')
    <a href="{{ route('subscribers.create') }}" class="btn btn-primary"><x-icon name="plus" /> Nuevo suscriptor</a>
@endsection

@section('content')
    {{-- Indicadores --}}
    <section class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-6" aria-label="Indicadores">
        <x-kpi label="Suscriptores" icon="users" :value="$k['total']" :hint="$k['paused'].' en pausa'" />
        <x-kpi label="Con servicio vigente" icon="check" tone="good" :value="$k['paying']" :hint="$k['total'] ? round($k['paying'] / $k['total'] * 100).'% del total' : null" :href="route('subscribers.index', ['estado' => 'vigentes'])" />
        <x-kpi label="Por vencer" icon="clock" tone="warn" :value="$k['expiring']" :hint="'en '.config('panel.expiring_days').' días o menos'" :href="route('subscribers.index', ['estado' => 'por-vencer'])" />
        <x-kpi label="Vencidos o sin pago" icon="x-circle" tone="bad" :value="$k['overdue']" hint="no reciben informes" :href="route('subscribers.index', ['estado' => 'vencidos'])" />
        <x-kpi label="Cobrado este mes" icon="coins" :value="$money.' '.number_format($k['income'], 2)" :trend="$k['income_trend']" hint="frente al mes anterior" />
        <x-kpi label="Con Telegram" icon="message" tone="muted" :value="$k['telegram']" :hint="$k['telegram_pct'].'% vinculado'" />
    </section>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        {{-- Registros --}}
        <section class="min-w-0 self-start overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs" aria-label="Lista de suscriptores">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                <nav class="-mx-1 flex gap-1 overflow-x-auto px-1 [scrollbar-width:none]" aria-label="Filtrar por estado">
                    @foreach ($filters as $value => $label)
                        @php $activo = $status === (string) $value; @endphp
                        <a href="{{ route('subscribers.index', array_filter(['estado' => $value, 'q' => $q])) }}" @if ($activo) aria-current="true" @endif
                           @class(['flex h-8 flex-none items-center rounded-lg px-3 text-[13px] font-medium transition',
                                   'bg-slate-900 text-white' => $activo,
                                   'text-slate-600 hover:bg-slate-100' => ! $activo])>{{ $label }}</a>
                    @endforeach
                </nav>
                <form method="GET" class="relative w-full lg:max-w-xs" role="search">
                    @if ($status !== '') <input type="hidden" name="estado" value="{{ $status }}"> @endif
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="q" value="{{ $q }}" placeholder="Buscar nombre, correo, región, palabra o entidad" aria-label="Buscar"
                           class="field h-9 pl-9">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="panel-table w-full min-w-[820px] text-left text-sm">
                    <thead>
                        <tr>
                            <th>Suscriptor</th>
                            <th>Servicio</th>
                            <th>Sigue</th>
                            <th>Último envío</th>
                            <th class="text-right"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subscribers as $s)
                            @php
                                $billing = $s->billingStatus();
                                $left = $s->daysLeft();
                            @endphp
                            <tr @class(['transition hover:bg-slate-50/70', 'opacity-60' => $s->paused])>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 flex-none items-center justify-center rounded-full text-xs font-semibold {{ $avatarColors[crc32($s->name) % count($avatarColors)] }}">{{ mb_strtoupper(mb_substr($s->name, 0, 2)) }}</div>
                                        <div class="min-w-0">
                                            <a href="{{ route('subscribers.edit', $s) }}" class="block truncate font-medium text-slate-900 hover:text-marca-700">{{ $s->name }}</a>
                                            <div class="flex items-center gap-1.5 truncate text-xs text-slate-500">
                                                {{ count($s->emails) === 1 ? $s->emails[0] : count($s->emails).' correos' }}
                                                @if ($s->telegram_chat_id) <span class="inline-flex items-center gap-0.5 text-sky-700"><x-icon name="message" class="h-3 w-3" /> Telegram</span> @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($s->paused) <x-badge tone="amber" :dot="false"><x-icon name="pause" class="h-3 w-3" /> En pausa</x-badge>
                                    @elseif ($billing === 'none') <x-badge>Sin pagos</x-badge>
                                    @elseif ($billing === 'expired') <x-badge tone="red">Venció {{ $s->paid_until->format('d/m') }}</x-badge>
                                    @else <x-badge :tone="$billing === 'ok' ? 'green' : 'amber'">{{ $left === 0 ? 'Último día' : "Quedan $left d" }}</x-badge>
                                    @endif
                                    @if ($s->paid_until)<div class="tabular mt-1 text-xs text-slate-500">hasta {{ $s->paid_until->format('d/m/Y') }}</div>@endif
                                </td>
                                <td>
                                    <div class="flex max-w-[320px] flex-wrap gap-1">
                                        @foreach (array_filter([
                                            count($s->regions ?? []) ? count($s->regions).' reg.' : null,
                                            count($s->keywords ?? []) ? count($s->keywords).' palabras' : null,
                                            count($s->entities ?? []) ? count($s->entities).' entid.' : null,
                                        ]) as $chip)
                                            <x-badge>{{ $chip }}</x-badge>
                                        @endforeach
                                        @if ($s->include_uniq) <x-badge tone="violet">UNIQ</x-badge> @endif
                                        @if ($s->hasJobs()) <x-badge tone="violet">{{ 'Empleos'.($s->job_min_salary ? ' ≥ '.number_format($s->job_min_salary) : '') }}</x-badge> @endif
                                    </div>
                                </td>
                                <td class="tabular whitespace-nowrap text-[13px] text-slate-600">{{ $s->last_sent_at ? $s->last_sent_at->translatedFormat('j M, H:i') : 'Aún sin envíos' }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('subscribers.payments.index', $s) }}" class="btn btn-secondary btn-sm"><x-icon name="wallet" class="h-3.5 w-3.5" /> Cobros</a>
                                        <a href="{{ route('subscribers.edit', $s) }}" class="btn btn-ghost btn-sm">Editar</a>
                                        <x-dropdown>
                                            <a href="{{ route('subscribers.create', ['from' => $s->id]) }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-100">Duplicar</a>
                                            <form method="POST" action="{{ route('subscribers.send-now', $s) }}">@csrf
                                                <button class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100">Enviar informe ahora</button>
                                            </form>
                                            <form method="POST" action="{{ route('subscribers.toggle', $s) }}">@csrf @method('PATCH')
                                                <button class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-slate-100">{{ $s->paused ? 'Reanudar' : 'Pausar' }}</button>
                                            </form>
                                            <div class="my-1 border-t border-slate-100"></div>
                                            <form method="POST" action="{{ route('subscribers.destroy', $s) }}" onsubmit="return confirm('¿Eliminar a {{ addslashes($s->name) }}? Dejará de recibir informes.')">@csrf @method('DELETE')
                                                <button class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50">Eliminar</button>
                                            </form>
                                        </x-dropdown>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="!py-16 text-center text-slate-500">
                                    <x-icon name="users" class="mx-auto mb-3 h-8 w-8 text-slate-300" />
                                    @if ($q !== '' || $status !== '') Nada coincide con el filtro.
                                    @else <b class="block font-semibold text-slate-800">Aún no hay suscriptores</b> Crea el primero: sus correos, regiones y palabras clave.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$subscribers" class="border-t border-slate-200 px-5 py-3" />
        </section>

        {{-- Gráficos --}}
        <aside class="grid content-start gap-4 md:grid-cols-2 xl:grid-cols-1" aria-label="Gráficos">
            <x-card title="Estado de las suscripciones" subtitle="Cuántos reciben informes hoy">
                <x-donut-chart :segments="$stats['status']" :center="$k['total']" caption="Suscriptores por estado" />
            </x-card>

            <x-card title="Ingresos por mes" subtitle="Últimos 6 meses">
                <x-column-chart :items="$stats['income']" :prefix="$money.' '" />
            </x-card>

            <x-card title="Próximos vencimientos" subtitle="A quién cobrar primero">
                @forelse ($stats['expiring'] as $s)
                    <a href="{{ route('subscribers.payments.index', $s) }}" class="-mx-2 flex items-center justify-between gap-2 rounded-lg px-2 py-2 text-sm hover:bg-slate-50">
                        <span class="truncate font-medium text-slate-800">{{ $s->name }}</span>
                        <x-badge tone="amber">{{ $s->daysLeft() === 0 ? 'hoy' : $s->daysLeft().' d' }}</x-badge>
                    </a>
                @empty
                    <p class="flex items-center gap-2 text-sm text-slate-500"><x-icon name="check" class="text-emerald-600" /> Nadie vence en los próximos {{ config('panel.expiring_days') }} días.</p>
                @endforelse
            </x-card>

            <x-card title="Regiones más seguidas">
                <x-bar-list :items="$stats['regions']" empty="Aún no hay regiones registradas." />
            </x-card>

            <x-card title="Palabras clave más usadas">
                <x-bar-list :items="$stats['keywords']" color="#0EA5E9" empty="Aún no hay palabras clave." />
            </x-card>
        </aside>
    </div>
@endsection
