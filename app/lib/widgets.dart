import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import 'api.dart';
import 'favorites.dart';
import 'models.dart';
import 'theme.dart';

/// Logo de NEOESTADO (la cabeza del logo) con el nombre, como en la cabecera del panel.
class Brand extends StatelessWidget {
  final double size;
  final String? subtitle;
  const Brand({super.key, this.size = 20, this.subtitle});

  @override
  Widget build(BuildContext context) {
    return Row(mainAxisSize: MainAxisSize.min, children: [
      ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: Image.asset('assets/logo_cabeza.png', height: size * 1.9, width: size * 1.9),
      ),
      const SizedBox(width: 10),
      Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
        Text('NEOESTADO', style: TextStyle(fontSize: size, fontWeight: FontWeight.w800, letterSpacing: 1.2, color: Marca.v800, height: 1.1)),
        if (subtitle != null) Text(subtitle!, style: const TextStyle(fontSize: 12, color: Marca.suave, fontWeight: FontWeight.w400)),
      ]),
    ]);
  }
}

/// El logo completo (cabeza y nombre), para la pantalla de ingreso.
class FullLogo extends StatelessWidget {
  final double height;
  const FullLogo({super.key, this.height = 170});

  @override
  Widget build(BuildContext context) => Image.asset('assets/logo.png', height: height);
}

Future<void> openUrl(BuildContext context, String? url) async {
  final uri = url == null ? null : Uri.tryParse(url);
  if (uri == null || !await launchUrl(uri, mode: LaunchMode.externalApplication)) {
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('No se pudo abrir el enlace.')));
    }
  }
}

String fechaCorta(DateTime d) => DateFormat("d MMM", 'es').format(d);
String fechaHora(DateTime d) => DateFormat("EEE d MMM, HH:mm", 'es').format(d);
String fechaLarga(DateTime d) => DateFormat("d 'de' MMMM 'de' y", 'es').format(d);

/// "CUSCO/LA CONVENCION/SANTA ANA" -> "Cusco › La Convencion › Santa Ana"
String lugarBonito(String lugar) => lugar
    .split('/')
    .where((p) => p.trim().isNotEmpty)
    .map((p) => p.trim().toLowerCase().split(' ').map((w) => w.isEmpty ? w : w[0].toUpperCase() + w.substring(1)).join(' '))
    .join(' › ');

/// Etiqueta como en el informe: fondo suave, borde y texto del mismo tono.
// Como en el informe por correo (informe.py): títulos en tipo oración y entidades como nombre propio.
const _siglas = {'UNIQ', 'TDR', 'EETT', 'RNP', 'RUC', 'CCI', 'UEI', 'UIT', 'DIGEMID', 'OSINERGMIN', 'SUNAT', 'MINEM', 'SAC', 'EIRL',
  'PVC', 'LED', 'UV', 'UI', 'GPS', 'CPU', 'PC', 'TI', 'TIC', 'CUI', 'I', 'II', 'III', 'IV'};
const _menores = {'de', 'del', 'la', 'las', 'los', 'el', 'y', 'e', 'en', 'para', 'por', 'con', 'a', 'al'};

bool _enMayusculas(String t) {
  final letras = t.runes.map(String.fromCharCode).where((c) => c.toLowerCase() != c.toUpperCase()).toList();
  return letras.isNotEmpty && letras.where((c) => c == c.toUpperCase()).length >= .8 * letras.length;
}

String _limpia(String p) => p.replaceAll(RegExp(r'''[.,;:()"'“”–-]'''), '');

/// "ADQUISICIÓN DE GASOHOL - UNIQ" -> "Adquisición de gasohol - UNIQ"
String oracion(String t) {
  if (!_enMayusculas(t)) return t;
  final s = t.split(' ').map((p) => _siglas.contains(_limpia(p)) || RegExp(r'\d').hasMatch(p) ? p : p.toLowerCase()).join(' ');
  final i = s.indexOf(RegExp(r'[^\W\d_]', unicode: true));
  return i < 0 ? s : s.substring(0, i) + s[i].toUpperCase() + s.substring(i + 1);
}

