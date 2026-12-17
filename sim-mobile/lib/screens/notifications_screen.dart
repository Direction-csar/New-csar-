import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../main.dart';
import '../services/api.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});
  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  List<Map<String, dynamic>> items = [];
  int unread = 0;
  bool loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final res = await Api.get('/notifications');
      if (!mounted) return;
      setState(() {
        items = (res['data']['items'] as List).cast<Map<String, dynamic>>();
        unread = (res['data']['unread'] as num?)?.toInt() ?? 0;
        loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => loading = false);
    }
  }

  Future<void> _markAllRead() async {
    try {
      await Api.post('/notifications/read', {});
    } catch (_) {}
    _load();
  }

  String _ago(String? iso) {
    if (iso == null) return '';
    final t = DateTime.tryParse(iso)?.toLocal();
    if (t == null) return '';
    final diff = DateTime.now().difference(t);
    if (diff.inMinutes < 60) return 'Il y a ${diff.inMinutes}min';
    if (diff.inHours < 24) return 'Il y a ${diff.inHours}h';
    if (diff.inDays == 1) return 'Il y a 1j';
    if (diff.inDays < 7) return 'Il y a ${diff.inDays}j';
    return DateFormat('dd/MM/yyyy').format(t);
  }

  ({IconData icon, Color color}) _style(String type) {
    switch (type) {
      case 'validated':
        return (icon: Icons.check_circle_outline, color: SimColors.green);
      case 'rejected':
        return (icon: Icons.error_outline, color: Colors.red);
      case 'reminder':
        return (icon: Icons.schedule, color: SimColors.yellow);
      default:
        return (icon: Icons.info_outline, color: Colors.blueGrey);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Column(
          children: [
            const Text('Notifications',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
            Text('$unread non lue${unread > 1 ? 's' : ''}',
                style: const TextStyle(fontSize: 12, color: Colors.white70)),
          ],
        ),
        actions: [
          IconButton(
              icon: const Icon(Icons.done_all),
              tooltip: 'Tout marquer lu',
              onPressed: _markAllRead),
        ],
      ),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : items.isEmpty
              ? const Center(child: Text('Aucune notification'))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.builder(
                    padding: const EdgeInsets.all(12),
                    itemCount: items.length,
                    itemBuilder: (_, i) {
                      final n = items[i];
                      final s = _style(n['type'].toString());
                      return Card(
                        color: Colors.white,
                        child: ListTile(
                          leading: CircleAvatar(
                            backgroundColor: s.color.withValues(alpha: .12),
                            child: Icon(s.icon, color: s.color),
                          ),
                          title: Text(n['title'].toString(),
                              style:
                                  const TextStyle(fontWeight: FontWeight.bold)),
                          subtitle: Text(
                              '${n['body']}\n${_ago(n['at']?.toString())}',
                              style: const TextStyle(fontSize: 12)),
                          isThreeLine: true,
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
