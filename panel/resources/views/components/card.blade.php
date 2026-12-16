@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->class(['rounded-xl border border-slate-200 bg-white p-5 shadow-xs']) }}>
    @if ($title)
        <header class="mb-4">
            <h2 class="text-sm font-semibold text-slate-900">{{ $title }}</h2>
            @if ($subtitle) <p class="mt-0.5 text-xs text-slate-500">{{ $subtitle }}</p> @endif
        </header>
    @endif
    {{ $slot }}
</section>
