import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import '../main.dart';
import '../services/api.dart';

class StatsScreen extends StatefulWidget {
  const StatsScreen({super.key});
  @override
  State<StatsScreen> createState() => _StatsScreenState();
}

class _StatsScreenState extends State<StatsScreen> {
  Map<String, dynamic>? data;
  String? error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final res = await Api.get('/stats/dashboard');
      if (!mounted) return;
      setState(() {
        data = Map<String, dynamic>.from(res['data'] as Map);
        error = null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => error = 'Statistiques indisponibles hors connexion');
    }
  }

  static const _colors = [SimColors.green, SimColors.yellow, Color(0xFF1B5E20)];

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Column(
          children: [
            Text('Statistiques',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
            Text('CSAR', style: TextStyle(fontSize: 12, color: Colors.white70)),
          ],
        ),
      ),
      body: data == null
          ? Center(
              child: error != null
                  ? Padding(
                      padding: const EdgeInsets.all(24),
                      child: Text(error!, textAlign: TextAlign.center))
                  : const CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _load,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  GridView.count(
                    crossAxisCount: 2,
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    mainAxisSpacing: 12,
                    crossAxisSpacing: 12,
                    childAspectRatio: 2.1,
                    children: [
                      _stat('MARCHÉS', '${data!['markets']}',
                          Icons.storefront, Colors.purple.shade100),
                      _stat('FICHES', '${data!['fiches']}',
                          Icons.assignment_outlined, SimColors.greenSoft),
                      _stat('EN ATTENTE', '${data!['pending']}',
                          Icons.hourglass_top, Colors.orange.shade100),
                      _stat('SYNCHRONISÉS', '${data!['synced_percent']}%',
                          Icons.cloud_done_outlined, Colors.blue.shade100),
                    ],
                  ),
                  const SizedBox(height: 20),
                  _trendsCard(),
                  const SizedBox(height: 20),
                  _repartitionCard(),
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

  Widget _trendsCard() {
    final trends = (data!['trends'] as List).cast<Map<String, dynamic>>();
    return Card(
      color: Colors.white,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.show_chart, color: SimColors.green),
                SizedBox(width: 8),
                Text('Tendances des prix',
                    style:
                        TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
              ],
            ),
            const Text('Évolution hebdomadaire (FCFA)',
                style: TextStyle(fontSize: 12, color: Colors.black45)),
            const SizedBox(height: 8),
            Wrap(
              spacing: 14,
              children: [
                for (var i = 0; i < trends.length; i++)
                  Row(mainAxisSize: MainAxisSize.min, children: [
                    Icon(Icons.circle, size: 10, color: _colors[i % 3]),
                    const SizedBox(width: 4),
                    Text(trends[i]['product'].toString(),
                        style: const TextStyle(fontSize: 12)),
                  ]),
              ],
            ),
            const SizedBox(height: 12),
            SizedBox(
              height: 200,
              child: LineChart(
                LineChartData(
                  gridData: const FlGridData(show: true),
                  borderData: FlBorderData(show: false),
                  titlesData: FlTitlesData(
                    topTitles: const AxisTitles(),
                    rightTitles: const AxisTitles(),
                    bottomTitles: AxisTitles(
                      sideTitles: SideTitles(
                        showTitles: true,
                        interval: 1,
                        getTitlesWidget: (v, _) {
                          final weeks = trends.first['weeks'] as List;
                          final i = v.toInt();
                          if (i < 0 || i >= weeks.length) return const SizedBox();
                          return Text(weeks[i]['week'].toString(),
                              style: const TextStyle(fontSize: 9));
                        },
                      ),
                    ),
                    leftTitles: const AxisTitles(
                      sideTitles:
                          SideTitles(showTitles: true, reservedSize: 42),
                    ),
                  ),
                  lineBarsData: [
                    for (var i = 0; i < trends.length; i++)
                      LineChartBarData(
                        color: _colors[i % 3],
                        barWidth: 2.5,
                        isCurved: true,
                        dotData: const FlDotData(show: true),
                        spots: [
                          for (var w = 0;
                              w < (trends[i]['weeks'] as List).length;
                              w++)
                            if ((trends[i]['weeks'][w]['average']) != null)
                              FlSpot(
                                  w.toDouble(),
                                  ((trends[i]['weeks'][w]['average']) as num)
                                      .toDouble()),
                        ],
                      ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _repartitionCard() {
    final rep = (data!['repartition'] as List).cast<Map<String, dynamic>>();
    if (rep.isEmpty) {
      return const SizedBox();
    }
    return Card(
      color: Colors.white,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.pie_chart_outline, color: SimColors.green),
                SizedBox(width: 8),
                Text('Répartition par produit',
                    style:
                        TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
              ],
            ),
            const Text('Part des collectes — 30 derniers jours',
                style: TextStyle(fontSize: 12, color: Colors.black45)),
            const SizedBox(height: 12),
            SizedBox(
              height: 160,
              child: PieChart(
                PieChartData(
                  sectionsSpace: 2,
                  centerSpaceRadius: 40,
                  sections: [
                    for (var i = 0; i < rep.length; i++)
                      PieChartSectionData(
                        value: (rep[i]['count'] as num).toDouble(),
                        color: Colors.primaries[i % Colors.primaries.length],
                        title: '${rep[i]['share']}%',
                        titleStyle: const TextStyle(
                            fontSize: 11,
                            color: Colors.white,
                            fontWeight: FontWeight.bold),
                        radius: 50,
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 8),
            for (var i = 0; i < rep.length; i++)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 3),
                child: Row(
                  children: [
                    Icon(Icons.circle,
                        size: 10,
                        color: Colors.primaries[i % Colors.primaries.length]),
                    const SizedBox(width: 8),
                    Expanded(
                        child: Text(rep[i]['product'].toString(),
                            style: const TextStyle(fontSize: 13))),
                    Text('${rep[i]['share']}%',
                        style: const TextStyle(fontWeight: FontWeight.bold)),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}
