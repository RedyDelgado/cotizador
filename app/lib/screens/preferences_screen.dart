import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';

import '../api.dart';
import '../models.dart';
import '../widgets.dart';

/// Qué quiere recibir: cotizaciones del Estado (SEACE, y si quiere las de la UNIQ), ofertas de empleo o ambas,
/// dentro de los límites de cada lista (el administrador puede quitárselos).
class PreferencesScreen extends StatefulWidget {
  final Account account;
  const PreferencesScreen({super.key, required this.account});

  @override
  State<PreferencesScreen> createState() => _PreferencesScreenState();
}

class _PreferencesScreenState extends State<PreferencesScreen> {
  late final Preferences _p = widget.account.preferences.copy();
  late final _salary = TextEditingController(text: _p.minSalary?.toString() ?? '');
  bool _saving = false;
  String? _error;

  static String? _noUniq(String v) {
    final u = v.toUpperCase();
    return RegExp(r'\bUNIQ\b').hasMatch(u) || u.contains('INTERCULTURAL DE QUILLABAMBA')
        ? 'Para la UNIQ activa «Cotizaciones de la UNIQ» más abajo.'
        : null;
  }

  int? _max(String key) => widget.account.limits[key];

  @override
  void dispose() {
    _salary.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    _p.minSalary = int.tryParse(_salary.text.trim());
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final account = await Api.instance.savePreferences(_p);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(account.active ? 'Guardado. Tus nuevos resultados llegan en unos minutos.' : 'Guardado.')),
      );
      Navigator.pop(context, account);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context);
    return Scaffold(
      appBar: AppBar(title: const Text('Qué quiero recibir')),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        Text('Elige una o las dos opciones y dinos qué buscar. Cada mañana revisamos los portales del Estado por ti.',
            style: t.textTheme.bodyMedium?.copyWith(color: t.colorScheme.onSurfaceVariant)),
        const SizedBox(height: 16),
        _Section(
          icon: Icons.request_quote_outlined,
          title: 'Cotizaciones y licitaciones',
          subtitle: 'SEACE: contrataciones menores y procedimientos de selección',
          enabled: _p.purchasesEnabled,
          onChanged: (v) => setState(() => _p.purchasesEnabled = v),
          children: [
            TagEditor(
              label: 'Palabras clave',
              hint: 'Ej.: cemento, "sistema académico"',
              values: _p.keywords,
              max: _max('keywords'),
              onChanged: (v) => setState(() => _p.keywords = v),
            ),
            const SizedBox(height: 16),
            RegionEditor(
              label: 'Regiones (las palabras se buscan solo ahí; sin regiones, en todo el país)',
              values: _p.regions,
              max: _max('regions'),
              onChanged: (v) => setState(() => _p.regions = v),
            ),
            const SizedBox(height: 16),
            TagEditor(
              label: 'Entidades que sigues (todo lo que publiquen)',
              hint: 'Ej.: UGEL LA CONVENCION',
              values: _p.entities,
              max: _max('entities'),
              validate: _noUniq,
              onChanged: (v) => setState(() => _p.entities = v),
            ),
            const SizedBox(height: 8),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Cotizaciones de la UNIQ'),
              subtitle: const Text('Las cotizaciones en línea de la Universidad Nacional Intercultural de Quillabamba'),
              value: _p.uniq,
              onChanged: (v) => setState(() => _p.uniq = v),
            ),
          ],
        ),
        const SizedBox(height: 12),
        _Section(
          icon: Icons.work_outline,
          title: 'Ofertas de empleo',
          subtitle: 'Empleos Perú (MTPE) y Talento Perú (SERVIR)',
          enabled: _p.jobsEnabled,
          onChanged: (v) => setState(() => _p.jobsEnabled = v),
          children: [
            TagEditor(
              label: 'Palabras del puesto',
              hint: 'Ej.: ingeniero civil, docente',
              values: _p.jobKeywords,
              max: _max('job_keywords'),
              onChanged: (v) => setState(() => _p.jobKeywords = v),
            ),
            const SizedBox(height: 16),
            RegionEditor(
              label: 'Regiones de empleo',
              values: _p.jobRegions,
              max: _max('job_regions'),
              onChanged: (v) => setState(() => _p.jobRegions = v),
            ),
            const SizedBox(height: 16),
            TextField(
              controller: _salary,
              keyboardType: TextInputType.number,
              inputFormatters: [FilteringTextInputFormatter.digitsOnly],
              decoration: const InputDecoration(labelText: 'Sueldo mínimo (opcional)', prefixText: 'S/ ', isDense: true),
            ),
          ],
        ),
        if (_error != null) ...[
          const SizedBox(height: 12),
          Text(_error!, style: TextStyle(color: t.colorScheme.error)),
        ],
        const SizedBox(height: 20),
        FilledButton(
          onPressed: _saving ? null : _save,
          style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(50)),
          child: _saving ? const SizedBox(height: 22, width: 22, child: CircularProgressIndicator(strokeWidth: 2)) : const Text('Guardar'),
        ),
        const SizedBox(height: 8),
        Text('Estos cambios también se aplican a tu informe por correo y Telegram.',
            textAlign: TextAlign.center, style: t.textTheme.bodySmall?.copyWith(color: t.colorScheme.onSurfaceVariant)),
      ]),
    );
  }
}

class _Section extends StatelessWidget {
  final IconData icon;
  final String title;
  final String subtitle;
  final bool enabled;
  final ValueChanged<bool> onChanged;
  final List<Widget> children;
  const _Section({required this.icon, required this.title, required this.subtitle, required this.enabled, required this.onChanged, required this.children});

  @override
  Widget build(BuildContext context) {
    final s = Theme.of(context).colorScheme;
    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(color: enabled ? s.primary : s.outlineVariant, width: enabled ? 1.6 : 1),
      ),
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            secondary: Icon(icon, color: enabled ? s.primary : s.onSurfaceVariant),
            title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
            subtitle: Text(subtitle),
            value: enabled,
            onChanged: onChanged,
          ),
          if (enabled) ...[const Divider(), const SizedBox(height: 8), ...children],
        ]),
      ),
    );
  }
}
