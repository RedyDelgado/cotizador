import 'dart:io';

import 'package:flutter/widgets.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:workmanager/workmanager.dart';

import 'api.dart';
import 'favorites.dart';
import 'models.dart';
import 'push.dart';
import 'widgets.dart';

/// Avisos en el teléfono. Lo principal llega por push (push.dart) apenas el bot encuentra algo; además, en Android
/// la app revisa sola cada 15 minutos (por si el push no llegó) y recuerda los favoritos que cierran en 24 horas.
class Notifier {
  static final _plugin = FlutterLocalNotificationsPlugin();
  static const _lastKey = 'ultimo_resumen_avisado';
  static const _task = 'revisar-novedades';
  static bool _ready = false;

  /// El mismo canal que usa el panel en sus avisos push: importancia máxima (suena y aparece arriba, como WhatsApp).
  static const _novedades = AndroidNotificationDetails('novedades', 'Novedades',
      channelDescription: 'Cotizaciones y empleos nuevos', importance: Importance.max, priority: Priority.high,
      playSound: true, enableVibration: true, ticker: 'NEOESTADO');
  static const _recordatorios = AndroidNotificationDetails('recordatorios', 'Favoritos por cerrar',
      channelDescription: 'Un día antes de que cierre algo que guardaste', importance: Importance.high, priority: Priority.high);

  static Future<void> init() async {
    if (_ready) return;
    await _plugin.initialize(
      settings: const InitializationSettings(
        android: AndroidInitializationSettings('@drawable/ic_notificacion'),
        iOS: DarwinInitializationSettings(),
      ),
    );
    final android = _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await android?.createNotificationChannel(const AndroidNotificationChannel('novedades', 'Novedades',
        description: 'Cotizaciones y empleos nuevos', importance: Importance.max, playSound: true, enableVibration: true));
    await android?.createNotificationChannel(const AndroidNotificationChannel('recordatorios', 'Favoritos por cerrar',
        description: 'Un día antes de que cierre algo que guardaste', importance: Importance.high));
    _ready = true;
  }

  /// Pide permiso para avisar, activa el push y programa la revisión en segundo plano (Android).
  static Future<void> enable() async {
    await init();
    await _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()?.requestNotificationsPermission();
    await _plugin
        .resolvePlatformSpecificImplementation<IOSFlutterLocalNotificationsPlugin>()
        ?.requestPermissions(alert: true, badge: true, sound: true);
    await Push.start();
    if (Platform.isAndroid) {
      await Workmanager().initialize(callbackDispatcher);
      await Workmanager().registerPeriodicTask(
        _task,
        _task,
        frequency: const Duration(minutes: 15), // lo mínimo que permite Android
        constraints: Constraints(networkType: NetworkType.connected),
        existingWorkPolicy: ExistingPeriodicWorkPolicy.update,
      );
    }
  }

  static Future<void> disable() async {
    await Push.stop();
    if (Platform.isAndroid) await Workmanager().cancelAll();
  }

  static Future<void> show(String title, String body, {int id = 1, bool reminder = false}) async {
    await init();
    await _plugin.show(
      id: id,
      title: title,
      body: body,
      notificationDetails: NotificationDetails(
        android: reminder ? _recordatorios : _novedades,
        iOS: const DarwinNotificationDetails(presentSound: true),
      ),
    );
  }

  /// Marca este resumen como ya visto (la app lo mostró): no se avisa de nuevo.
  static Future<void> markSeen(Feed feed) async {
    final g = feed.generatedAt;
    if (g == null) return;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_lastKey, g.toIso8601String());
  }

  /// Revisa si hay un resumen nuevo con novedades (avisa una sola vez por resumen) y los favoritos por cerrar.
  static Future<void> checkAndNotify() async {
    for (final f in await Favorites.dueForReminder()) {
      await show('Cierra mañana: ${oracion(f.title)}', [nombrePropio(f.entity), if (f.closes != null) 'Cierra ${fechaHora(f.closes!)}'].join(' · '),
          id: 1000 + f.id.hashCode % 100000, reminder: true);
    }
    if (await Api.instance.token() == null) return;
    final Feed feed;
    try {
      feed = await Api.instance.feed();
    } catch (_) {
      return;
    }
    final g = feed.generatedAt;
    if (g == null) return;
    final prefs = await SharedPreferences.getInstance();
    if (prefs.getString(_lastKey) == g.toIso8601String()) return;
    await prefs.setString(_lastKey, g.toIso8601String());
    final compras = feed.purchases.where((i) => i.isNew).length;
    final empleos = feed.jobs.where((i) => i.isNew).length;
    if (compras + empleos == 0) return;
    final partes = [
      if (compras > 0) '$compras ${compras == 1 ? 'oportunidad nueva' : 'oportunidades nuevas'}',
      if (empleos > 0) '$empleos ${empleos == 1 ? 'oferta de empleo nueva' : 'ofertas de empleo nuevas'}',
    ];
    await show(partes.join(' y '), 'Toca para verlas en NEOESTADO');
  }
}

@pragma('vm:entry-point')
void callbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    WidgetsFlutterBinding.ensureInitialized();
    await initializeDateFormatting('es');
    await Notifier.checkAndNotify();
    return true;
  });
}
