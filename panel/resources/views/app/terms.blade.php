@extends('layouts.app')
@section('title', 'Términos del servicio')
@section('marca', 'NEOESTADO')
@section('lema', 'Compras públicas y empleo')

@section('content')
    <article class="mx-auto mt-4 max-w-2xl space-y-4 rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-700 shadow-sm">
        <h1 class="text-xl font-semibold text-marca-950">Términos del servicio de NEOESTADO</h1>
        <p class="text-xs text-slate-500">Vigentes desde el 16 de diciembre de 2026.</p>

        <p>NEOESTADO es un servicio de suscripción que revisa los portales públicos del Estado peruano (SEACE, MTPE y SERVIR) y envía a cada suscriptor las contrataciones y ofertas de empleo que coinciden con lo que busca, por correo, Telegram y la app. Al suscribirte y usar la app aceptas estos términos.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Quién presta el servicio</h2>
        <p>El servicio lo presta Redy Demetrio Delgado Sequeiros, desde el Perú. Para cualquier consulta escribe a
            <a href="mailto:soporte@neoestado.com" class="font-semibold text-marca-700 hover:underline">soporte@neoestado.com</a>.</p>

        <h2 class="pt-2 font-semibold text-marca-950">La suscripción y los pagos</h2>
        <ul class="list-disc space-y-1 pl-5">
            <li>La suscripción se contrata directamente con el administrador, por un plazo y un precio que se acuerdan antes de empezar.</li>
            <li>Los pagos se hacen en soles por Yape o Plin, fuera de la app. La app no vende ni cobra nada.</li>
            <li>Antes de que tu suscripción venza te avisamos. Si no renuevas, dejas de recibir informes y la app deja de mostrar resultados.</li>
            <li>Puedes darte de baja cuando quieras escribiendo a soporte@neoestado.com. El periodo ya pagado se mantiene hasta su fin.</li>
        </ul>

        <h2 class="pt-2 font-semibold text-marca-950">Qué ofrece y qué no</h2>
        <p>NEOESTADO no es una entidad del Estado ni actúa en su nombre. La información proviene de portales públicos y se muestra tal como esos portales la publican.
            Hacemos lo posible por enviarla completa y a tiempo, pero los portales pueden fallar, cambiar o retrasarse. Antes de postular o presentar una oferta,
            revisa siempre las bases, requisitos y plazos en el portal oficial. NEOESTADO no responde por decisiones tomadas solo con la información de sus avisos.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Uso de la cuenta</h2>
        <p>Tu acceso es personal. No lo compartas ni revendas la información recibida como si fuera un servicio propio. Podemos suspender el acceso si se usa de forma abusiva o contra estos términos.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Tus datos</h2>
        <p>Tratamos tus datos según nuestra <a href="{{ route('privacy') }}" class="font-semibold text-marca-700 hover:underline">política de privacidad</a>.</p>

        <h2 class="pt-2 font-semibold text-marca-950">Cambios y ley aplicable</h2>
        <p>Si cambiamos estos términos lo avisaremos en esta página y por correo. Se rigen por las leyes del Perú, incluido el Código de Protección y Defensa del Consumidor (Ley N.° 29571).</p>

        <p class="pt-2"><a href="{{ route('app.download') }}" class="font-semibold text-marca-700 hover:underline">Volver a la app de NEOESTADO</a></p>
    </article>
@endsection
