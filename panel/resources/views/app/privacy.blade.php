@extends('layouts.app')
@section('title', 'Política de privacidad')
@section('marca', 'NEOESTADO')
@section('lema', 'Compras públicas y empleo')

@section('content')
    <article class="mx-auto mt-4 max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-700 shadow-sm">
        <h1 class="text-xl font-semibold text-marca-950">Política de privacidad de NEOESTADO</h1>
        <p class="text-xs text-slate-500">Vigente desde el 15 de diciembre de 2026.</p>

        <p>NEOESTADO es un servicio de suscripción que revisa los portales públicos del Estado peruano (SEACE, MTPE y SERVIR) y avisa a sus suscriptores de las contrataciones y ofertas de empleo que coinciden con lo que buscan. Esta página explica qué datos usamos y para qué.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Qué datos guardamos</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li><b>Tus datos de suscriptor:</b> nombre, correo, y opcionalmente tu usuario de Telegram, que el administrador registra cuando te suscribes.</li>
            <li><b>Lo que buscas:</b> palabras clave, regiones, entidades y preferencias de empleo.</li>
            <li><b>Datos de la app:</b> cuándo entraste por última vez, el nombre del modelo de tu celular y un identificador para enviarte avisos (Firebase Cloud Messaging).</li>
            <li><b>Si entras con Google:</b> solo recibimos tu correo y que Google lo verificó. No vemos tu contraseña, tus contactos ni tus correos.</li>
        </ul>

        <h2 class="pt-2 font-semibold text-marca-950">Para qué los usamos</h2>
        <p>Solo para enviarte por correo, Telegram y la app las oportunidades que pediste, avisarte cuando tu suscripción está por vencer y comprobar que eres tú al entrar. No vendemos, alquilamos ni compartimos tus datos con terceros para publicidad.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Servicios que usamos</h2>
        <p>Para funcionar usamos un servidor propio, Gmail para el envío de correos, Telegram, Google (ingreso con Google y avisos de Firebase) y Cloudflare (conexión segura). Cada uno recibe solo lo necesario para su tarea.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Tus derechos</h2>
        <p>Puedes pedir en cualquier momento ver, corregir o borrar tus datos, o darte de baja, escribiendo a soporte@neoestado.com. Al borrar tu suscripción eliminamos tus datos y los celulares registrados. Protegemos tus datos conforme a la Ley N.° 29733, Ley de Protección de Datos Personales del Perú.</p>

        <h2 id="eliminar-datos" class="pt-2 font-semibold text-marca-950">Cómo eliminar tu cuenta y tus datos</h2>
        <p>Las cuentas de NEOESTADO las crea el administrador cuando te suscribes; la app no crea cuentas. Para eliminar la tuya,
            escribe desde tu correo registrado a soporte@neoestado.com con el asunto <b>«Eliminar mis datos»</b>.
            En un plazo máximo de 7 días borramos tu suscripción, tus búsquedas, los celulares registrados para avisos y los accesos a la app.
            Solo se conservan los pagos que la ley obliga a guardar. Cerrar sesión en la app deja de enviarte avisos a ese celular al instante.</p>

        <h2 class="pt-2 font-semibold text-marca-950">La información publicada</h2>
        <p>Las contrataciones y ofertas de empleo provienen de portales públicos del Estado. NEOESTADO no es una entidad del Estado: revisa siempre las bases y plazos en el portal oficial.</p>

        <p class="pt-2">Consulta también los <a href="{{ route('terms') }}" class="font-semibold text-marca-700 hover:underline">términos del servicio</a>.</p>

        <p class="pt-2"><a href="{{ route('app.download') }}" class="font-semibold text-marca-700 hover:underline">Volver a la app de NEOESTADO</a></p>
    </article>
@endsection
