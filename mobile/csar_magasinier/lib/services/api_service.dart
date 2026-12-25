import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:http/http.dart' as http;
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import '../models/warehouse.dart';
import '../models/product.dart';
import '../models/mission.dart';
import '../models/stock_operation.dart';
import '../models/app_notification.dart';
import '../models/aid_ticket.dart';
import 'database_service.dart';

class ApiService {
  static const String _apiHost = String.fromEnvironment(
    'API_HOST',
    defaultValue: 'https://www.csar.sn',
  );
  static const String baseUrl = '$_apiHost/api/warehouse/v1';
  static const String distributionBaseUrl = '$_apiHost/mobile/v1/distribution';
  static const _storage = FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: false),
    iOptions: IOSOptions(accessibility: KeychainAccessibility.first_unlock),
  );
  static const Duration _timeout = Duration(seconds: 20);

  /// Appelé quand le serveur répond 401 (session expirée ou révoquée).
  static void Function()? onUnauthorized;

  static Future<http.Response> _get(Uri uri, {Map<String, String>? headers}) async {
    final response = await http.get(uri, headers: headers).timeout(_timeout);
    await _checkUnauthorized(response, headers);
    return response;
  }

  static Future<http.Response> _post(Uri uri, {Map<String, String>? headers, Object? body}) async {
    final response = await http.post(uri, headers: headers, body: body).timeout(_timeout);
    await _checkUnauthorized(response, headers);
    return response;
  }

  static Future<void> _checkUnauthorized(http.Response response, Map<String, String>? headers) async {
    if (response.statusCode == 401 && (headers?.containsKey('Authorization') ?? false)) {
      await clearToken();
      onUnauthorized?.call();
    }
  }

  static Future<String?> getToken() async {
    try {
      return await _storage.read(key: 'auth_token').timeout(const Duration(seconds: 5));
    } catch (_) {
      try {
        await _storage.deleteAll();
      } catch (_) {}
      return null;
    }
  }

  static Future<void> setToken(String token) async {
    await _storage.write(key: 'auth_token', value: token);
  }

  static Future<void> clearToken() async {
    try {
      await _storage.delete(key: 'auth_token');
    } catch (_) {}
  }

  static Future<bool> hasConnection() async {
    try {
      final addresses = await InternetAddress.lookup('csar.sn')
          .timeout(const Duration(seconds: 5));
      return addresses.isNotEmpty && addresses.first.rawAddress.isNotEmpty;
    } catch (_) {
      return false;
    }
  }

  static Map<String, String> _headers(String? token) {
    final h = {'Content-Type': 'application/json', 'Accept': 'application/json'};
    if (token != null) h['Authorization'] = 'Bearer $token';
    return h;
  }

  // AUTH
  static Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await _post(
      Uri.parse('$baseUrl/login'),
      headers: _headers(null),
      body: jsonEncode({'email': email, 'password': password}),
    );

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      await setToken(data['token']);
      return {'success': true, 'user': data['user']};
    }
    return {'success': false, 'message': jsonDecode(response.body)['message'] ?? 'Erreur de connexion'};
  }

  // MAGASINS
  static Future<List<Warehouse>> getWarehouses() async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/warehouses'),
      headers: _headers(token),
    );

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return (data as List).map((e) => Warehouse.fromJson(e)).toList();
    }
    throw Exception('Erreur chargement magasins');
  }

  // FICHE DE STOCK
  static Future<Map<String, dynamic>> getStockSheet(int warehouseId, {String? dateFrom, String? dateTo}) async {
    final token = await getToken();
    final uri = Uri.parse('$baseUrl/warehouses/$warehouseId/sheet').replace(
      queryParameters: {
        if (dateFrom != null) 'date_from': dateFrom,
        if (dateTo != null) 'date_to': dateTo,
      },
    );
    final response = await _get(uri, headers: _headers(token));

    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    }
    throw Exception('Erreur chargement fiche de stock');
  }

  // MOUVEMENT
  static Future<Map<String, dynamic>> createMovement(Map<String, dynamic> data) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/movements'),
      headers: _headers(token),
      body: jsonEncode(data),
    );

    if (response.statusCode == 200 || response.statusCode == 201) {
      return {'success': true, 'data': jsonDecode(response.body)};
    }
    return {'success': false, 'message': jsonDecode(response.body)['message'] ?? 'Erreur'};
  }

  // SYNCHRONISATION BATCH
  static Future<Map<String, dynamic>> syncMovements(List<Map<String, dynamic>> movements) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/sync'),
      headers: _headers(token),
      body: jsonEncode({'movements': movements}),
    );

    if (response.statusCode == 200) {
      return {'success': true, 'data': jsonDecode(response.body)};
    }
    return {'success': false, 'message': jsonDecode(response.body)['message'] ?? 'Erreur sync'};
  }

  // PRODUITS — catalogue officiel unique.
  // En ligne : récupère le catalogue serveur et met à jour le cache local.
  // Hors ligne : retourne le dernier catalogue synchronisé (jamais de
  // création locale de produit).
  static Future<List<Product>> getProducts() async {
    try {
      final token = await getToken();
      final response = await _get(
        Uri.parse('$baseUrl/products'),
        headers: _headers(token),
      );

      if (response.statusCode == 200) {
        final data = jsonDecode(response.body);
        final products = (data['products'] as List).map((e) => Product.fromJson(e)).toList();
        try {
          await DatabaseService.saveProducts(products);
        } catch (_) {}
        return products;
      }
    } catch (_) {
      // pas de réseau / serveur injoignable → repli cache local
    }

    final cached = await DatabaseService.getCachedProducts();
    if (cached.isNotEmpty) {
      return cached;
    }
    throw Exception('Catalogue produits indisponible hors connexion. Synchronisez une première fois.');
  }

  // TRANSFERT INTER-MAGASIN
  static Future<Map<String, dynamic>> createTransfer(Map<String, dynamic> data) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/transfers'),
      headers: _headers(token),
      body: jsonEncode(data),
    );

    if (response.statusCode == 200 || response.statusCode == 201) {
      return {'success': true, 'data': jsonDecode(response.body)};
    }
    return {'success': false, 'message': jsonDecode(response.body)['message'] ?? 'Erreur transfert'};
  }

  // INVENTAIRE PHYSIQUE
  static Future<Map<String, dynamic>> createInventory(Map<String, dynamic> data) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/inventory'),
      headers: _headers(token),
      body: jsonEncode(data),
    );

    if (response.statusCode == 201) {
      return {'success': true, 'data': jsonDecode(response.body)};
    }
    return {'success': false, 'message': jsonDecode(response.body)['message'] ?? 'Erreur inventaire'};
  }

  // ÉTAT DU STOCK
  static Future<Map<String, dynamic>> getStockStatus(int warehouseId) async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/stock-status?warehouse_id=$warehouseId'),
      headers: _headers(token),
    );

    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    }
    throw Exception('Erreur état du stock');
  }

  // ALERTES SEUIL
  static Future<Map<String, dynamic>> getAlerts({int threshold = 100}) async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/alerts?threshold=$threshold'),
      headers: _headers(token),
    );

    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    }
    throw Exception('Erreur alertes');
  }

  // REÇU
  static Future<Map<String, dynamic>> getReceipt(String reference) async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/receipt/$reference'),
      headers: _headers(token),
    );

    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    }
    throw Exception('Reçu non trouvé');
  }

  // STATS
  static Future<Map<String, dynamic>> getStats() async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/stats'),
      headers: _headers(token),
    );

    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    }
    throw Exception('Erreur stats');
  }

  // MISSIONS DE SORTIE (affectées par le DTL)
  // KITS D'AIDE DES DEMANDEURS (tickets émis par le DTL)
  static Future<List<AidTicket>> getAidTickets() async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/aid-tickets'),
      headers: _headers(token),
    );

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return ((data['data'] as List?) ?? [])
          .map((e) => AidTicket.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    }
    throw Exception('Erreur chargement des kits');
  }

  /// Le magasinier a préparé le kit : il le marque « prêt ».
  static Future<Map<String, dynamic>> markAidTicketReady(int id) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/aid-tickets/$id/ready'),
      headers: _headers(token),
    );
    final body = jsonDecode(response.body);
    if (response.statusCode == 200) {
      return {'success': true, 'message': body['message'] ?? 'Kit marqué prêt.'};
    }
    return {'success': false, 'message': body['message'] ?? 'Erreur'};
  }

  /// Annule le marquage « prêt » (erreur de manipulation).
  static Future<Map<String, dynamic>> unmarkAidTicketReady(int id) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/aid-tickets/$id/unready'),
      headers: _headers(token),
    );
    final body = jsonDecode(response.body);
    if (response.statusCode == 200) {
      return {'success': true, 'message': body['message'] ?? 'Marquage retiré.'};
    }
    return {'success': false, 'message': body['message'] ?? 'Erreur'};
  }

  // SCAN DE REMISE DU KIT — API distribution (le même jeton Sanctum y est accepté).
  // Étape 1 : vérification sans effet de bord, renvoie l'aperçu à confirmer.
  static Future<Map<String, dynamic>> verifyAidTicketScan(String qrToken) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$distributionBaseUrl/tickets/$qrToken/verify'),
      headers: _headers(token),
    );
    final body = jsonDecode(response.body);
    return {
      'success': body['success'] == true,
      'message': body['message'] ?? '',
      'data': body['data'],
    };
  }

  // Étape 2 : confirmation de la remise (un seul scan gagnant, côté serveur).
  static Future<Map<String, dynamic>> collectAidKit(String qrToken, {String? location}) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$distributionBaseUrl/tickets/$qrToken/collect'),
      headers: _headers(token),
      body: jsonEncode({if (location != null) 'location': location}),
    );
    final body = jsonDecode(response.body);
    return {
      'success': body['success'] == true,
      'message': body['message'] ?? '',
      'data': body['data'],
    };
  }

  static Future<List<Mission>> getMissions({String? status}) async {
    final token = await getToken();
    final uri = Uri.parse('$baseUrl/missions').replace(
      queryParameters: {if (status != null) 'status': status},
    );
    final response = await _get(uri, headers: _headers(token));

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return (data['missions'] as List)
          .map((e) => Mission.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    }
    throw Exception('Erreur chargement missions');
  }

  // OPÉRATIONS DE STOCK (circuit DG → DTL → Inspecteur → Magasinier)
  static Future<List<StockOperation>> getOperations({String? status}) async {
    final token = await getToken();
    final uri = Uri.parse('$baseUrl/operations').replace(
      queryParameters: {if (status != null) 'status': status},
    );
    final response = await _get(uri, headers: _headers(token));

    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return (data['operations'] as List)
          .map((e) => StockOperation.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    }
    throw Exception('Erreur chargement opérations');
  }

  static Future<StockOperation> getOperation(int id) async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/operations/$id'),
      headers: _headers(token),
    );
    if (response.statusCode == 200) {
      return StockOperation.fromJson(
          Map<String, dynamic>.from(jsonDecode(response.body)['operation']));
    }
    throw Exception('Opération introuvable');
  }

  /// Enregistre l'opération réelle exécutée. Le mouvement reste
  /// 'en_attente' jusqu'à la vérification de l'inspecteur.
  /// `clientRef` garantit l'idempotence en cas de retry réseau.
  static Future<Map<String, dynamic>> executeOperation(
    int id,
    Map<String, dynamic> data,
  ) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/operations/$id/execute'),
      headers: _headers(token),
      body: jsonEncode(data),
    );

    if (response.statusCode == 200) {
      return {'success': true, 'data': jsonDecode(response.body)};
    }
    return {
      'success': false,
      'message': jsonDecode(response.body)['message'] ?? 'Erreur exécution'
    };
  }

  // MOUVEMENTS DIRECTS EN ATTENTE (entrées/sorties/transferts/inventaires
  // saisis via Web, APK ou sync hors ligne — vérification inspecteur requise)
  static Future<List<Map<String, dynamic>>> getPendingMovements() async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/pending-movements'),
      headers: _headers(token),
    );
    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return (data['movements'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
    }
    throw Exception('Erreur chargement mouvements en attente');
  }

  /// Confirme la réception physique d'une jambe « in » de transfert
  /// (magasin destinataire). Idempotent côté serveur.
  static Future<Map<String, dynamic>> confirmTransferReceipt(int movementId) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/pending-movements/$movementId/confirm-receipt'),
      headers: _headers(token),
    );
    final body = jsonDecode(response.body);
    if (response.statusCode == 200) {
      return {'success': true, 'message': body['message']};
    }
    return {'success': false, 'message': body['message'] ?? 'Erreur confirmation réception'};
  }

  // Clôturer une mission avec justificatif (référence de mouvement sortie)
  static Future<Map<String, dynamic>> reportMission(
    int missionId, {
    String? movementReference,
    required String report,
  }) async {
    final token = await getToken();
    final response = await _post(
      Uri.parse('$baseUrl/missions/$missionId/report'),
      headers: _headers(token),
      body: jsonEncode({
        'report': report,
        if (movementReference != null && movementReference.isNotEmpty)
          'movement_reference': movementReference,
      }),
    );

    if (response.statusCode == 200) {
      return {'success': true, 'message': jsonDecode(response.body)['message']};
    }
    return {
      'success': false,
      'message': jsonDecode(response.body)['message'] ?? 'Erreur clôture mission'
    };
  }

  // ------------------------------------------------------------------
  // NOTIFICATIONS METIER — même système Laravel DB que les portails web.
  // ------------------------------------------------------------------

  /// Liste des notifications de l'utilisateur (filtrable : all/unread/read).
  static Future<Map<String, dynamic>> getNotifications({String filter = 'all'}) async {
    final token = await getToken();
    final response = await _get(
      Uri.parse('$baseUrl/notifications?filter=$filter'),
      headers: _headers(token),
    );
    if (response.statusCode == 200) {
      final data = jsonDecode(response.body);
      return {
        'success': true,
        'notifications': (data['notifications'] as List)
            .map((e) => AppNotification.fromJson(e as Map<String, dynamic>))
            .toList(),
        'unread_count': data['unread_count'] as int? ?? 0,
      };
    }
    return {'success': false, 'message': 'Erreur chargement notifications'};
  }

  /// Compteur léger pour le badge de la cloche.
  static Future<int> getUnreadNotificationsCount() async {
    try {
      final token = await getToken();
      final response = await _get(
        Uri.parse('$baseUrl/notifications/unread-count'),
        headers: _headers(token),
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['unread_count'] as int? ?? 0;
      }
    } catch (_) {}
    return -1; // réseau indisponible — ne pas écraser le cache
  }

  static Future<bool> markNotificationRead(int id) async {
    try {
      final token = await getToken();
      final response = await _post(
        Uri.parse('$baseUrl/notifications/$id/read'),
        headers: _headers(token),
      );
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> markAllNotificationsRead() async {
    try {
      final token = await getToken();
      final response = await _post(
        Uri.parse('$baseUrl/notifications/read-all'),
        headers: _headers(token),
      );
      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }
}

