<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6D28D9">
    <title>@yield('title', 'Suscriptores') · NEOESTADO</title>
    <link rel="icon" href="{{ asset('logo.png') }}">
    @vite('resources/css/app.css')
    @auth
        {{-- Carga la página siguiente al pasar el mouse por un enlace: el cambio de sección es inmediato --}}
        <script type="speculationrules">{"prerender": [{"where": {"and": [{"href_matches": "/*"}, {"not": {"selector_matches": "[target], [data-no-prefetch], form *"}}]}, "eagerness": "moderate"}]}</script>
    @endauth
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@php
    $secciones = [
        ['subscribers.index', 'subscribers.*', 'Suscriptores', 'users'],
        ['deliveries.index', 'deliveries.*', 'Envíos', 'send'],
        ['app-usage.index', 'app-usage.*', 'Uso de la app', 'phone'],
    ];
    $ancho = $__env->hasSection('wide') ? 'max-w-[1480px]' : 'max-w-4xl';
    // con sesión, todas las secciones usan el mismo contenedor: el título no salta de lugar al cambiar de página
    $contenido = $__env->hasSection('wide') ? '' : 'max-w-4xl';
@endphp

@auth
    {{-- Barra lateral (computadora) --}}
    <aside style="view-transition-name: barra-lateral" class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex" aria-label="Menú principal">
        <a href="{{ route('subscribers.index') }}" class="flex h-16 items-center gap-3 border-b border-slate-100 px-5">
            <img src="{{ asset('logo.png') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-lg" onerror="this.remove()">
            <span class="leading-tight">
                <span class="block text-[15px] font-semibold tracking-tight text-slate-900">NEOESTADO</span>
                <span class="block text-xs text-slate-500">Panel de administración</span>
            </span>
        </a>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div>
                <p class="px-3 pb-2 text-xs font-medium text-slate-500">Gestión</p>
                <ul class="space-y-0.5">
                    @foreach ($secciones as [$ruta, $patron, $texto, $icono])
                        @php $activa = request()->routeIs($patron); @endphp
                        <li>
                            <a href="{{ route($ruta) }}" @if ($activa) aria-current="page" @endif
                               @class(['group flex h-9 items-center gap-3 rounded-lg px-3 text-sm font-medium transition',
                                       'bg-marca-50 text-marca-800' => $activa,
                                       'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $activa])>
                                <x-icon :name="$icono" @class(['h-[18px] w-[18px]', 'text-marca-700' => $activa, 'text-slate-400 group-hover:text-slate-600' => ! $activa]) />
                                {{ $texto }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="px-3 pb-2 text-xs font-medium text-slate-500">Público</p>
                <ul class="space-y-0.5">
                    <li>
                        <a href="{{ route('app.download') }}" target="_blank" rel="noopener" class="group flex h-9 items-center gap-3 rounded-lg px-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                            <x-icon name="download" class="h-[18px] w-[18px] text-slate-400 group-hover:text-slate-600" /> Página de descarga
                            <x-icon name="external" class="ml-auto h-3.5 w-3.5 text-slate-400" />
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="group flex h-9 items-center gap-3 rounded-lg px-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                            <x-icon name="shield" class="h-[18px] w-[18px] text-slate-400 group-hover:text-slate-600" /> Privacidad
                            <x-icon name="external" class="ml-auto h-3.5 w-3.5 text-slate-400" />
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="flex items-center gap-3 border-t border-slate-100 p-4">
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-marca-100 text-sm font-semibold text-marca-800">{{ mb_strtoupper(mb_substr(auth()->user()->email, 0, 1)) }}</span>
            <span class="min-w-0 flex-1 leading-tight">
                <span class="block text-xs text-slate-500">Administrador</span>
                <span class="block truncate text-sm font-medium text-slate-800" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn btn-ghost h-9 w-9 px-0" title="Salir" aria-label="Salir"><x-icon name="logout" class="h-[18px] w-[18px]" /></button>
            </form>
        </div>
    </aside>

    {{-- Barra superior (celular y tableta) --}}
    <header style="view-transition-name: barra-superior" class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur lg:hidden">
        <div class="flex h-14 items-center gap-3 px-4">
            <img src="{{ asset('logo.png') }}" alt="" width="32" height="32" class="h-8 w-8 rounded-lg" onerror="this.remove()">
            <span class="font-semibold tracking-tight">NEOESTADO</span>
            <div class="flex-1"></div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn btn-ghost btn-sm"><x-icon name="logout" /> Salir</button>
            </form>
        </div>
        <nav class="flex gap-1 overflow-x-auto px-3 pb-2 [scrollbar-width:none]" aria-label="Secciones">
            @foreach ($secciones as [$ruta, $patron, $texto, $icono])
                <a href="{{ route($ruta) }}" @class(['flex h-9 flex-none items-center gap-2 rounded-lg px-3 text-sm font-medium',
                                                     'bg-marca-50 text-marca-800' => request()->routeIs($patron),
                                                     'text-slate-600' => ! request()->routeIs($patron)])>
                    <x-icon :name="$icono" /> {{ $texto }}
                </a>
            @endforeach
        </nav>
    </header>
@elseif (! $__env->hasSection('bare'))
    {{-- Páginas públicas: descarga y privacidad (el ingreso va sin barra) --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 {{ $ancho }} items-center gap-3 px-4">
            <img src="{{ asset('logo.png') }}" alt="" width="36" height="36" class="h-9 w-9 rounded-lg" onerror="this.remove()">
            <div class="leading-tight">
                <div class="font-semibold tracking-tight text-slate-900">@yield('marca', 'NEOESTADO')</div>
                <div class="text-xs text-slate-500">@yield('lema', 'Panel de administración')</div>
            </div>
        </div>
    </header>
@endauth

<div @auth class="lg:pl-64" @endauth>
    <main @auth style="view-transition-name: contenido" class="mx-auto max-w-[1480px] px-4 pb-20 pt-6 sm:px-6 lg:px-8 lg:pt-8" @else class="mx-auto {{ $ancho }} px-4 pb-20 pt-6" @endauth>
    <div @auth class="{{ $contenido }}" @endauth>
        @hasSection('back')
            <a href="@yield('back')" class="mb-3 inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-marca-700">
                <x-icon name="left" /> @yield('back_label', 'Volver a la lista')
            </a>
        @endif

        @hasSection('header')
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">@yield('header')</h1>
                    @hasSection('subheader')<p class="mt-1 text-sm text-slate-500">@yield('subheader')</p>@endif
                </div>
                @hasSection('actions')<div class="flex flex-wrap items-center gap-2">@yield('actions')</div>@endif
            </div>
        @endif

        @if (session('status'))
            <div role="status" class="mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                <x-icon name="check" class="text-emerald-600" /> {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </div>
    </main>
</div>
</body>
</html>
