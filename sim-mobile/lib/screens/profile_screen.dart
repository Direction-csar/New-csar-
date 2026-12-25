import 'package:flutter/material.dart';
import '../main.dart';
import '../services/api.dart';
import 'login_screen.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});
  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  Map<String, dynamic>? collector;
  List<Map<String, dynamic>> markets = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    collector = await Api.collector();
    try {
      final res = await Api.get('/markets/status');
      if (!mounted) return;
      setState(() =>
          markets = (res['data'] as List).cast<Map<String, dynamic>>());
    } catch (_) {
      if (mounted) setState(() {});
    }
  }

  Future<void> _edit() async {
    final name = TextEditingController(text: collector?['name']?.toString());
    final phone = TextEditingController(text: collector?['phone']?.toString());
    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Modifier mon profil'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
                controller: name,
                decoration: const InputDecoration(labelText: 'Nom complet')),
            const SizedBox(height: 10),
            TextField(
                controller: phone,
                keyboardType: TextInputType.phone,
                decoration:
                    const InputDecoration(labelText: 'Téléphone / Contact')),
          ],
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.of(ctx).pop(false),
              child: const Text('Annuler')),
          FilledButton(
              onPressed: () => Navigator.of(ctx).pop(true),
              child: const Text('Enregistrer')),
        ],
      ),
    );
    if (saved != true) return;
    try {
      final res = await Api.put(
          '/profile', {'name': name.text.trim(), 'phone': phone.text.trim()});
      collector = Map<String, dynamic>.from(res['data'] as Map);
      await Api.saveCollector(collector!);
      if (!mounted) return;
      setState(() {});
      final messenger = ScaffoldMessenger.of(context);
      messenger.showSnackBar(const SnackBar(content: Text('Profil mis à jour')));
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(const SnackBar(content: Text('Échec de la mise à jour')));
    }
  }

  Widget _info(IconData icon, Color bg, String label, String value) {
    return Card(
      color: Colors.white,
      margin: const EdgeInsets.only(bottom: 10),
      child: ListTile(
        leading: CircleAvatar(
            backgroundColor: bg, child: Icon(icon, size: 20)),
        title: Text(label,
            style: const TextStyle(fontSize: 12, color: Colors.black45)),
        subtitle: Text(value,
            style: const TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w600,
                color: Colors.black87)),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = collector ?? {};
    return Scaffold(
      appBar: AppBar(
        title: const Text('Mon Profil',
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () async {
              await Api.logout();
              if (!mounted) return;
              Navigator.of(context).pushAndRemoveUntil(
                  MaterialPageRoute(builder: (_) => const LoginScreen()),
                  (_) => false);
            },
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Center(
            child: Column(
              children: [
                const CircleAvatar(
                  radius: 40,
                  backgroundColor: SimColors.greenSoft,
                  child: Icon(Icons.person, size: 44, color: SimColors.green),
                ),
                const SizedBox(height: 8),
                Text(c['name']?.toString() ?? '',
                    style: const TextStyle(
                        fontSize: 20, fontWeight: FontWeight.bold)),
                const Text('Enquêteur SIM',
                    style: TextStyle(color: Colors.black45)),
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (markets.isNotEmpty)
            Card(
              color: Colors.white,
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final m in markets)
                      Chip(
                        avatar: const Icon(Icons.storefront,
                            size: 16, color: SimColors.green),
                        label: Text(m['name'].toString(),
                            style: const TextStyle(fontSize: 12)),
                        backgroundColor: SimColors.greenSoft,
                        side: const BorderSide(color: SimColors.green),
                      ),
                  ],
                ),
              ),
            ),
          const SizedBox(height: 8),
          const Row(children: [
            SizedBox(width: 4),
            Icon(Icons.circle, size: 8, color: SimColors.green),
            SizedBox(width: 8),
            Text('Informations de contact',
                style: TextStyle(fontWeight: FontWeight.bold)),
          ]),
          const SizedBox(height: 8),
          _info(Icons.alternate_email, Colors.blueGrey.shade100,
              'Identifiant de connexion', c['email']?.toString() ?? '—'),
          _info(Icons.mail_outline, SimColors.greenSoft, 'E-mail',
              c['email']?.toString() ?? '—'),
          _info(Icons.phone_outlined, Colors.orange.shade100,
              'Téléphone / Contact', c['phone']?.toString() ?? '—'),
          _info(Icons.tag, SimColors.greenSoft, 'N° enquêteur',
              '#${c['id'] ?? '—'}'),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: _edit,
              icon: const Icon(Icons.edit, color: SimColors.green),
              label: const Text('Modifier mon profil',
                  style: TextStyle(color: SimColors.green)),
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: SimColors.green),
                padding: const EdgeInsets.symmetric(vertical: 14),
              ),
            ),
          ),
          const SizedBox(height: 20),
          const Row(children: [
            SizedBox(width: 4),
            Icon(Icons.circle, size: 8, color: SimColors.green),
            SizedBox(width: 8),
            Text('Paramètres', style: TextStyle(fontWeight: FontWeight.bold)),
          ]),
          const SizedBox(height: 8),
          Card(
            color: Colors.white,
            child: ListTile(
              leading: CircleAvatar(
                  backgroundColor: Colors.orange.shade100,
                  child: const Icon(Icons.help_outline)),
              title: const Text('Aide et support'),
              subtitle: const Text('Guide d\'utilisation et assistance',
                  style: TextStyle(fontSize: 12)),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => showDialog(
                context: context,
                builder: (_) => const AlertDialog(
                  title: Text('Aide et support'),
                  content: Text(
                      'En cas de problème, contactez la Cellule Études et Information du CSAR.\n\nLes fiches saisies hors connexion sont synchronisées depuis le tableau de bord.'),
                ),
              ),
            ),
          ),
          Card(
            color: Colors.white,
            child: ListTile(
              leading: CircleAvatar(
                  backgroundColor: SimColors.greenSoft,
                  child: const Icon(Icons.info_outline)),
              title: const Text('À propos de SIM Agricole'),
              subtitle: const Text('Informations sur l\'application',
                  style: TextStyle(fontSize: 12)),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => showDialog(
                context: context,
                builder: (_) => const AlertDialog(
                  title: Text('SIM Agricole — CSAR Sénégal'),
                  content: Text(
                      'Application de collecte des prix sur les marchés du Sénégal.\n\nCSAR — Commissariat à la Sécurité Alimentaire et à la Résilience\nCellule Études et Information'),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
