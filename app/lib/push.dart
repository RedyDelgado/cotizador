import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import 'api.dart';
import 'background.dart';

/// Con la app cerrada, el aviso lo muestra el sistema (como WhatsApp); aquí no hay nada que hacer.
@pragma('vm:entry-point')
Future<void> _enSegundoPlano(RemoteMessage message) async {}

/// Avisos push con Firebase: el panel avisa apenas el bot encuentra algo nuevo para este suscriptor.
/// Si Firebase no está disponible (p. ej. iOS sin configurar), la app sigue revisando sola (background.dart).
class Push {
  static String? _token;
  static bool _started = false;

  /// Se llama cuando llega un aviso con la app abierta o el usuario lo toca: la pantalla recarga.
  static VoidCallback? onNews;

  static Future<void> start() async {
    try {
      if (!_started) {
        await Firebase.initializeApp();
        FirebaseMessaging.onBackgroundMessage(_enSegundoPlano);
        FirebaseMessaging.onMessage.listen((m) {
          final n = m.notification;
          if (n != null) Notifier.show(n.title ?? 'NEOESTADO', n.body ?? ''); // con la app abierta el sistema no lo muestra
          onNews?.call();
        });
        FirebaseMessaging.onMessageOpenedApp.listen((_) => onNews?.call());
        FirebaseMessaging.instance.onRegistered.listen(_register); // el token llega aquí (y cada vez que cambia)
        _started = true;
      }
      final fm = FirebaseMessaging.instance;
      await fm.requestPermission();
      await fm.register();
    } catch (e) {
      debugPrint('Avisos push no disponibles: $e');
    }
  }

  static Future<void> _register(String token) async {
    _token = token;
    try {
      await Api.instance.registerDevice(token);
    } catch (_) {
      // se reintenta al volver a abrir la app
    }
  }

  /// Al cerrar sesión: este celular deja de recibir avisos de esa cuenta.
  static Future<void> stop() async {
    try {
      final token = _token;
      if (token != null) await Api.instance.forgetDevice(token);
      if (_started) await FirebaseMessaging.instance.unregister();
    } catch (_) {}
    _token = null;
  }
}