/// "MUNICIPALIDAD PROVINCIAL DE LA CONVENCION" -> "Municipalidad Provincial de La Convencion"
String nombrePropio(String t) {
  if (!_enMayusculas(t)) return t;
  final partes = t.split(RegExp(r'\s+'));
  return [
    for (var i = 0; i < partes.length; i++)
      () {
        final p = partes[i];
        final base = _limpia(p);
        final sinVocales = base.length > 1 && !RegExp('[AEIOUÁÉÍÓÚ]').hasMatch(base) && RegExp(r'^[A-ZÑ]+$').hasMatch(base);
        if (_siglas.contains(base) || sinVocales) return p;
        final l = p.toLowerCase();
        if (i > 0 && _menores.contains(l)) return l;
        return l.isEmpty ? l : l[0].toUpperCase() + l.substring(1);
      }(),
  ].join(' ');
}

class Tag extends StatelessWidget {
  final String text;
  final Color color;
  final Color fondo;
  final Color borde;
  const Tag(this.text, this.color, {super.key, this.fondo = const Color(0xFFF9FAFB), this.borde = Marca.linea});
  const Tag.nuevo({super.key}) : text = 'NUEVO', color = Marca.v800, fondo = Marca.v50, borde = Marca.v200;
  const Tag.cierra({super.key}) : text = 'CIERRA PRONTO', color = Marca.rojo, fondo = Marca.rojoTinta, borde = Marca.rojoBorde;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
        decoration: BoxDecoration(color: fondo, border: Border.all(color: borde), borderRadius: BorderRadius.circular(6)),
        child: Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: color, letterSpacing: .3)),
      );
}

/// Una cotización, proceso u oferta de empleo. Al tocarla se abre su ficha.
class ItemCard extends StatelessWidget {
  final FeedItem item;
  final bool job;
  const ItemCard({super.key, required this.item, required this.job});

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context);
    final s = t.colorScheme;
    final money = job
        ? (item.salary.isEmpty ? 'Sueldo no indicado' : item.salary)
        : (item.amount != null && item.amount! > 0 ? 'S/ ${NumberFormat('#,##0', 'es').format(item.amount)}' : '');
    String fecha = '';
    if (item.closes != null) {
      fecha = item.open ? 'Cierra ${fechaHora(item.closes!)}' : 'Abre ${fechaCorta(item.opens ?? item.closes!)}';
    } else if (item.published != null) {
      fecha = 'Publicada ${fechaCorta(item.published!)}';
    }
    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () => openUrl(context, item.url),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Wrap(spacing: 6, runSpacing: 4, children: [
              if (item.isNew) const Tag.nuevo(),
              if (item.closingSoon) const Tag.cierra(),
              Tag(job ? item.source : [item.source, item.type].where((x) => x.isNotEmpty).join(' · '), Marca.cuerpo),
            ]),
            const SizedBox(height: 8),
            Text(oracion(item.title), style: t.textTheme.titleSmall?.copyWith(fontWeight: FontWeight.w600, color: Marca.texto), maxLines: 4, overflow: TextOverflow.ellipsis),
            if (item.entity.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(nombrePropio(item.entity), style: t.textTheme.bodySmall?.copyWith(color: s.onSurfaceVariant)),
            ],
            if (item.place.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 4),
                child: Row(children: [
                  Icon(Icons.place_outlined, size: 14, color: s.onSurfaceVariant),
                  const SizedBox(width: 4),
                  Expanded(child: Text(lugarBonito(item.place), style: t.textTheme.bodySmall?.copyWith(color: s.onSurfaceVariant))),
                ]),
              ),
            const SizedBox(height: 10),
            Row(children: [
              if (money.isNotEmpty) Text(money, style: t.textTheme.labelLarge?.copyWith(color: Marca.v800, fontWeight: FontWeight.w700)),
              const Spacer(),
              if (fecha.isNotEmpty)
                Text(fecha, style: t.textTheme.labelMedium?.copyWith(color: item.closingSoon ? s.error : s.onSurfaceVariant)),
            ]),
            _Actions(item: item, job: job, money: money, fecha: fecha),
            if (!job && (item.bases != null || item.code.isNotEmpty))
              Wrap(spacing: 8, children: [
                if (item.bases != null)
                  TextButton.icon(
                    onPressed: () => openUrl(context, item.bases),
                    icon: const Icon(Icons.description_outlined, size: 18),
                    label: Text(item.id.startsWith('m-') ? 'Requerimiento' : 'Bases'),
                  ),
                if (item.code.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: SelectableText(item.code, style: t.textTheme.bodySmall?.copyWith(color: s.onSurfaceVariant)),
                  ),
              ]),
          ]),
        ),
      ),
    );
  }
}

