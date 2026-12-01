// Tests du système de notifications métier (APK Inspecteur).
// Couvre : réception/parsing, catégories, badge non-lu, marquage individuel
// et massif, persistance cache, consultation hors connexion, filtrage.
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:csar_inspector/models/app_notification.dart';
import 'package:csar_inspector/services/notification_cache.dart';

Map<String, dynamic> apiPayload({
  int id = 1,
  bool read = false,
  String type = 'instruction',
  int? operationId = 42,
}) =>
    {
      'id': id,
      'title': 'Nouvelle mission de contrôle',
      'message': 'OP-2026-000042 — vérification OP-2026-000042 assignée.',
      'category': type,
      'icon': 'assignment',
      'read': read,
      'action_url': '/inspecteur/operations/42',
      'operation_id': operationId,
      'operation_reference': operationId != null ? 'OP-2026-000042' : null,
      'movement_reference': null,
      'created_at': '2026-11-30 14:32:00',
      'created_at_human': 'il y a 2 heures',
    };

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('AppNotification — réception depuis l\'API Laravel', () {
    test('parsing complet d\'une notification reçue', () {
      final n = AppNotification.fromJson(apiPayload());
      expect(n.id, 1);
      expect(n.title, 'Nouvelle mission de contrôle');
      expect(n.category, 'instruction');
      expect(n.read, isFalse);
      expect(n.actionUrl, '/inspecteur/operations/42');
      expect(n.operationId, 42);
      expect(n.operationReference, 'OP-2026-000042');
      expect(n.createdAtHuman, 'il y a 2 heures');
    });

    test('toutes les catégories métier ont un libellé lisible', () {
      final labels = {
        'instruction': 'Instruction',
        'controle': 'Contrôle',
        'validation': 'Validation',
        'rejet': 'Rejet',
        'alerte': 'Alerte',
        'reception': 'Réception',
      };
      labels.forEach((cat, label) {
        final n = AppNotification.fromJson(apiPayload(type: cat));
        expect(n.categoryLabel, label);
      });
      // Catégorie inconnue → repli « Information », jamais de crash.
      final other = AppNotification.fromJson(apiPayload(type: 'inconnue'));
      expect(other.categoryLabel, 'Information');
    });

    test('notification sans opération (anomalie générale) : operationId null', () {
      final n = AppNotification.fromJson(apiPayload(operationId: null));
      expect(n.operationId, isNull);
      expect(n.operationReference, isNull);
    });

    test('operation_id en chaîne JSON est converti en entier', () {
      final payload = apiPayload();
      payload['operation_id'] = '42';
      expect(AppNotification.fromJson(payload).operationId, 42);
    });
  });

  group('Marquage lu / non lu', () {
    test('copyAsRead conserve toutes les données et passe read à true', () {
      final n = AppNotification.fromJson(apiPayload());
      final r = n.copyAsRead();
      expect(r.read, isTrue);
      expect(r.id, n.id);
      expect(r.operationId, n.operationId);
      expect(r.title, n.title);
      expect(r.createdAt, n.createdAt);
    });

    test('aller-retour JSON conserve l\'état de lecture', () {
      final n = AppNotification.fromJson(apiPayload(read: true));
      final restored = AppNotification.fromJson(n.toJson());
      expect(restored.read, isTrue);
      expect(restored.operationId, 42);
    });
  });

  group('NotificationCache — persistance et hors connexion', () {
    test('sauvegarde puis relecture : notifications et compteur persistés', () async {
      SharedPreferences.setMockInitialValues({});
      final list = [
        AppNotification.fromJson(apiPayload(id: 1)),
        AppNotification.fromJson(apiPayload(id: 2, read: true)),
      ];
      await NotificationCache.save(list, 1);

      final restored = await NotificationCache.read();
      expect(restored.length, 2);
      expect(restored[0].id, 1);
      expect(restored[0].read, isFalse);
      expect(restored[1].read, isTrue);
      expect(await NotificationCache.cachedUnreadCount(), 1);
    });

    test('persistance après fermeture/réouverture simulée de l\'app', () async {
      // Premier « démarrage » : écriture du cache.
      SharedPreferences.setMockInitialValues({});
      await NotificationCache.save([AppNotification.fromJson(apiPayload())], 1);
      // Simule la réouverture : les données écrites subsistent dans la même instance.
      final restored = await NotificationCache.read();
      expect(restored, isNotEmpty);
      expect(restored.first.title, 'Nouvelle mission de contrôle');
    });

    test('hors connexion : cache vide initial → liste vide sans crash', () async {
      SharedPreferences.setMockInitialValues({});
      expect(await NotificationCache.read(), isEmpty);
      expect(await NotificationCache.cachedUnreadCount(), 0);
    });

    test('cache corrompu → liste vide sans crash (robustesse)', () async {
      SharedPreferences.setMockInitialValues({'csar_notifications_cache_v1': '{json invalide'});
      expect(await NotificationCache.read(), isEmpty);
    });

    test('après « tout marquer lu » : compteur persisté à 0', () async {
      SharedPreferences.setMockInitialValues({});
      final list = [AppNotification.fromJson(apiPayload())];
      await NotificationCache.save(list, 1);
      // Simule le marquage massif effectué par l'écran.
      final allRead = [for (final n in list) n.copyAsRead()];
      await NotificationCache.save(allRead, 0);
      expect(await NotificationCache.cachedUnreadCount(), 0);
      expect((await NotificationCache.read()).every((n) => n.read), isTrue);
    });
  });

  group('Filtrage lu / non lu (logique de l\'écran)', () {
    test('le filtre non-lues exclut les notifications lues', () {
      final list = [
        AppNotification.fromJson(apiPayload(id: 1, read: false)),
        AppNotification.fromJson(apiPayload(id: 2, read: true)),
        AppNotification.fromJson(apiPayload(id: 3, read: false)),
      ];
      final unread = list.where((n) => !n.read).toList();
      final read = list.where((n) => n.read).toList();
      expect(unread.map((n) => n.id), [1, 3]);
      expect(read.map((n) => n.id), [2]);
      expect(unread.length, 2); // valeur du badge non-lu
    });
  });
}
