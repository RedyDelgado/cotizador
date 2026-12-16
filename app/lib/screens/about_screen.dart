import 'package:material_ui/material_ui.dart';

import '../config.dart';
import '../theme.dart';
import '../widgets.dart';

/// Qué es NEOESTADO, para qué sirve y por qué se cobra un aporte (sin fines de lucro).
class AboutScreen extends StatelessWidget {
  const AboutScreen({super.key});

  static Future<void> open(BuildContext context) =>
      Navigator.of(context).push(MaterialPageRoute(builder: (_) => const AboutScreen()));

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Acerca de NEOESTADO')),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 32),
        children: [
          const Center(child: FullLogo(height: 130)),
          const SizedBox(height: 16),
          const _Bloque(
            icono: Icons.travel_explore,
            titulo: '¿Qué es?',
            texto: 'NEOESTADO revisa cada mañana los portales públicos del Estado peruano: las contrataciones del '
                'SEACE (contrataciones menores y procedimientos de selección) y las ofertas de empleo del MTPE y de '
                'SERVIR. De todo lo publicado te muestra solo lo que coincide con tus palabras clave, regiones y '
                'entidades, y te avisa de lo nuevo y de lo que está por cerrar.',
          ),
          const _Bloque(
            icono: Icons.flag_outlined,
            titulo: '¿Para qué?',
            texto: 'Para que proveedores locales, pequeñas empresas y profesionales no pierdan oportunidades por no '
                'tener tiempo de revisar los portales todos los días. La información es pública; NEOESTADO solo la '
                'ordena y te la acerca.',
          ),
          const _Bloque(
            icono: Icons.volunteer_activism_outlined,
            titulo: 'Sin fines de lucro',
            texto: 'NEOESTADO no busca ganancias. El aporte de cada suscriptor se usa únicamente para el mantenimiento '
                'del sistema y el pago de los servicios básicos que lo mantienen funcionando: el servidor, el correo '
                'de envío y la conexión.',
            destacado: true,
          ),
          const _Bloque(
            icono: Icons.verified_outlined,
            titulo: 'Importante',
            texto: 'NEOESTADO no es una entidad del Estado ni está vinculado a ninguna. Antes de cotizar o postular, '
                'revisa siempre las bases y los plazos en el portal oficial (el botón «Bases» o «Ver» de cada aviso '
                'te lleva ahí).',
          ),
          const _Bloque(
            icono: Icons.public,
            titulo: 'Fuentes',
            texto: 'Contrataciones: SEACE (seace.gob.pe). Empleos: Empleos Perú del MTPE (empleosperu.gob.pe) y '
                'Talento Perú de SERVIR (talentoperu.servir.gob.pe). La UNIQ: su portal de cotizaciones en línea.',
          ),
          OutlinedButton.icon(
            onPressed: () => openUrl(context, '${Config.apiUrl}/privacidad'),
            icon: const Icon(Icons.privacy_tip_outlined),
            label: const Text('Política de privacidad'),
          ),
          if (Config.whatsapp.isNotEmpty) ...[
            const SizedBox(height: 8),
            FilledButton.icon(
              onPressed: () => openUrl(context, 'https://wa.me/${Config.whatsapp}'),
              icon: const Icon(Icons.chat_outlined),
              label: const Text('Escríbenos por WhatsApp'),
            ),
          ],
        ],
      ),
    );
  }
}

class _Bloque extends StatelessWidget {
  const _Bloque({required this.icono, required this.titulo, required this.texto, this.destacado = false});

  final IconData icono;
  final String titulo;
  final String texto;
  final bool destacado;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Card(
      color: destacado ? Marca.v50 : null,
      shape: destacado
          ? RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: const BorderSide(color: Marca.v200))
          : null,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(icono, color: Marca.v700),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(titulo, style: t.titleMedium?.copyWith(color: Marca.v950, fontWeight: FontWeight.w600)),
                  const SizedBox(height: 4),
                  Text(texto, style: t.bodyMedium?.copyWith(color: Marca.cuerpo, height: 1.4)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
