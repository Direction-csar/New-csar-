import 'package:flutter/material.dart';
import '../main.dart';
import '../services/api.dart';
import '../services/pending_store.dart';
import 'markets_screen.dart';
import 'stats_screen.dart';
import 'profile_screen.dart';
import 'notifications_screen.dart';
import 'history_screen.dart';
import 'login_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});
  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  Map<String, dynamic>? stats;
  Map<String, dynamic>? collector;
  int pending = 0;
  int unread = 0;
  String? error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    collector = await Api.collector();
    final localPending = await PendingStore.count();
    setState(() => pending = localPending);
    try {
      final res = await Api.get('/stats/dashboard');
      final notifs = await Api.get('/notifications');
      if (!mounted) return;
      setState(() {
        stats = Map<String, dynamic>.from(res['data'] as Map);
        unread = (notifs['data']['unread'] as num?)?.toInt() ?? 0;
        error = null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => error = 'Hors connexion');
    }
  }

  Future<void> _syncPending() async {
    final list = await PendingStore.all();
    var sent = 0;
    for (final fiche in List.of(list)) {
      try {
        await Api.post('/fiches', fiche);
        await PendingStore.remove(fiche['client_uuid'].toString());
        sent++;
      } catch (_) {}
    }
    if (!mounted) return;
    final messenger = ScaffoldMessenger.of(context);
    messenger.showSnackBar(SnackBar(
      content: Text(sent > 0
          ? '$sent fiche(s) synchronisée(s)'
          : 'Synchronisation impossible (réseau)'),
    ));
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final name = collector?['name']?.toString().split(' ').first ?? '';
    return Scaffold(
      appBar: AppBar(
        title: const Column(
          children: [
            Text('SIM Agricole',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
            Text('CSAR', style: TextStyle(fontSize: 12, color: Colors.white70)),
          ],
        ),
        actions: [
          IconButton(
            icon: Badge(
              isLabelVisible: unread > 0,
              label: Text('$unread'),
              child: const Icon(Icons.notifications_outlined),
            ),
            onPressed: () async {
              await Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const NotificationsScreen()));
              _load();
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: SimColors.green,
                borderRadius: BorderRadius.circular(18),
              ),
              child: Row(
                children: [
                  const CircleAvatar(
                    backgroundColor: Colors.white24,
                    radius: 26,
                    child: Icon(Icons.agriculture, color: Colors.white, size: 30),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name.isEmpty ? 'Marchés agricoles' : 'Bonjour $name',
                          style: const TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.bold),
                        ),
                        const Text('Suivi des prix et collectes terrain',
                            style:
                                TextStyle(color: Colors.white70, fontSize: 13)),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
            if (pending > 0)
              Card(
                color: Colors.amber.shade100,
                child: ListTile(
                  leading: const Icon(Icons.cloud_upload_outlined),
                  title: Text('$pending fiche(s) en attente'),
                  subtitle: const Text('Touchez pour synchroniser'),
                  onTap: _syncPending,
                ),
              ),
            GridView.count(
              crossAxisCount: 2,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              mainAxisSpacing: 12,
              crossAxisSpacing: 12,
              childAspectRatio: 2.1,
              children: [
                _stat('MARCHÉS', '${stats?['markets'] ?? '—'}',
                    Icons.storefront, Colors.purple.shade100),
                _stat('FICHES', '${stats?['fiches'] ?? '—'}',
                    Icons.assignment_outlined, SimColors.greenSoft),
                _stat('EN ATTENTE', '$pending', Icons.hourglass_top,
                    Colors.orange.shade100),
                _stat('SYNCHRONISÉS',
                    '${stats?['synced_percent'] ?? (error != null ? '—' : 100)}%',
                    Icons.cloud_done_outlined, Colors.blue.shade100),
              ],
            ),
            const SizedBox(height: 20),
            const Text('Menu',
                style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
            const SizedBox(height: 10),
            _menuItem(
              icon: Icons.edit_note,
              color: SimColors.green,
              title: 'Nouvelle collecte',
              subtitle: 'Saisir la fiche hebdomadaire',
              onTap: () async {
                await Navigator.of(context).push(MaterialPageRoute(
                    builder: (_) => const MarketsScreen(collectMode: true)));
                _load();
              },
            ),
            _menuItem(
              icon: Icons.storefront,
              color: SimColors.yellow,
              title: 'Mes marchés',
              subtitle: 'Marchés assignés et carte',
              onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const MarketsScreen())),
            ),
            _menuItem(
              icon: Icons.history,
              color: SimColors.orange,
              title: 'Mes fiches',
              subtitle: 'Historique et statuts de validation',
              onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const HistoryScreen())),
            ),
            _menuItem(
              icon: Icons.show_chart,
              color: SimColors.greenDark,
              title: 'Statistiques',
              subtitle: 'Tendances des prix',
              onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const StatsScreen())),
            ),
            _menuItem(
              icon: Icons.person_outline,
              color: Colors.blueGrey,
              title: 'Mon profil',
              subtitle: 'Informations de contact',
              onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const ProfileScreen())),
            ),
            const SizedBox(height: 12),
            TextButton.icon(
              onPressed: () async {
                await Api.logout();
                if (!mounted) return;
                Navigator.of(context).pushAndRemoveUntil(
                    MaterialPageRoute(builder: (_) => const LoginScreen()),
                    (_) => false);
              },
              icon: const Icon(Icons.logout, size: 18),
              label: const Text('Se déconnecter'),
              style: TextButton.styleFrom(foregroundColor: Colors.red.shade700),
            ),
          ],
        ),
      ),
    );
  }

  Widget _stat(String label, String value, IconData icon, Color bg) {
    return Card(
      color: Colors.white,
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        child: Row(
          children: [
            CircleAvatar(backgroundColor: bg, child: Icon(icon, size: 20)),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Text(label,
                      style: const TextStyle(
                          fontSize: 10,
                          color: Colors.black45,
                          fontWeight: FontWeight.w600)),
                  Text(value,
                      style: const TextStyle(
                          fontSize: 18, fontWeight: FontWeight.bold)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _menuItem({
    required IconData icon,
    required Color color,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
  }) {
    return Card(
      color: Colors.white,
      margin: const EdgeInsets.only(bottom: 10),
      child: ListTile(
        leading: CircleAvatar(
            backgroundColor: color.withValues(alpha: .15),
            child: Icon(icon, color: color)),
        title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
        subtitle: Text(subtitle, style: const TextStyle(fontSize: 12)),
        trailing: const Icon(Icons.chevron_right),
        onTap: onTap,
      ),
    );
  }
}