/// Guardar en favoritos (con recordatorio un día antes del cierre) y compartir por WhatsApp.
class _Actions extends StatelessWidget {
  final FeedItem item;
  final bool job;
  final String money;
  final String fecha;
  const _Actions({required this.item, required this.job, required this.money, required this.fecha});

  String _text() => [
        '*${oracion(item.title)}*',
        if (item.entity.isNotEmpty) nombrePropio(item.entity),
        if (item.place.isNotEmpty) lugarBonito(item.place),
        [money, fecha].where((x) => x.isNotEmpty).join(' · '),
        if (item.url != null) item.url!,
        '— Visto en NEOESTADO',
      ].where((x) => x.isNotEmpty).join('\n');

  @override
  Widget build(BuildContext context) {
    final s = Theme.of(context).colorScheme;
    return ValueListenableBuilder(
      valueListenable: Favorites.items,
      builder: (context, _, _) {
        final saved = Favorites.has(item.id);
        return Row(children: [
          TextButton.icon(
            onPressed: () async {
              await Favorites.toggle(item);
              if (!context.mounted) return;
              ScaffoldMessenger.of(context)
                ..hideCurrentSnackBar()
                ..showSnackBar(SnackBar(
                  content: Text(saved
                      ? 'Quitado de tus favoritos.'
                      : item.closes != null
                          ? 'Guardado. Te avisamos un día antes de que cierre.'
                          : 'Guardado en tus favoritos.'),
                ));
            },
            icon: Icon(saved ? Icons.bookmark : Icons.bookmark_border, size: 20, color: saved ? s.primary : null),
            label: Text(saved ? 'Guardado' : 'Guardar'),
          ),
          TextButton.icon(
            onPressed: () => openUrl(context, 'https://wa.me/?text=${Uri.encodeComponent(_text())}'),
            icon: const Icon(Icons.share_outlined, size: 20),
            label: const Text('Compartir'),
          ),
        ]);
      },
    );
  }
}

/// Lista editable de palabras (chips): escribir y «Agregar», tocar la x para quitar.
class TagEditor extends StatefulWidget {
  final String label;
  final String hint;
  final List<String> values;
  final ValueChanged<List<String>> onChanged;
  final String? Function(String)? validate;

  /// Cuántas puede tener (null = sin límite).
  final int? max;
  const TagEditor({super.key, required this.label, required this.hint, required this.values, required this.onChanged, this.validate, this.max});

  @override
  State<TagEditor> createState() => _TagEditorState();
}

class _TagEditorState extends State<TagEditor> {
  final _c = TextEditingController();
  String? _error;

  void _add() {
    final parts = _c.text.split(RegExp(r'[,\n]')).map((e) => e.trim().replaceAll(RegExp(r'\s+'), ' ')).where((e) => e.isNotEmpty);
    final next = [...widget.values];
    for (final p in parts) {
      final err = widget.validate?.call(p);
      if (err != null) {
        setState(() => _error = err);
        return;
      }
      if (!next.any((v) => v.toLowerCase() == p.toLowerCase())) next.add(p);
    }
    final max = widget.max;
    if (max != null && next.length > max) {
      setState(() => _error = 'Puedes seguir hasta $max. Quita alguna para agregar otra.');
      return;
    }
    _c.clear();
    setState(() => _error = null);
    widget.onChanged(next);
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(widget.max == null ? widget.label : '${widget.label} · ${widget.values.length} de ${widget.max}',
          style: Theme.of(context).textTheme.labelLarge),
      const SizedBox(height: 6),
      if (widget.values.isNotEmpty)
        Wrap(spacing: 6, runSpacing: 6, children: [
          for (final v in widget.values)
            InputChip(label: Text(v), onDeleted: () => widget.onChanged([...widget.values]..remove(v))),
        ]),
      const SizedBox(height: 6),
      Row(children: [
        Expanded(
          child: TextField(
            controller: _c,
            decoration: InputDecoration(hintText: widget.hint, isDense: true, errorText: _error, errorMaxLines: 3),
            onSubmitted: (_) => _add(),
          ),
        ),
        const SizedBox(width: 8),
        IconButton.filledTonal(onPressed: _add, icon: const Icon(Icons.add)),
      ]),
    ]);
  }
}

