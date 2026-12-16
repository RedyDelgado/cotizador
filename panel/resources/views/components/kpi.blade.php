{{-- Indicador: etiqueta, número grande y una pista. tone da el color del ícono; icon: nombre de x-icon. --}}
@props(['label', 'value', 'hint' => null, 'tone' => 'default', 'trend' => null, 'href' => null, 'icon' => null])

@php
    $chip = [
        'default' => 'bg-marca-50 text-marca-700',
        'good' => 'bg-emerald-50 text-emerald-700',
        'warn' => 'bg-amber-50 text-amber-700',
        'bad' => 'bg-red-50 text-red-700',
        'muted' => 'bg-slate-100 text-slate-600',
    ][$tone] ?? 'bg-marca-50 text-marca-700';
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['group block rounded-xl border border-slate-200 bg-white p-4 shadow-xs', 'transition hover:border-marca-200 hover:shadow-sm' => $href]) }}>
    <div class="flex items-start justify-between gap-2">
        <span class="text-[13px] font-medium text-slate-600">{{ $label }}</span>
        @if ($icon)
            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-lg {{ $chip }}"><x-icon :name="$icon" class="h-[15px] w-[15px]" /></span>
        @endif
    </div>
    <div class="mt-1.5 flex items-baseline gap-2">
        <span class="tabular text-2xl font-semibold tracking-tight text-slate-900">{{ $value }}</span>
        @if ($trend !== null)
            <span class="rounded-md px-1.5 py-0.5 text-xs font-semibold {{ $trend >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $trend >= 0 ? '↑' : '↓' }} {{ abs($trend) }}%</span>
        @endif
    </div>
    @if ($hint) <div class="mt-1 truncate text-xs text-slate-500">{{ $hint }}</div> @endif
</{{ $tag }}>
