import 'dart:io';

import 'package:flutter/widgets.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:workmanager/workmanager.dart';

import 'api.dart';
import 'models.dart';

/// Avisos en el teléfono cuando el bot dejó novedades. En Android se revisa en segundo plano cada pocas horas;
/// en iOS, al abrir la app.
class Notifier {
  static final _plugin = FlutterLocalNotificationsPlugin();
  static const _lastKey = 'ultimo_resumen_avisado';
  static const _task = 'revisar-novedades';
  static bool _ready = false;

  static Future<void> init() async {
    if (_ready) return;
    await _plugin.initialize(
      settings: const InitializationSettings(
        android: AndroidInitializationSettings('@mipmap/ic_launcher'),
        iOS: DarwinInitializationSettings(),
      ),
    );
    _ready = true;
  }

  /// Pide permiso para avisar (Android 13+ e iOS) y programa la revisión en segundo plano (Android).
  static Future<void> enable() async {
    await init();
    await _plugin.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>()?.requestNotificationsPermission();
    await _plugin
        .resolvePlatformSpecificImplementation<IOSFlutterLocalNotificationsPlugin>()
        ?.requestPermissions(alert: true, badge: true, sound: true);
    if (Platform.isAndroid) {
      await Workmanager().initialize(callbackDispatcher);
      await Workmanager().registerPeriodicTask(
        _task,
        _task,
        frequency: const Duration(hours: 2),
        constraints: Constraints(networkType: NetworkType.connected),
        existingWorkPolicy: ExistingPeriodicWorkPolicy.keep,
      );
    }
  }

  static Future<void> disable() async {
    if (Platform.isAndroid) await Workmanager().cancelAll();
  }

  /// Marca este resumen como ya visto (la app lo mostró): no se avisa de nuevo.
  static Future<void> markSeen(Feed feed) async {
    final g = feed.generatedAt;
    if (g == null) return;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_lastKey, g.toIso8601String());
  }

  /// Revisa si hay un resumen nuevo con novedades y avisa una sola vez por resumen.
  static Future<void> checkAndNotify() async {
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
      if (compras > 0) '$compras ${compras == 1 ? 'cotización o proceso nuevo' : 'cotizaciones y procesos nuevos'}',
      if (empleos > 0) '$empleos ${empleos == 1 ? 'empleo nuevo' : 'empleos nuevos'}',
    ];
    await init();
    await _plugin.show(
      id: 1,
      title: 'NEOESTADO: tienes novedades',
      body: partes.join(' y '),
      notificationDetails: const NotificationDetails(
        android: AndroidNotificationDetails('novedades', 'Novedades',
            channelDescription: 'Cotizaciones y empleos nuevos', importance: Importance.high, priority: Priority.high),
        iOS: DarwinNotificationDetails(),
      ),
    );
  }
}

@pragma('vm:entry-point')
void callbackDispatcher() {
  Workmanager().executeTask((task, inputData) async {
    WidgetsFlutterBinding.ensureInitialized();
    await Notifier.checkAndNotify();
    return true;
  });
}
