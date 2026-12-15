import 'package:material_ui/material_ui.dart';

import '../api.dart';
import '../background.dart';
import '../favorites.dart';
import '../push.dart';
import '../config.dart';
import '../models.dart';
import '../theme.dart';
import '../widgets.dart';
import 'about_screen.dart';
import 'preferences_screen.dart';

/// Lo último que el bot encontró, separado en Cotizaciones y Empleos según lo que eligió.
class HomeScreen extends StatefulWidget {
  final Account account;
  final Future<void> Function() onLogout;
  const HomeScreen({super.key, required this.account, required this.onLogout});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> with WidgetsBindingObserver {
  late Account _account = widget.account;
  Feed? _feed;
  String? _error;
  bool _inactive = false;
  bool _loading = true;
  bool _onlyNew = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    Push.onNews = () => _load(quiet: true); // llegó un aviso: se recarga
    Favorites.load();
    _load();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    Push.onNews = null;
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _load(quiet: true);
  }

  Future<void> _load({bool quiet = false}) async {
    if (!quiet) setState(() => _loading = true);
    try {
      final feed = await Api.instance.feed();
      final account = await Api.instance.me();
      await Notifier.markSeen(feed);
      setState(() {
        _feed = feed;
        _account = account;
        _error = null;
        _inactive = false;
      });
    } on ApiException catch (e) {
      if (e.unauthorized) {
        await widget.onLogout();
        return;
      }
      setState(() {
        _inactive = e.notActive;
        _error = e.message;
        if (e.notActive && e.body['account'] is Map<String, dynamic>) {
          _account = Account.fromJson(e.body['account'] as Map<String, dynamic>);
        }
      });
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openPreferences() async {
    final updated = await Navigator.push<Account>(context, MaterialPageRoute(builder: (_) => PreferencesScreen(account: _account)));
    if (updated != null) {
      setState(() => _account = updated);
      _load(quiet: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = _account.preferences;
    final tabs = <(String, IconData, List<FeedItem>, bool)>[
      if (p.purchasesEnabled) ('Cotizaciones', Icons.request_quote_outlined, _feed?.purchases ?? const [], false),
      if (p.jobsEnabled) ('Empleos', Icons.work_outline, _feed?.jobs ?? const [], true),
      ('Guardados', Icons.bookmark_border, const <FeedItem>[], false),
    ];
    return DefaultTabController(
      length: tabs.length,
      child: Scaffold(
        appBar: AppBar(
          title: const Brand(subtitle: 'Compras públicas y empleo'),
          centerTitle: false,
          actions: [
            IconButton(tooltip: 'Actualizar', onPressed: _loading ? null : _load, icon: const Icon(Icons.refresh)),
            IconButton(tooltip: 'Qué quiero recibir', onPressed: _openPreferences, icon: const Icon(Icons.tune)),
            PopupMenuButton<String>(
              onSelected: (v) async {
                if (v == 'acerca') await AboutScreen.open(context);
                if (v == 'salir') await widget.onLogout();
              },
              itemBuilder: (_) => [
                PopupMenuItem(enabled: false, child: Text(_account.emails.isNotEmpty ? _account.emails.first : _account.name)),
                const PopupMenuItem(value: 'acerca', child: Text('Acerca de NEOESTADO')),
                const PopupMenuItem(value: 'salir', child: Text('Cerrar sesión')),
              ],
            ),
          ],
          bottom: tabs.length > 1 && !_inactive
              ? TabBar(tabs: [
                  for (final t in tabs)
                    Tab(
                      // lo nuevo, como globo sobre el ícono (el texto no se corta)
                      icon: Badge(
                        isLabelVisible: t.$3.any((i) => i.isNew),
                        label: Text('${t.$3.where((i) => i.isNew).length}'),
                        child: Icon(t.$2),
                      ),
                      text: t.$1,
                    ),
                ])
              : null,
        ),
        body: _loading && _feed == null
            ? const Center(child: CircularProgressIndicator())
            : Column(children: [
                _StatusBanner(account: _account, feed: _feed),
                Expanded(
                  child: _inactive
                      ? _Inactive(account: _account, message: _error ?? '', onRetry: _load)
                      : _error != null && _feed == null
                          ? _Message(icon: Icons.cloud_off, text: _error!, action: 'Reintentar', onAction: _load)
                          : !p.purchasesEnabled && !p.jobsEnabled
                              ? _Message(icon: Icons.tune, text: 'Elige qué quieres recibir.', action: 'Configurar', onAction: _openPreferences)
                              : TabBarView(children: [
                                  for (final t in tabs)
                                    if (t.$1 == 'Guardados')
                                      const _Saved()
                                    else
                                    _ItemList(
                                      items: t.$3,
                                      job: t.$4,
                                      onlyNew: _onlyNew,
                                      onToggleNew: (v) => setState(() => _onlyNew = v),
                                      onRefresh: _load,
                                      pending: _feed?.pending == true,
                                      checked: _feed?.generatedAt != null,
                                    ),
                                ]),
                ),
              ]),
      ),
    );
  }
}

class _StatusBanner extends StatelessWidget {
  final Account account;
  final Feed? feed;
  const _StatusBanner({required this.account, required this.feed});

  @override
  Widget build(BuildContext context) {
    final s = Theme.of(context).colorScheme;
    final (color, text) = switch (account.status) {
      'ok' => (Marca.v800, 'Servicio vigente hasta el ${fechaLarga(account.paidUntil!)}'),
      'expiring' => (
          Marca.ambar,
          account.daysLeft == 0 ? 'Hoy es tu último día de servicio' : 'Te quedan ${account.daysLeft} días (hasta el ${fechaCorta(account.paidUntil!)})'
        ),
      'paused' => (s.error, 'Tu servicio está en pausa'),
      'expired' => (s.error, 'Tu servicio venció el ${fechaLarga(account.paidUntil!)}'),
      _ => (s.error, 'Aún no tienes un pago registrado'),
    };
    final g = feed?.generatedAt;
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(color: account.status == 'ok' ? Marca.v50 : color.withValues(alpha: .07), border: const Border(bottom: BorderSide(color: Marca.linea))),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(text, style: TextStyle(color: color, fontWeight: FontWeight.w600)),
        if (g != null && account.active)
          Text('Última revisión: ${fechaHora(g)}', style: Theme.of(context).textTheme.bodySmall?.copyWith(color: s.onSurfaceVariant)),
      ]),
    );
  }
}

class _ItemList extends StatelessWidget {
  final List<FeedItem> items;
  final bool job;
  final bool onlyNew;
  final bool pending;
  final bool checked;
  final ValueChanged<bool> onToggleNew;
  final Future<void> Function() onRefresh;
  const _ItemList({required this.items, required this.job, required this.onlyNew, required this.onToggleNew, required this.onRefresh, required this.pending, required this.checked});

