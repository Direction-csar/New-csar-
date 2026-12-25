import 'dart:async';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/material.dart';
import '../models/app_notification.dart';
import '../services/api_service.dart';
import '../services/notification_cache.dart';
import '../theme/csar_theme.dart';
import 'operations_screen.dart';

/// Écran « Mes notifications » — notifications métier réelles du workflow
/// (instructions, validations, rejets, réceptions, alertes). Distinct des
/// alertes de seuil de stock qui relèvent du tableau de bord.
class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  List<AppNotification> _notifications = [];
  bool _loading = true;
  bool _offline = false;
  String? _error;
  String _filter = 'all';
  Timer? _autoRefresh;
  StreamSubscription? _connectivitySub;

  @override
  void initState() {
    super.initState();
    _loadInitial();
    // Actualisation automatique raisonnable (60 s) tant que l'écran est visible.
    _autoRefresh = Timer.periodic(const Duration(seconds: 60), (_) => _refresh(silent: true));
    // Actualisation au retour de connexion Internet.
    _connectivitySub = Connectivity().onConnectivityChanged.listen((result) {
      if (result != ConnectivityResult.none) {
        _refresh(silent: true);
      }
    });
  }

  @override
  void dispose() {
    _autoRefresh?.cancel();
    _connectivitySub?.cancel();
    super.dispose();
  }

  Future<void> _loadInitial() async {
    // Le cache s'affiche immédiatement, puis le réseau rafraîchit.
    final cached = await NotificationCache.read();
    if (cached.isNotEmpty && mounted) {
      setState(() {
        _notifications = cached;
        _loading = false;
      });
    }
    await _refresh();
  }

  Future<void> _refresh({bool silent = false}) async {
    if (!silent && mounted) {
      setState(() {
        _loading = _notifications.isEmpty;
        _error = null;
      });
    }
    try {
      final res = await ApiService.getNotifications();
      if (!mounted) return;
      if (res['success'] == true) {
        final list = res['notifications'] as List<AppNotification>;
        await NotificationCache.save(list, res['unread_count'] as int? ?? 0);
        setState(() {
          _notifications = list;
          _loading = false;
          _offline = false;
          _error = null;
        });
      } else {
        setState(() {
          _loading = false;
          _error = _notifications.isEmpty ? 'Impossible de charger les notifications.' : null;
        });
      }
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _offline = true;
        _error = _notifications.isEmpty ? 'Aucune connexion — notifications en cache indisponibles.' : null;
      });
    }
  }

  List<AppNotification> get _filtered => switch (_filter) {
        'unread' => _notifications.where((n) => !n.read).toList(),
        'read' => _notifications.where((n) => n.read).toList(),
        _ => _notifications,
      };

  Future<void> _markAllRead() async {
    final ok = await ApiService.markAllNotificationsRead();
    if (!mounted) return;
    if (ok) {
      final messenger = ScaffoldMessenger.of(context);
      setState(() {
        _notifications = [for (final n in _notifications) n.copyAsRead()];
      });
      await NotificationCache.save(_notifications, 0);
      if (!mounted) return;
      messenger.showSnackBar(const SnackBar(
        content: Text('Toutes les notifications sont marquées comme lues.'),
        behavior: SnackBarBehavior.floating,
      ));
    } else {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('Action impossible hors connexion.'),
        behavior: SnackBarBehavior.floating,
      ));
    }
  }

  Future<void> _open(AppNotification n) async {
    // Marquage lu optimiste + persistance serveur.
    if (!n.read) {
      setState(() {
        _notifications = [
          for (final x in _notifications) x.id == n.id ? x.copyAsRead() : x,
        ];
      });
      final unread = _notifications.where((x) => !x.read).length;
      await NotificationCache.save(_notifications, unread);
      unawaited(ApiService.markNotificationRead(n.id));
    }

    // Navigation directe vers l'opération concernée.
    if (n.operationId != null && mounted) {
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (_) => const Center(child: CircularProgressIndicator()),
      );
      try {
        final op = await ApiService.getOperation(n.operationId!);
        if (!mounted) return;
        Navigator.of(context, rootNavigator: true).pop();
        await Navigator.push(
          context,
          MaterialPageRoute(builder: (_) => OperationDetailScreen(operation: op)),
        );
        _refresh(silent: true);
      } catch (_) {
        if (!mounted) return;
        Navigator.of(context, rootNavigator: true).pop();
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
          content: Text('Opération inaccessible hors connexion.'),
          behavior: SnackBarBehavior.floating,
        ));
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final unread = _notifications.where((n) => !n.read).length;
    return Scaffold(
      backgroundColor: CsarColors.bg,
      appBar: AppBar(
        title: const Text('Mes notifications'),
        backgroundColor: CsarColors.navy,
        foregroundColor: Colors.white,
        actions: [
          if (unread > 0)
            TextButton.icon(
              onPressed: _markAllRead,
              icon: const Icon(Icons.done_all, color: Colors.white, size: 18),
              label: const Text('Tout marquer lu', style: TextStyle(color: Colors.white, fontSize: 12.5)),
            ),
        ],
      ),
      body: Column(
        children: [
          if (_offline)
            Container(
              width: double.infinity,
              color: CsarColors.orangeLight,
              padding: const EdgeInsets.symmetric(vertical: 7, horizontal: 14),
              child: const Row(
                children: [
                  Icon(Icons.wifi_off_rounded, size: 16, color: CsarColors.orange),
                  SizedBox(width: 8),
                  Expanded(
                    child: Text('Hors connexion — dernières notifications synchronisées',
                        style: TextStyle(fontSize: 12, color: CsarColors.orange, fontWeight: FontWeight.w600)),
                  ),
                ],
              ),
            ),
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 12, 14, 4),
            child: Row(
              children: [
                _chip('all', 'Toutes'),
                const SizedBox(width: 8),
                _chip('unread', 'Non lues'),
                const SizedBox(width: 8),
                _chip('read', 'Lues'),
              ],
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _refresh,
                    child: _buildList(),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _chip(String value, String label) {
    final selected = _filter == value;
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) => setState(() => _filter = value),
      selectedColor: CsarColors.blue,
      labelStyle: TextStyle(
        color: selected ? Colors.white : CsarColors.text,
        fontWeight: FontWeight.w600,
        fontSize: 12.5,
      ),
    );
  }

  Widget _buildList() {
    final items = _filtered;
    if (items.isEmpty) {
      return ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          const SizedBox(height: 110),
          Icon(Icons.notifications_none_rounded, size: 64, color: Colors.grey.shade300),
          const SizedBox(height: 14),
          Center(
            child: Text(
              _error ?? (_filter == 'unread' ? 'Aucune notification non lue' : 'Aucune notification'),
              style: TextStyle(color: Colors.grey.shade500, fontSize: 14.5),
            ),
          ),
          const SizedBox(height: 6),
          Center(
            child: Text(
              'Les événements du workflow apparaîtront ici.',
              style: TextStyle(color: Colors.grey.shade400, fontSize: 12.5),
            ),
          ),
        ],
      );
    }
    return ListView.builder(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(14, 6, 14, 20),
      itemCount: items.length,
      itemBuilder: (_, i) => NotificationTile(
        notification: items[i],
        onTap: () => _open(items[i]),
      ),
    );
  }
}

