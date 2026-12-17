import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import 'package:uuid/uuid.dart';
import '../main.dart';
import '../services/api.dart';
import '../services/pending_store.dart';

class CollecteScreen extends StatefulWidget {
  final Map<String, dynamic> market;
  const CollecteScreen({super.key, required this.market});
  @override
  State<CollecteScreen> createState() => _CollecteScreenState();
}

class _CollecteScreenState extends State<CollecteScreen> {
  late Map<String, dynamic> market = widget.market;
  List<Map<String, dynamic>> markets = [];
  List<Map<String, dynamic>> categories = [];
  DateTime date = DateTime.now();
  final String clientUuid = const Uuid().v4();
  final notes = TextEditingController();

  /// productId -> {quantity, producer, retail, semi, wholesale, high, low}
  final Map<int, Map<String, TextEditingController>> values = {};
  final Set<int> expanded = {};

  int step = 0; // 0=identification, 1..n=categories, last=notes
  bool loading = true;
  bool submitting = false;
  bool online = true;
  String? error;

  int get totalProducts =>
      categories.fold(0, (s, c) => s + (c['products'] as List).length);
  int get stepsCount => 1 + categories.length + 1;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final res = await Api.get('/catalog?survey_type=collecte');
      final mkts = await Api.get('/markets/status');
      if (!mounted) return;
      setState(() {
        categories = (res['data'] as List).cast<Map<String, dynamic>>();
        markets = (mkts['data'] as List).cast<Map<String, dynamic>>();
        loading = false;
        online = true;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        loading = false;
        online = false;
        error = 'Catalogue indisponible (hors connexion ?)';
      });
    }
  }

  int saisisIn(Map<String, dynamic> category) {
    var n = 0;
    for (final p in category['products'] as List) {
      if (_isFilled(p['id'] as int)) n++;
    }
    return n;
  }

  bool _isFilled(int productId) {
    final v = values[productId];
    if (v == null) return false;
    return v.values.any((c) => c.text.trim().isNotEmpty && c.text.trim() != '0');
  }

  int get totalSaisis {
    var n = 0;
    for (final c in categories) {
      n += saisisIn(c);
    }
    return n;
  }

  Map<String, TextEditingController> _fieldsFor(int productId) {
    return values.putIfAbsent(productId, () => {
          for (final k in ['quantity', 'producer', 'retail', 'semi', 'wholesale', 'high', 'low'])
            k: TextEditingController(),
        });
  }

  double? _num(String s) {
    final t = s.trim().replaceAll(' ', '').replaceAll(',', '.');
    if (t.isEmpty) return null;
    return double.tryParse(t);
  }

  List<Map<String, dynamic>> _items() {
    final items = <Map<String, dynamic>>[];
    for (final entry in values.entries) {
      if (!_isFilled(entry.key)) continue;
      final v = entry.value;
      items.add({
        'product_id': entry.key,
        'quantity': _num(v['quantity']!.text),
        'producer_price': _num(v['producer']!.text),
        'retail_price': _num(v['retail']!.text),
        'semi_wholesale_price': _num(v['semi']!.text),
        'wholesale_price': _num(v['wholesale']!.text),
        'high_price': _num(v['high']!.text),
        'low_price': _num(v['low']!.text),
      });
    }
    return items;
  }

  Map<String, dynamic> _payload() => {
        'client_uuid': clientUuid,
        'market_id': market['id'],
        'collection_date': DateFormat('yyyy-MM-dd').format(date),
        'survey_type': 'collecte',
        'notes': notes.text.trim(),
        'items': _items(),
      };

  Future<void> _submit() async {
    final items = _items();
    if (items.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Saisissez au moins un produit')));
      return;
    }
    setState(() => submitting = true);
    try {
      await Api.post('/fiches', _payload());
      if (!mounted) return;
      await _showDone('Fiche envoyée', 'Votre fiche a été transmise au CSAR.');
    } catch (_) {
      await PendingStore.add(_payload());
      if (!mounted) return;
      await _showDone('Fiche enregistrée hors-ligne',
          'Elle sera synchronisée automatiquement dès que le réseau reviendra.');
    } finally {
      if (mounted) setState(() => submitting = false);
    }
  }

  Future<void> _showDone(String title, String message) async {
    await showDialog(
      context: context,
      builder: (_) => AlertDialog(
        title: Text(title),
        content: Text(message),
        actions: [
          FilledButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('OK'),
          ),
        ],
      ),
    );
    if (mounted) Navigator.of(context).pop();
  }

  @override
  Widget build(BuildContext context) {
    final isLast = step == stepsCount - 1;
    return Scaffold(
      appBar: AppBar(
        title: Column(
          children: [
            const Text('Collecte CSAR',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
            Text('$totalSaisis / $totalProducts produits saisis',
                style: const TextStyle(fontSize: 12, color: Colors.white70)),
          ],
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: Chip(
              avatar: Icon(online ? Icons.wifi : Icons.wifi_off,
                  size: 16, color: Colors.white),
              label: Text(online ? 'En ligne' : 'Hors ligne',
                  style: const TextStyle(color: Colors.white, fontSize: 12)),
              backgroundColor:
                  online ? Colors.white24 : Colors.red.shade400,
              side: BorderSide.none,
            ),
          ),
        ],
      ),
      body: loading
          ? const Center(child: CircularProgressIndicator())
          : categories.isEmpty
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Text(error ?? 'Aucun produit configuré',
                        textAlign: TextAlign.center),
                  ),
                )
              : Column(
                  children: [
                    _stepChips(),
                    Expanded(child: _stepBody()),
                    _bottomBar(isLast),
                  ],
                ),
    );
  }

  Widget _stepChips() {
    final chips = <Widget>[
      _chip(0, 'Identification', Icons.assignment_ind, step == 0, null),
      for (var i = 0; i < categories.length; i++)
        _chip(i + 1, categories[i]['name'].toString(), Icons.grain, step == i + 1,
            '${saisisIn(categories[i])}/${(categories[i]['products'] as List).length}'),
      _chip(stepsCount - 1, 'Notes', Icons.notes, isLastStep(), null),
    ];
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 8),
        child: Row(children: chips),
      ),
    );
  }

  bool isLastStep() => step == stepsCount - 1;

  Widget _chip(int index, String label, IconData icon, bool active, String? count) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 4),
      child: ChoiceChip(
        selected: active,
        onSelected: (_) => setState(() => step = index),
        avatar: Icon(icon, size: 16,
            color: active ? Colors.white : SimColors.green),
        label: Text(count == null ? label : '$label  $count',
            style: TextStyle(
                fontSize: 12, color: active ? Colors.white : Colors.black87)),
        selectedColor: SimColors.green,
        backgroundColor: SimColors.greenSoft,
        side: BorderSide.none,
      ),
    );
  }

  Widget _stepBody() {
    if (step == 0) return _identification();
    if (isLastStep()) return _notes();
    final category = categories[step - 1];
    return _categoryForm(category);
  }

  Widget _identification() {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text('Marché de collecte *',
            style: Theme.of(context).textTheme.titleMedium),
        const Text('Choisissez le marché pour cette fiche (1 fiche = 1 marché).',
            style: TextStyle(fontSize: 12, color: Colors.black54)),
        const SizedBox(height: 10),
        Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            for (final m in markets)
              ChoiceChip(
                selected: m['id'] == market['id'],
                onSelected: (_) => setState(() => market = m),
                avatar: const Icon(Icons.storefront, size: 16),
                label: Text(m['name'].toString()),
                selectedColor: SimColors.green,
                labelStyle: TextStyle(
                    color: m['id'] == market['id'] ? Colors.white : null),
              ),
          ],
        ),
        const SizedBox(height: 20),
        Text('Date de collecte *',
            style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        InkWell(
          onTap: () async {
            final picked = await showDatePicker(
              context: context,
              initialDate: date,
              firstDate: DateTime.now().subtract(const Duration(days: 14)),
              lastDate: DateTime.now(),
              locale: const Locale('fr'),
            );
            if (picked != null) setState(() => date = picked);
          },
          child: InputDecorator(
            decoration: const InputDecoration(
                prefixIcon: Icon(Icons.calendar_today)),
            child: Text(DateFormat('EEEE d MMMM yyyy', 'fr').format(date)),
          ),
        ),
        const SizedBox(height: 24),
        FilledButton.icon(
          onPressed: () => setState(() => step = 1),
          icon: const Icon(Icons.arrow_forward),
          label: const Text('Commencer la saisie'),
          style: FilledButton.styleFrom(
            backgroundColor: SimColors.green,
            padding: const EdgeInsets.symmetric(vertical: 14),
          ),
        ),
      ],
    );
  }

  Widget _categoryForm(Map<String, dynamic> category) {
    final products = (category['products'] as List).cast<Map<String, dynamic>>();
    final betail = category['kind'] == 'betail';
    return ListView(
      padding: const EdgeInsets.all(12),
      children: [
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: betail ? SimColors.brown : SimColors.green,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(category['name'].toString(),
                  style: const TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 16)),
              Text('${saisisIn(category)} / ${products.length} saisis',
                  style: const TextStyle(color: Colors.white70, fontSize: 12)),
            ],
          ),
        ),
        if (betail)
          const Padding(
            padding: EdgeInsets.only(top: 8, left: 4),
            child: Text('Prix élevé · moins élevé · moyenne calculée auto',
                style: TextStyle(fontSize: 12, color: Colors.black45)),
          ),
        const SizedBox(height: 8),
        for (final p in products) _productCard(p, betail),
      ],
    );
  }

  Widget _productCard(Map<String, dynamic> p, bool betail) {
    final id = p['id'] as int;
    final fields = _fieldsFor(id);
    final open = expanded.contains(id) || _isFilled(id);
    return Card(
      color: Colors.white,
      child: Column(
        children: [
          ListTile(
            leading: CircleAvatar(
              backgroundColor: betail ? Colors.brown.shade50 : SimColors.greenSoft,
              child: Icon(betail ? Icons.pets : Icons.grain,
                  color: betail ? SimColors.brown : SimColors.green, size: 20),
            ),
            title: Text(p['name'].toString(),
                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
                maxLines: 2,
                overflow: TextOverflow.ellipsis),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: SimColors.yellow.withValues(alpha: .25),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(p['unit']?.toString() ?? '',
                      style: const TextStyle(fontSize: 11)),
                ),
                Icon(open ? Icons.expand_less : Icons.expand_more),
              ],
            ),
            onTap: () => setState(
                () => open ? expanded.remove(id) : expanded.add(id)),
          ),
          if (open)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
              child: betail ? _betailFields(fields) : _priceFields(fields),
            ),
        ],
      ),
    );
  }

  Widget _numField(TextEditingController c, String label,
      {void Function(String)? onChanged}) {
    return TextField(
      controller: c,
      keyboardType: TextInputType.number,
      inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
      onChanged: (v) {
        onChanged?.call(v);
        setState(() {});
      },
      decoration: InputDecoration(
        labelText: label,
        isDense: true,
        contentPadding:
            const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      ),
    );
  }

  Widget _priceFields(Map<String, TextEditingController> f) {
    return Column(
      children: [
        Row(children: [
          Expanded(child: _numField(f['quantity']!, 'Quantité')),
          const SizedBox(width: 8),
          Expanded(child: _numField(f['producer']!, 'Producteur')),
        ]),
        const SizedBox(height: 8),
        Row(children: [
          Expanded(child: _numField(f['retail']!, 'Détail')),
          const SizedBox(width: 8),
          Expanded(child: _numField(f['semi']!, 'Demi-gros')),
        ]),
        const SizedBox(height: 8),
        Row(children: [
          Expanded(child: _numField(f['wholesale']!, 'Gros')),
          const Expanded(child: SizedBox()),
        ]),
      ],
    );
  }

  Widget _betailFields(Map<String, TextEditingController> f) {
    final high = _num(f['high']!.text);
    final low = _num(f['low']!.text);
    final avg = (high != null && low != null) ? (high + low) / 2 : null;
    final fmt = NumberFormat('#,###', 'fr');
    return Column(
      children: [
        Row(children: [
          Expanded(child: _numField(f['high']!, 'Élevé')),
          const SizedBox(width: 8),
          Expanded(child: _numField(f['low']!, 'Moins élevé')),
        ]),
        const SizedBox(height: 8),
        InputDecorator(
          decoration: const InputDecoration(
            labelText: 'Moyenne',
            isDense: true,
            contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 10),
          ),
          child: Text(avg == null ? '—' : '${fmt.format(avg)} FCFA',
              style: const TextStyle(fontWeight: FontWeight.bold)),
        ),
      ],
    );
  }

  Widget _notes() {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text('Notes et observations',
            style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        TextField(
          controller: notes,
          maxLines: 6,
          decoration: const InputDecoration(
            hintText:
                'Ruptures de stock, prix inhabituel, absence de produit, contexte du marché…',
          ),
        ),
        const SizedBox(height: 20),
        Card(
          color: SimColors.greenSoft,
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Résumé',
                    style: TextStyle(fontWeight: FontWeight.bold)),
                const SizedBox(height: 6),
                Text('Marché : ${market['name']}'),
                Text('Date : ${DateFormat('dd/MM/yyyy').format(date)}'),
                Text('Produits saisis : $totalSaisis / $totalProducts'),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _bottomBar(bool isLast) {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 10, 16, 16),
      child: SafeArea(
        child: Row(
          children: [
            if (step > 0)
              OutlinedButton.icon(
                onPressed: () => setState(() => step--),
                icon: const Icon(Icons.arrow_back),
                label: const Text('Préc.'),
              ),
            const Spacer(),
            if (!isLast)
              FilledButton.icon(
                onPressed: () => setState(() => step++),
                icon: const Icon(Icons.arrow_forward),
                label: const Text('Suivant'),
                style: FilledButton.styleFrom(
                    backgroundColor: SimColors.green,
                    padding: const EdgeInsets.symmetric(
                        horizontal: 24, vertical: 12)),
              )
            else
              FilledButton.icon(
                onPressed: submitting ? null : _submit,
                icon: submitting
                    ? const SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(
                            strokeWidth: 2, color: Colors.white))
                    : const Icon(Icons.send),
                label: Text(submitting ? 'Envoi…' : 'Valider et envoyer'),
                style: FilledButton.styleFrom(
                    backgroundColor: SimColors.green,
                    padding: const EdgeInsets.symmetric(
                        horizontal: 24, vertical: 12)),
              ),
          ],
        ),
      ),
    );
  }
}
