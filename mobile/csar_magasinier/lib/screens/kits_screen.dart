import 'package:flutter/material.dart';
import '../models/aid_ticket.dart';
import '../services/api_service.dart';
import 'qr_scan_screen.dart';

/// Écran « Kits » : les tickets de retrait émis par le DTL.
/// Le magasinier prépare le kit, le marque « prêt », puis scanne le QR du
/// demandeur lors de la remise (ou saisit le numéro du ticket manuellement).
class KitsScreen extends StatefulWidget {
  const KitsScreen({super.key});

  @override
  State<KitsScreen> createState() => _KitsScreenState();
}

class _KitsScreenState extends State<KitsScreen> {
  static const green = Color(0xFF1D4ED8);

  List<AidTicket> _kits = [];
  bool _loading = true;
  String? _error;
  String _filter = 'pending'; // pending | done

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final kits = await ApiService.getAidTickets();
      if (!mounted) return;
      setState(() {
        _kits = kits;
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = 'Impossible de charger les kits. Vérifiez la connexion.';
        _loading = false;
      });
    }
  }

  List<AidTicket> get _visible {
    if (_filter == 'pending') {
      return _kits.where((k) => k.isPending).toList();
    }
    return _kits.where((k) => k.isCollected).toList();
  }

  Future<void> _markReady(AidTicket kit) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Kit préparé ?'),
        content: Text(
          'Confirmez que le kit de ${kit.beneficiary ?? 'ce demandeur'} est physiquement préparé :\n\n${kit.itemsSummary}',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Annuler')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Oui, kit prêt')),
        ],
      ),
    );
    if (confirm != true) return;

    final result = await ApiService.markAidTicketReady(kit.id);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(result['message'] ?? ''),
        backgroundColor: result['success'] == true ? Colors.green.shade700 : Colors.red.shade700,
      ),
    );
    if (result['success'] == true) _load();
  }

  /// Scan du QR du demandeur (ou saisie manuelle) puis confirmation de la remise.
  Future<void> _scanAndDeliver() async {
    final choice = await showModalBottomSheet<String>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.qr_code_scanner),
              title: const Text('Scanner le QR code du demandeur'),
              onTap: () => Navigator.pop(ctx, 'scan'),
            ),
            ListTile(
              leading: const Icon(Icons.keyboard),
              title: const Text('Saisir le numéro du ticket manuellement'),
              subtitle: const Text('Si le scan ne fonctionne pas'),
              onTap: () => Navigator.pop(ctx, 'manual'),
            ),
          ],
        ),
      ),
    );
    if (choice == null || !mounted) return;

    String? code;
    if (choice == 'scan') {
      code = await Navigator.push<String>(
        context,
        MaterialPageRoute(builder: (_) => const QrScanScreen()),
      );
    } else {
      code = await _askManualCode();
    }
    if (code == null || code.trim().isEmpty || !mounted) return;

    await _verifyThenCollect(code.trim());
  }

  Future<String?> _askManualCode() async {
    final controller = TextEditingController();
    return showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Numéro du ticket'),
        content: TextField(
          controller: controller,
          autofocus: true,
          textCapitalization: TextCapitalization.characters,
          decoration: const InputDecoration(
            hintText: 'TCK-XXXXXXXX ou jeton QR',
            border: OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Annuler')),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, controller.text),
            child: const Text('Vérifier'),
          ),
        ],
      ),
    );
  }

  Future<void> _verifyThenCollect(String code) async {
    // indicateur de chargement
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );
    final verify = await ApiService.verifyAidTicketScan(code);
    if (!mounted) return;
    Navigator.pop(context); // ferme le loader

    if (verify['success'] != true) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(verify['message'] ?? 'Ticket invalide'),
          backgroundColor: Colors.red.shade700,
        ),
      );
      return;
    }

    final data = verify['data'] as Map<String, dynamic>?;
    final beneficiary = data?['beneficiary']?['full_name']?.toString() ?? 'Demandeur';
    final location = data?['planning']?['location']?.toString();
    final items = ((data?['items'] as List?) ?? [])
        .map((e) => '${e['label']} ×${e['quantity']} ${e['unit']}')
        .join('\n');

    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Confirmer la remise du kit'),
        content: Text(
          'Bénéficiaire : $beneficiary\n'
          '${location != null ? 'Lieu : $location\n' : ''}'
          '\nContenu du kit :\n$items\n\n'
          'Remettez le kit au bénéficiaire puis confirmez.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Annuler')),
          FilledButton.icon(
            onPressed: () => Navigator.pop(ctx, true),
            icon: const Icon(Icons.check),
            label: const Text('Kit remis'),
          ),
        ],
      ),
    );
    if (confirm != true || !mounted) return;

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator()),
    );
    final result = await ApiService.collectAidKit(code, location: location);
    if (!mounted) return;
    Navigator.pop(context);

    if (result['success'] == true) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('✓ ${result['message'] ?? 'Kit remis enregistré'}'),
          backgroundColor: Colors.green.shade700,
        ),
      );
      _load();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result['message'] ?? 'Erreur lors de la remise'),
          backgroundColor: Colors.red.shade700,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF4F6F4),
      appBar: AppBar(
        title: const Text('Kits demandeurs'),
        backgroundColor: green,
        foregroundColor: Colors.white,
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _load),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _scanAndDeliver,
        backgroundColor: green,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.qr_code_scanner),
        label: const Text('Remettre un kit'),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 12, 12, 4),
            child: SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'pending', label: Text('À préparer / remettre'), icon: Icon(Icons.inventory_2_outlined, size: 18)),
                ButtonSegment(value: 'done', label: Text('Remis'), icon: Icon(Icons.check_circle_outline, size: 18)),
              ],
              selected: {_filter},
              onSelectionChanged: (v) => setState(() => _filter = v.first),
            ),
          ),
          Expanded(child: _buildBody()),
        ],
      ),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return const Center(child: CircularProgressIndicator(color: green));
    }
    if (_error != null) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(_error!, textAlign: TextAlign.center),
            const SizedBox(height: 12),
            FilledButton.icon(onPressed: _load, icon: const Icon(Icons.refresh), label: const Text('Réessayer')),
          ],
        ),
      );
    }
    final kits = _visible;
    if (kits.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Text(
            _filter == 'pending'
                ? 'Aucun kit en attente. Quand le DTL émettra un ticket, il apparaîtra ici.'
                : 'Aucun kit remis pour le moment.',
            textAlign: TextAlign.center,
            style: const TextStyle(color: Colors.black54),
          ),
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.fromLTRB(12, 8, 12, 90),
        itemCount: kits.length,
        itemBuilder: (ctx, i) => _KitCard(kit: kits[i], onMarkReady: () => _markReady(kits[i])),
      ),
    );
  }
}