  @override
  Widget build(BuildContext context) {
    final shown = onlyNew ? items.where((i) => i.isNew).toList() : items;
    // agrupado por búsqueda (palabra, entidad o región), en el orden en que llegó
    final groups = <String, List<FeedItem>>{};
    for (final i in shown) {
      groups.putIfAbsent(i.group, () => []).add(i);
    }
    final t = Theme.of(context);
    return RefreshIndicator(
      onRefresh: onRefresh,
      child: ListView(
        padding: const EdgeInsets.only(bottom: 24),
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
            child: Row(children: [
              FilterChip(label: const Text('Solo lo nuevo'), selected: onlyNew, onSelected: onToggleNew),
              const Spacer(),
              Text('${shown.length} ${job ? 'ofertas' : 'oportunidades'}', style: t.textTheme.bodySmall),
            ]),
          ),
          if (pending)
            const Padding(
              padding: EdgeInsets.fromLTRB(16, 12, 16, 0),
              child: Text('Estamos preparando tus resultados con tu nueva configuración; llegan en unos minutos.'),
            ),
          if (shown.isEmpty)
            Padding(
              padding: const EdgeInsets.all(32),
              child: Text(
                items.isEmpty && checked
                    ? 'Hoy no hay ${job ? 'ofertas' : 'oportunidades'} que coincidan con lo que elegiste. Volvemos a revisar mañana a las 7:00.'
                    : items.isEmpty
                    ? 'Aún no hay resultados. Cada mañana a las 7:00 revisamos los portales y aquí verás lo que coincide con lo que elegiste.'
                    : 'Nada nuevo desde la última revisión.',
                textAlign: TextAlign.center,
              ),
            ),
          for (final g in groups.entries) ...[
            if (g.key.isNotEmpty)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 4),
                child: Text('${g.key} · ${g.value.length}', style: t.textTheme.titleSmall?.copyWith(color: t.colorScheme.primary)),
              ),
            for (final i in g.value) ItemCard(item: i, job: job),
          ],
        ],
      ),
    );
  }
}

