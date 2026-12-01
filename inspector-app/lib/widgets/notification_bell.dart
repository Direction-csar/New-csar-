import 'dart:async';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../services/api_service.dart';
import '../services/auth_service.dart';
import '../services/notification_cache.dart';
import '../screens/notifications_screen.dart';

/// Cloche de notifications métier avec badge temps réel.
/// Reflète le système de notifications Laravel (workflow DG → DTL →
/// Inspecteur → Magasinier) — jamais de données locales fictives.
/// Auto-actualisation toutes les 60 s + compteur en cache hors connexion.
class NotificationBell extends StatefulWidget {
  final Color iconColor;
  const NotificationBell({super.key, this.iconColor = Colors.white});

  @override
  State<NotificationBell> createState() => NotificationBellState();
}

class NotificationBellState extends State<NotificationBell> {
  int _unread = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _loadCached();
    refresh();
    _timer = Timer.periodic(const Duration(seconds: 60), (_) => refresh());
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _loadCached() async {
    final count = await NotificationCache.cachedUnreadCount();
    if (mounted) setState(() => _unread = count);
  }

  Future<void> refresh() async {
    final token = context.read<AuthService>().token;
    if (token == null) return;
    try {
      final res = await ApiService.getUnreadNotificationsCount(token);
      if (res['success'] == true && mounted) {
        setState(() => _unread = res['unread_count'] as int? ?? 0);
      }
      // En cas d'échec réseau : conserver le compteur en cache.
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      clipBehavior: Clip.none,
      children: [
        IconButton(
          tooltip: 'Mes notifications',
          onPressed: () async {
            await Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => const NotificationsScreen()),
            );
            refresh();
          },
          icon: Icon(Icons.notifications_outlined, color: widget.iconColor, size: 26),
        ),
        if (_unread > 0)
          Positioned(
            right: 4,
            top: 4,
            child: IgnorePointer(
              child: Container(
                padding: const EdgeInsets.all(3),
                decoration: const BoxDecoration(color: Color(0xFFDC2626), shape: BoxShape.circle),
                constraints: const BoxConstraints(minWidth: 17, minHeight: 17),
                child: Text(
                  _unread > 99 ? '99+' : '$_unread',
                  style: const TextStyle(color: Colors.white, fontSize: 9.5, fontWeight: FontWeight.bold),
                  textAlign: TextAlign.center,
                ),
              ),
            ),
          ),
      ],
    );
  }
}
