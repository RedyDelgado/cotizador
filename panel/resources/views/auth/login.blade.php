@extends('layouts.app')
@section('title', 'Ingresar')

@section('content')
    <div class="mx-auto mt-6 max-w-sm rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:mt-14">
        <img src="{{ asset('logo.png') }}" alt="" class="mx-auto mb-4 h-16 w-16 rounded-2xl" onerror="this.remove()">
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
@endsection
