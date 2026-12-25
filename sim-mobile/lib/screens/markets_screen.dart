import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import '../main.dart';
import '../services/api.dart';
import 'collecte_screen.dart';

class MarketsScreen extends StatefulWidget {
  final bool collectMode;
  const MarketsScreen({super.key, this.collectMode = false});
  @override
  State<MarketsScreen> createState() => _MarketsScreenState();
}

class _MarketsScreenState extends State<MarketsScreen> {
  List<Map<String, dynamic>> markets = [];
  bool loading = true;
  String? error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final res = await Api.get('/markets/status');
      if (!mounted) return;
      setState(() {
        markets = (res['data'] as List).cast<Map<String, dynamic>>();
        loading = false;
        error = null;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        loading = false;
        error = e is ApiException ? e.message : 'Impossible de charger les marchés';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Column(
            children: [
              Text('Marchés',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
              Text('CSAR', style: TextStyle(fontSize: 12, color: Colors.white70)),
            ],
          ),
          bottom: const TabBar(
            labelColor: Colors.white,
            unselectedLabelColor: Colors.white60,
            indicatorColor: SimColors.yellow,
            tabs: [
              Tab(icon: Icon(Icons.format_list_bulleted), text: 'Liste'),
              Tab(icon: Icon(Icons.map_outlined), text: 'Carte'),
            ],
          ),
        ),
        body: loading
            ? const Center(child: CircularProgressIndicator())
            : error != null
                ? Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        FilledButton(
                            onPressed: () {
                              setState(() => loading = true);
                              _load();
                            },
                            child: const Text('Réessayer')),
                      ],
                    ),
                  )
                : TabBarView(children: [_buildList(), _buildMap()]),
      ),
    );
  }

  Widget _buildList() {
    if (markets.isEmpty) {
      return const Center(child: Text('Aucun marché assigné'));
    }
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: markets.length,
        itemBuilder: (_, i) {
          final m = markets[i];
          final status = m['week_status']?.toString();
          final done = status != null;
          return Card(
            color: Colors.white,
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Row(
                children: [
                  CircleAvatar(
                    backgroundColor: Colors.orange.shade100,
                    child: const Icon(Icons.storefront, color: SimColors.orange),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(m['name']?.toString() ?? '',
                            style:
                                const TextStyle(fontWeight: FontWeight.bold)),
                        Text(
                          done ? _statusLabel(status) : 'À collecter',
                          style: TextStyle(
                            color: done ? SimColors.green : SimColors.orange,
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        Text(m['commune']?.toString() ?? m['region']?.toString() ?? '',
                            style: const TextStyle(
                                fontSize: 12, color: Colors.black45)),
                      ],
                    ),
                  ),
                  TextButton(
                    onPressed: () async {
                      await Navigator.of(context).push(MaterialPageRoute(
                          builder: (_) => CollecteScreen(market: m)));
                      _load();
                    },
                    child: const Text('Collecter',
                        style: TextStyle(
                            color: SimColors.green,
                            fontWeight: FontWeight.bold)),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  String _statusLabel(String? status) {
    switch (status) {
      case 'validated':
        return 'Validée';
      case 'rejected':
        return 'Rejetée';
      case 'submitted':
        return 'Envoyée — à valider';
      default:
        return 'Brouillon';
    }
  }

  Widget _buildMap() {
    final points = markets
        .where((m) => m['latitude'] != null && m['longitude'] != null)
        .toList();
    if (points.isEmpty) {
      return const Center(child: Text('Aucune coordonnée GPS disponible'));
    }
    final center = LatLng(
      points.map((m) => (m['latitude'] as num).toDouble()).reduce((a, b) => a + b) /
          points.length,
      points.map((m) => (m['longitude'] as num).toDouble()).reduce((a, b) => a + b) /
          points.length,
    );
    return FlutterMap(
      options: MapOptions(initialCenter: center, initialZoom: 7),
      children: [
        TileLayer(
          urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
          userAgentPackageName: 'sn.csar.sim_mobile',
        ),
        MarkerLayer(
          markers: [
            for (final m in points)
              Marker(
                point: LatLng((m['latitude'] as num).toDouble(),
                    (m['longitude'] as num).toDouble()),
                width: 40,
                height: 40,
                child: Tooltip(
                  message: m['name']?.toString() ?? '',
                  child: const Icon(Icons.location_on,
                      color: SimColors.green, size: 36),
                ),
              ),
          ],
        ),
      ],
    );
  }
}
