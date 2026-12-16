{{-- Etiqueta. Los tonos de estado llevan un punto para no depender solo del color del texto. --}}
@props(['tone' => 'slate', 'dot' => null])

@php
    $colors = [
        'green' => ['bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'bg-emerald-500'],
        'amber' => ['bg-amber-50 text-amber-800 ring-amber-600/20', 'bg-amber-500'],
        'red' => ['bg-red-50 text-red-700 ring-red-600/20', 'bg-red-500'],
        'violet' => ['bg-marca-50 text-marca-800 ring-marca-600/20', 'bg-marca-600'],
        'slate' => ['bg-slate-100 text-slate-700 ring-slate-500/15', 'bg-slate-400'],
    ][$tone] ?? ['bg-slate-100 text-slate-700 ring-slate-500/15', 'bg-slate-400'];
    $dot ??= in_array($tone, ['green', 'amber', 'red'], true);
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset', $colors[0]]) }}>@if ($dot)<span class="h-1.5 w-1.5 rounded-full {{ $colors[1] }}"></span>@endif{{ $slot }}</span>
