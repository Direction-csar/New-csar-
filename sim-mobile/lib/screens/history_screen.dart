import 'package:flutter/material.dart';
import '../main.dart';
import '../services/api.dart';
import '../services/pending_store.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key});
  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  List<Map<String, dynamic>> fiches = [];
  List<Map<String, dynamic>> pending = [];
  bool loading = true;
  String? error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    pending = await PendingStore.all();
    try {
      final res = await Api.get('/fiches');
      if (!mounted) return;
      setState(() {
        fiches = (res['data'] as List).cast<Map<String, dynamic>>();
        loading = false;
        error = null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        loading = false;
        error = 'Historique indisponible hors connexion';
      });
    }
  }

  ({Color color, IconData icon}) _style(String? status) {
    switch (status) {
      case 'validated':
        return (color: SimColors.green, icon: Icons.check_circle);
      case 'rejected':
        return (color: Colors.red, icon: Icons.cancel);
      case 'submitted':
        return (color: SimColors.yellow, icon: Icons.hourglass_top);
      default:
        return (color: Colors.blueGrey, icon: Icons.edit_note);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Column(
          children: [
            Text('Mes fiches',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
            Text('CSAR', style: TextStyle(fontSize: 12, color: Colors.white70)),
          ],
        ),
      ),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(12),
                children: [
                  if (error != null)
                    Padding(
                      padding: const EdgeInsets.all(8),
                      child: Text(error!,
                          style: const TextStyle(color: Colors.black54)),
                    ),
                  for (final p in pending)
                    Card(
                      color: Colors.amber.shade50,
                      child: ListTile(
                        leading: const Icon(Icons.cloud_upload_outlined,
                            color: SimColors.orange),
                        title: const Text('Fiche en attente de synchronisation',
                            style: TextStyle(fontWeight: FontWeight.bold)),
                        subtitle: Text(
                            'Date : ${p['collection_date']} — ${(p['items'] as List?)?.length ?? 0} produits'),
                      ),
                    ),
                  for (final f in fiches)
                    Builder(builder: (_) {
                      final s = _style(f['status']?.toString());
                      return Card(
                        color: Colors.white,
                        child: ListTile(
                          leading: CircleAvatar(
                            backgroundColor: s.color.withValues(alpha: .12),
                            child: Icon(s.icon, color: s.color),
                          ),
                          title: Text(f['market']?.toString() ?? '',
                              style:
                                  const TextStyle(fontWeight: FontWeight.bold)),
                          subtitle: Text(
                            '${f['week']} · ${f['lines']} produits · ${f['status_label']}'
                            '${f['rejection_reason'] != null ? '\nMotif : ${f['rejection_reason']}' : ''}',
                            style: const TextStyle(fontSize: 12),
                          ),
                          isThreeLine: f['rejection_reason'] != null,
                        ),
                      );
                    }),
                  if (fiches.isEmpty && pending.isEmpty)
                    const Padding(
                      padding: EdgeInsets.all(32),
                      child: Center(child: Text('Aucune fiche pour le moment')),
                    ),
                ],
              ),
            ),
    );
  }
}
