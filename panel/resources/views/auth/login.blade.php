@extends('layouts.app')
@section('title', 'Ingresar')

@section('content')
    <div class="mx-auto mt-10 max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-semibold text-marca-950">Ingresar al panel</h1>
        <p class="mt-1 text-sm text-slate-500">Administra qué recibe cada suscriptor.</p>
        @if ($googleClientId)
            {{-- Ingresar con Google: Google entrega un token firmado y el panel lo comprueba (solo usuarios del panel) --}}
            <div class="mt-5 flex justify-center" id="google-boton"></div>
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
            <p class="mt-4 text-center text-xs text-slate-500">Solo entra la cuenta de Google del administrador.</p>
        @else
        <form method="POST" action="{{ url('/login') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Correo</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-marca-600 focus:outline-none focus:ring-4 focus:ring-marca-100">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-marca-600 focus:outline-none focus:ring-4 focus:ring-marca-100">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded"> Mantener la sesión</label>
            <button class="w-full rounded-xl bg-marca-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-marca-800">Ingresar</button>
        </form>
        @endif
    </div>
@endsection
