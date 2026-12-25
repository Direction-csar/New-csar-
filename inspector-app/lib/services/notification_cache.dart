import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/app_notification.dart';

/// Cache local des notifications métier — consultation hors connexion.
/// Les données proviennent toujours du serveur ; ce cache n'est qu'une
/// copie de la dernière synchronisation réussie.
class NotificationCache {
  static const _key = 'csar_notifications_cache_v1';
  static const _keyCount = 'csar_notifications_unread_v1';

  static Future<void> save(List<AppNotification> notifications, int unreadCount) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(
        _key,
        jsonEncode(notifications.map((n) => n.toJson()).toList()),
      );
      await prefs.setInt(_keyCount, unreadCount);
    } catch (_) {}
  }

  static Future<List<AppNotification>> read() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_key);
      if (raw == null) return [];
      return (jsonDecode(raw) as List)
          .map((e) => AppNotification.fromJson(e as Map<String, dynamic>))
          .toList();
    } catch (_) {
      return [];
    }
  }

  static Future<int> cachedUnreadCount() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      return prefs.getInt(_keyCount) ?? 0;
    } catch (_) {
      return 0;
    }
  }
}