/// Regiones elegidas (departamento o departamento/provincia del SEACE) con un buscador para agregar.
class RegionEditor extends StatelessWidget {
  final String label;
  final List<String> values;
  final ValueChanged<List<String>> onChanged;

  /// Cuántas puede tener (null = sin límite).
  final int? max;
  const RegionEditor({super.key, required this.label, required this.values, required this.onChanged, this.max});

  Future<void> _pick(BuildContext context) async {
    if (max != null && values.length >= max!) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Puedes seguir hasta $max regiones. Quita una para agregar otra.')));
      return;
    }
    final List<Region> regions;
    try {
      regions = await Api.instance.regions();
    } on ApiException catch (e) {
      if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      return;
    }
    if (!context.mounted) return;
    final options = [for (final r in regions) ...[r.name, for (final p in r.provinces) '${r.name}/$p']];
    final chosen = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _RegionSearch(options: options),
    );
    if (chosen != null && !values.contains(chosen)) onChanged([...values, chosen]);
  }

  @override
  Widget build(BuildContext context) {
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Text(max == null ? label : '$label · ${values.length} de $max', style: Theme.of(context).textTheme.labelLarge),
      const SizedBox(height: 6),
      Wrap(spacing: 6, runSpacing: 6, children: [
        for (final v in values) InputChip(label: Text(lugarBonito(v)), onDeleted: () => onChanged([...values]..remove(v))),
        ActionChip(avatar: const Icon(Icons.add_location_alt_outlined, size: 18), label: const Text('Agregar región'), onPressed: () => _pick(context)),
      ]),
    ]);
  }
}

class _RegionSearch extends StatefulWidget {
  final List<String> options;
  const _RegionSearch({required this.options});

  @override
  State<_RegionSearch> createState() => _RegionSearchState();
}

class _RegionSearchState extends State<_RegionSearch> {
  String _q = '';

  String _norm(String s) => s
      .toUpperCase()
      .replaceAll(RegExp('[ÁÀ]'), 'A')
      .replaceAll(RegExp('[ÉÈ]'), 'E')
      .replaceAll(RegExp('[ÍÌ]'), 'I')
      .replaceAll(RegExp('[ÓÒ]'), 'O')
      .replaceAll(RegExp('[ÚÙÜ]'), 'U')
      .replaceAll('Ñ', 'N');

  @override
  Widget build(BuildContext context) {
    final q = _norm(_q.trim());
    final list = widget.options.where((o) => q.isEmpty || _norm(o).contains(q)).take(80).toList();
    return SizedBox(
      height: MediaQuery.of(context).size.height * .8,
      child: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            autofocus: true,
            decoration: const InputDecoration(prefixIcon: Icon(Icons.search), hintText: 'Busca un departamento o provincia', isDense: true),
            onChanged: (v) => setState(() => _q = v),
          ),
        ),
        Expanded(
          child: ListView.builder(
            itemCount: list.length,
            itemBuilder: (_, i) {
              final o = list[i];
              final province = o.contains('/');
              return ListTile(
                dense: true,
                leading: Icon(province ? Icons.subdirectory_arrow_right : Icons.map_outlined),
                title: Text(lugarBonito(o)),
                subtitle: Text(province ? 'Solo esta provincia' : 'Todo el departamento'),
                onTap: () => Navigator.pop(context, o),
              );
            },
          ),
        ),
      ]),
    );
  }
}
