@extends('layouts.app')
@section('title', 'Ingresar')
@section('bare', '1')

@section('content')
    <div class="flex min-h-[calc(100vh-6rem)] flex-col items-center justify-center">
    <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <img src="{{ asset('logo.png') }}" alt="NEOESTADO" width="72" height="72" class="mx-auto mb-4 h-[72px] w-[72px] rounded-2xl" onerror="this.remove()">
        <h1 class="text-center text-xl font-semibold tracking-tight text-slate-900">Ingresar al panel</h1>
        <p class="mt-1 text-center text-sm text-slate-500">Administra qué recibe cada suscriptor.</p>
        @if ($googleClientId)
            {{-- Ingresar con Google: Google entrega un token firmado y el panel lo comprueba (solo usuarios del panel) --}}
            <div class="mt-7 flex min-h-11 justify-center" id="google-boton"></div>
            <form method="POST" action="{{ route('login.google') }}" id="google-form" class="hidden">
                @csrf
                <input type="hidden" name="credential" id="google-credential">
            </form>
            <script>
                function iniciarGoogle() {
                    google.accounts.id.initialize({
                        client_id: @json($googleClientId),
                        callback: function (r) {
                            document.getElementById('google-credential').value = r.credential;
                            document.getElementById('google-form').submit();
                        },
                    });
                    google.accounts.id.renderButton(document.getElementById('google-boton'),
                        { theme: 'outline', size: 'large', text: 'signin_with', locale: 'es', width: 300 });
                }
            </script>
            <script src="https://accounts.google.com/gsi/client" async onload="iniciarGoogle()"></script>
            @error('email') <p class="mt-3 text-center text-sm text-red-700">{{ $message }}</p> @enderror
            <p class="mt-6 flex items-center justify-center gap-1.5 border-t border-slate-100 pt-4 text-center text-xs text-slate-500"><x-icon name="shield" class="h-3.5 w-3.5" /> Solo entra la cuenta de Google del administrador.</p>
        @else
        <form method="POST" action="{{ url('/login') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="field-label">Correo</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="field">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="field-label">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="field">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded"> Mantener la sesión</label>
            <button class="btn btn-primary w-full">Ingresar</button>
        </form>
        @endif
    </div>

    {{-- La app para los suscriptores --}}
    <div class="mt-8 w-full max-w-sm text-center">
        <p class="text-sm font-medium text-slate-700">Descarga la app NEOESTADO</p>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <a href="{{ route('app.download') }}" class="flex items-center justify-center gap-2.5 rounded-xl bg-slate-900 px-3 py-2.5 text-left text-white shadow-sm transition hover:bg-slate-800">
                <svg viewBox="0 0 24 24" class="h-6 w-6 flex-none" fill="currentColor" aria-hidden="true"><path d="M17.6 9.48 19.44 6.3a.38.38 0 0 0-.66-.38l-1.87 3.23a11.43 11.43 0 0 0-9.82 0L5.22 5.92a.38.38 0 0 0-.66.38L6.4 9.48A10.78 10.78 0 0 0 1 18h22a10.78 10.78 0 0 0-5.4-8.52ZM7 15.25a1.25 1.25 0 1 1 1.25-1.25A1.25 1.25 0 0 1 7 15.25Zm10 0A1.25 1.25 0 1 1 18.25 14 1.25 1.25 0 0 1 17 15.25Z"/></svg>
                <span class="leading-tight"><span class="block text-[10px] opacity-80">Descargar para</span><span class="block text-sm font-semibold">Android</span></span>
            </a>
            <span class="flex cursor-not-allowed items-center justify-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left text-slate-500" aria-disabled="true" title="La versión para iPhone está en preparación">
                <svg viewBox="0 0 24 24" class="h-6 w-6 flex-none" fill="currentColor" aria-hidden="true"><path d="M16.37 12.62c-.02-2.33 1.9-3.45 1.99-3.5-1.08-1.59-2.77-1.8-3.37-1.83-1.43-.15-2.8.85-3.53.85-.73 0-1.85-.83-3.05-.81-1.57.02-3.02.92-3.83 2.32-1.63 2.83-.42 7.02 1.17 9.32.78 1.12 1.7 2.38 2.91 2.34 1.17-.05 1.61-.76 3.02-.76 1.41 0 1.81.76 3.05.73 1.26-.02 2.05-1.14 2.82-2.27.89-1.3 1.25-2.56 1.27-2.62-.03-.01-2.43-.93-2.45-3.77ZM14.06 5.77c.64-.78 1.08-1.86.96-2.94-.93.04-2.06.62-2.72 1.4-.6.69-1.12 1.79-.98 2.85 1.04.08 2.1-.53 2.74-1.31Z"/></svg>
                <span class="leading-tight"><span class="block text-[10px]">iPhone</span><span class="block text-sm font-semibold">Próximamente</span></span>
            </span>
        </div>
        <p class="mt-6 text-xs text-slate-500"><a href="{{ route('privacy') }}" class="hover:text-marca-700 hover:underline">Política de privacidad</a> · NEOESTADO</p>
    </div>
</div>
@endsection