/// Tuile de notification — partagée visuellement entre les deux apps.
class NotificationTile extends StatelessWidget {
  final AppNotification notification;
  final VoidCallback onTap;
  const NotificationTile({super.key, required this.notification, required this.onTap});

  (IconData, Color, Color) get _style => switch (notification.category) {
        'instruction' => (Icons.assignment_rounded, CsarColors.blue, CsarColors.blueLight),
        'controle' => (Icons.fact_check_rounded, CsarColors.blue, CsarColors.blueLight),
        'validation' => (Icons.check_circle_rounded, CsarColors.green, CsarColors.greenLight),
        'rejet' => (Icons.cancel_rounded, CsarColors.red, CsarColors.redLight),
        'alerte' => (Icons.warning_amber_rounded, CsarColors.orange, CsarColors.orangeLight),
        'reception' => (Icons.local_shipping_rounded, CsarColors.orange, CsarColors.orangeLight),
        _ => (Icons.notifications_rounded, CsarColors.blue, CsarColors.blueLight),
      };

  @override
  Widget build(BuildContext context) {
    final (icon, color, bg) = _style;
    final n = notification;
    return Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 8),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: n.read ? CsarColors.border : color.withValues(alpha: 0.45), width: n.read ? 1 : 1.4),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                padding: const EdgeInsets.all(9),
                decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(10)),
                child: Icon(icon, color: color, size: 20),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            n.title,
                            style: TextStyle(
                              fontWeight: n.read ? FontWeight.w600 : FontWeight.w800,
                              fontSize: 13.5,
                              color: CsarColors.text,
                            ),
                          ),
                        ),
                        if (!n.read)
                          Container(
                            width: 9,
                            height: 9,
                            decoration: const BoxDecoration(color: CsarColors.orange, shape: BoxShape.circle),
                          ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      n.message,
                      style: TextStyle(fontSize: 12.5, color: Colors.grey.shade600, height: 1.3),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2.5),
                          decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(99)),
                          child: Text(n.categoryLabel,
                              style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: color)),
                        ),
                        const SizedBox(width: 8),
                        Icon(Icons.schedule_rounded, size: 12, color: Colors.grey.shade400),
                        const SizedBox(width: 3),
                        Text(
                          n.createdAtHuman ?? n.createdAt ?? '',
                          style: TextStyle(fontSize: 11, color: Colors.grey.shade500),
                        ),
                        if (n.operationId != null) ...[
                          const Spacer(),
                          Icon(Icons.chevron_right_rounded, size: 18, color: Colors.grey.shade400),
                        ],
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