class _KitCard extends StatelessWidget {
  final AidTicket kit;
  final VoidCallback onMarkReady;

  const _KitCard({required this.kit, required this.onMarkReady});

  @override
  Widget build(BuildContext context) {
    final color = kit.isCollected
        ? Colors.grey
        : kit.ready
            ? Colors.green.shade700
            : Colors.orange.shade800;

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    kit.beneficiary ?? 'Demandeur',
                    style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    kit.statusLabel,
                    style: TextStyle(color: color, fontWeight: FontWeight.w600, fontSize: 12),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Icon(Icons.confirmation_number_outlined, size: 16, color: Colors.grey.shade600),
                const SizedBox(width: 4),
                Text(kit.ticketCode, style: TextStyle(color: Colors.grey.shade700, letterSpacing: 1)),
                const SizedBox(width: 12),
                Icon(Icons.location_on_outlined, size: 16, color: Colors.grey.shade600),
                const SizedBox(width: 4),
                Expanded(
                  child: Text(
                    kit.pickupLocation ?? '',
                    style: TextStyle(color: Colors.grey.shade700),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            if (kit.pickupDate != null) ...[
              const SizedBox(height: 4),
              Row(
                children: [
                  Icon(Icons.event, size: 16, color: Colors.grey.shade600),
                  const SizedBox(width: 4),
                  Text('À partir du ${kit.pickupDate}', style: TextStyle(color: Colors.grey.shade700)),
                ],
              ),
            ],
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFF4F6F4),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Contenu du kit', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12)),
                  const SizedBox(height: 4),
                  for (final item in kit.items)
                    Text('• ${item.label} ×${item.quantity == item.quantity.roundToDouble() ? item.quantity.toInt() : item.quantity} ${item.unit}'),
                ],
              ),
            ),
            if (kit.pickupInstructions != null && kit.pickupInstructions!.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                kit.pickupInstructions!,
                style: const TextStyle(fontSize: 12, fontStyle: FontStyle.italic, color: Colors.black54),
              ),
            ],
            if (!kit.isCollected && !kit.ready) ...[
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: onMarkReady,
                  icon: const Icon(Icons.check_box_outlined),
                  label: const Text('Kit préparé — marquer prêt'),
                  style: FilledButton.styleFrom(backgroundColor: Colors.green.shade700),
                ),
              ),
            ],
            if (!kit.isCollected && kit.ready) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  Icon(Icons.check_circle, color: Colors.green.shade700, size: 18),
                  const SizedBox(width: 6),
                  const Expanded(
                    child: Text('Kit prêt — en attente du demandeur. Scannez son QR à la remise.'),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}