/// Lo que guardó en este celular, lo que cierra antes primero.
class _Saved extends StatelessWidget {
  const _Saved();

  @override
  Widget build(BuildContext context) => ValueListenableBuilder(
        valueListenable: Favorites.items,
        builder: (context, map, _) {
          final items = map.values.toList()
            ..sort((a, b) => (a.closes ?? DateTime(2100)).compareTo(b.closes ?? DateTime(2100)));
          if (items.isEmpty) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(32),
                child: Text('Toca «Guardar» en una oportunidad u oferta para tenerla aquí. Te avisamos un día antes de que cierre.',
                    textAlign: TextAlign.center),
              ),
            );
          }
          return ListView(padding: const EdgeInsets.only(top: 8, bottom: 24), children: [
            for (final i in items) ItemCard(item: i, job: i.salary.isNotEmpty || i.source == 'SERVIR' || i.source.contains('Empleo')),
          ]);
        },
      );
}

class _Inactive extends StatelessWidget {
  final Account account;
  final String message;
  final Future<void> Function() onRetry;
  const _Inactive({required this.account, required this.message, required this.onRetry});

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context);
    return ListView(padding: const EdgeInsets.all(28), children: [
      Icon(Icons.lock_clock_outlined, size: 56, color: t.colorScheme.primary),
      const SizedBox(height: 16),
      Text(message, textAlign: TextAlign.center, style: t.textTheme.titleMedium),
      const SizedBox(height: 12),
      if (account.status != 'paused')
        Text(
          'La suscripción cuesta ${account.currency} ${account.price} por ${account.daysPerPayment} días (Yape, Plin o transferencia). '
          'Apenas registremos tu pago verás aquí tus resultados.',
          textAlign: TextAlign.center,
        ),
      const SizedBox(height: 20),
      if (Config.whatsapp.isNotEmpty)
        FilledButton.icon(
          onPressed: () => openUrl(context, 'https://wa.me/${Config.whatsapp}?text=${Uri.encodeComponent('Hola, quiero renovar mi servicio de NEOESTADO')}'),
          icon: const Icon(Icons.chat_outlined),
          label: const Text('Renovar por WhatsApp'),
        ),
      TextButton(onPressed: onRetry, child: const Text('Ya pagué, volver a revisar')),
    ]);
  }
}

class _Message extends StatelessWidget {
  final IconData icon;
  final String text;
  final String action;
  final VoidCallback onAction;
  const _Message({required this.icon, required this.text, required this.action, required this.onAction});

  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.all(28),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Icon(icon, size: 48, color: Theme.of(context).colorScheme.primary),
            const SizedBox(height: 12),
            Text(text, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            FilledButton.tonal(onPressed: onAction, child: Text(action)),
          ]),
        ),
      );
}
