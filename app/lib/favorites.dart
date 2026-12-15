import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'models.dart';

/// Oportunidades guardadas en el celular («Mis favoritos»). Un día antes de que cierren, la app avisa.
class Favorites {
  static const _key = 'favoritos';
  static const _remindedKey = 'favoritos_recordados';

  /// Cambia cada vez que se agrega o quita uno (las pantallas se redibujan).
  static final ValueNotifier<Map<String, FeedItem>> items = ValueNotifier({});

  static Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_key);
    final map = <String, FeedItem>{};
    if (raw != null) {
      try {
        for (final e in (jsonDecode(raw) as Map<String, dynamic>).entries) {
          map[e.key] = FeedItem.fromJson(e.value as Map<String, dynamic>);
        }
      } catch (_) {}
    }
    items.value = map;
  }

  static bool has(String id) => items.value.containsKey(id);

  static Future<void> toggle(FeedItem item) async {
    final map = {...items.value};
    if (map.remove(item.id) == null) map[item.id] = item;
    items.value = map;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_key, jsonEncode({for (final e in map.entries) e.key: e.value.raw}));
  }

  /// Favoritos que cierran en las próximas 24 horas y aún no se recordaron (cada uno una sola vez).
  static Future<List<FeedItem>> dueForReminder() async {
    await load();
    final prefs = await SharedPreferences.getInstance();
    final reminded = prefs.getStringList(_remindedKey) ?? const [];
    final now = DateTime.now();
    final due = items.value.values.where((i) {
      final c = i.closes;
      return c != null && c.isAfter(now) && c.difference(now).inHours < 24 && !reminded.contains(i.id);
    }).toList();
    if (due.isNotEmpty) {
      await prefs.setStringList(_remindedKey, [...reminded, ...due.map((i) => i.id)].take(500).toList());
    }
    return due;
  }
}
