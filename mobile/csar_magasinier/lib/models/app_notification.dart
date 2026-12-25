/// Notification métier CSAR — reflète GET /api/warehouse/v1/notifications.
/// Provient exclusivement du système de notifications Laravel (événements
/// réels du workflow) — jamais de données fictives locales.
class AppNotification {
  final int id;
  final String title;
  final String message;
  final String category;
  final String? icon;
  final bool read;
  final String? actionUrl;
  final int? operationId;
  final String? operationReference;
  final String? movementReference;
  final String? createdAt;
  final String? createdAtHuman;

  const AppNotification({
    required this.id,
    required this.title,
    required this.message,
    required this.category,
    this.icon,
    required this.read,
    this.actionUrl,
    this.operationId,
    this.operationReference,
    this.movementReference,
    this.createdAt,
    this.createdAtHuman,
  });

  factory AppNotification.fromJson(Map<String, dynamic> j) => AppNotification(
        id: j['id'] as int,
        title: j['title']?.toString() ?? '',
        message: j['message']?.toString() ?? '',
        category: j['category']?.toString() ?? 'information',
        icon: j['icon']?.toString(),
        read: j['read'] == true,
        actionUrl: j['action_url']?.toString(),
        operationId: j['operation_id'] is int ? j['operation_id'] as int : int.tryParse('${j['operation_id'] ?? ''}'),
        operationReference: j['operation_reference']?.toString(),
        movementReference: j['movement_reference']?.toString(),
        createdAt: j['created_at']?.toString(),
        createdAtHuman: j['created_at_human']?.toString(),
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'title': title,
        'message': message,
        'category': category,
        'icon': icon,
        'read': read,
        'action_url': actionUrl,
        'operation_id': operationId,
        'operation_reference': operationReference,
        'movement_reference': movementReference,
        'created_at': createdAt,
        'created_at_human': createdAtHuman,
      };

  AppNotification copyAsRead() => AppNotification(
        id: id,
        title: title,
        message: message,
        category: category,
        icon: icon,
        read: true,
        actionUrl: actionUrl,
        operationId: operationId,
        operationReference: operationReference,
        movementReference: movementReference,
        createdAt: createdAt,
        createdAtHuman: createdAtHuman,
      );

  /// Libellé lisible de la catégorie métier.
  String get categoryLabel => switch (category) {
        'instruction' => 'Instruction',
        'controle' => 'Contrôle',
        'validation' => 'Validation',
        'rejet' => 'Rejet',
        'alerte' => 'Alerte',
        'reception' => 'Réception',
        _ => 'Information',
      };
}
