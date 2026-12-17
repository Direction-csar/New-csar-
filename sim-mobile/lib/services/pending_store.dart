import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';

/// File d'attente hors-ligne des fiches à synchroniser.
class PendingStore {
  static const _key = 'pending_fiches';

  static Future<List<Map<String, dynamic>>> all() async {
    final raw = (await SharedPreferences.getInstance()).getString(_key);
    if (raw == null) return [];
    return (jsonDecode(raw) as List).cast<Map<String, dynamic>>();
  }

  static Future<int> count() async => (await all()).length;

  static Future<void> add(Map<String, dynamic> fiche) async {
    final list = await all();
    list.removeWhere((f) => f['client_uuid'] == fiche['client_uuid']);
    list.add(fiche);
    await _save(list);
  }

  static Future<void> remove(String clientUuid) async {
    final list = await all();
    list.removeWhere((f) => f['client_uuid'] == clientUuid);
    await _save(list);
  }

  static Future<void> _save(List<Map<String, dynamic>> list) async {
    await (await SharedPreferences.getInstance())
        .setString(_key, jsonEncode(list));
  }
}
