@extends('layouts.app')
@section('title', 'Descargar la app')
@section('marca', 'NEOESTADO')
@section('lema', 'Compras públicas y empleo')

@section('content')
    <div class="mx-auto mt-4 max-w-md rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm">
        <img src="{{ asset('logo.png') }}" alt="NEOESTADO" class="mx-auto h-36 w-36">
        <h1 class="mt-2 text-xl font-semibold text-marca-950">La app de NEOESTADO</h1>
        <p class="mt-1 text-sm text-slate-500">Tus cotizaciones del Estado y ofertas de empleo, cada mañana en el celular.</p>

        @if ($disponible)
            <a href="{{ route('app.apk') }}" class="mt-5 block w-full rounded-xl bg-marca-700 px-4 py-3 text-base font-semibold text-white hover:bg-marca-800">
                Descargar para Android
            </a>
            <p class="mt-2 text-xs text-slate-500">Archivo NEOESTADO.apk · {{ $tamano }} MB · actualizado el {{ $fecha }}</p>
        @else
            <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">La app estará disponible muy pronto.</p>
        @endif
    </div>

    <div class="mx-auto mt-4 max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="font-semibold text-marca-950">Cómo instalarla</h2>
        <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700">
            <li>Abre esta página desde tu celular Android y toca <b>Descargar para Android</b>.</li>
            <li>Si el navegador avisa que el archivo puede ser dañino, toca <b>Descargar de todas formas</b>: la app viene de NEOESTADO, no de Play Store.</li>
            <li>Abre el archivo descargado. La primera vez Android pide <b>permitir instalar apps de esta fuente</b>: actívalo y vuelve atrás.</li>
            <li>Toca <b>Instalar</b> y luego <b>Abrir</b>.</li>
            <li>Entra con el <b>mismo correo con el que te registraste</b>: te llega un código de 6 dígitos a ese correo.</li>
        </ol>
        <p class="mt-4 text-xs text-slate-500">Solo pueden entrar los suscriptores con el servicio vigente. Para iPhone la app aún no está disponible; sigue recibiendo tu informe por correo.</p>
    </div>
@endsection
