import 'package:flutter/material.dart';
import '../models/warehouse.dart';
import '../models/product.dart';
import '../services/api_service.dart';
import '../widgets/product_picker.dart';

class InventoryFormScreen extends StatefulWidget {
  final Warehouse? warehouse;
  const InventoryFormScreen({super.key, this.warehouse});

  @override
  State<InventoryFormScreen> createState() => _InventoryFormScreenState();
}

class _InventoryFormScreenState extends State<InventoryFormScreen> {
  final _actualCtrl = TextEditingController();
  final _obsCtrl = TextEditingController();
  DateTime _date = DateTime.now();
  bool _isLoading = false;
  List<Warehouse> _warehouses = [];
  Warehouse? _selectedWarehouse;
  List<Product> _products = [];
  Product? _selectedProduct;
  int? _selectedFormatKg;
  double? _stockTheorique;
  bool _catalogueHorsLigne = false;

  @override
  void initState() {
    super.initState();
    _selectedWarehouse = widget.warehouse;
    _loadWarehouses();
    _loadProducts();
  }

  Future<void> _loadWarehouses() async {
    try {
      final wh = await ApiService.getWarehouses();
      setState(() => _warehouses = wh);
    } catch (e) {}
  }

  Future<void> _loadProducts() async {
    try {
      final prod = await ApiService.getProducts();
      final hasNet = await ApiService.hasConnection();
      setState(() {
        _products = prod;
        _catalogueHorsLigne = !hasNet;
      });
    } catch (e) {}
  }

  /// Stock théorique officiel DU PRODUIT/FORMAT dans le magasin —
  /// la comparaison porte sur le même produit (riz ≠ huile).
  Future<void> _refreshStockTheorique() async {
    final wh = _selectedWarehouse;
    final p = _selectedProduct;
    final fmt = _selectedFormatKg;
    if (wh == null || p == null || fmt == null) return;
    try {
      final status = await ApiService.getStockStatus(wh.id);
      double? found;
      for (final row in (status['products'] as List? ?? [])) {
        final pid = row['product_id'];
        final matchesId = pid != null ? pid == p.id : row['product_name'] == p.name;
        if (matchesId && (row['format_kg'] as num?)?.toDouble() == fmt.toDouble()) {
          found = (row['total_sacs'] as num?)?.toDouble() ?? 0;
          break;
        }
      }
      if (mounted) setState(() => _stockTheorique = found ?? 0);
    } catch (_) {
      if (mounted) setState(() => _stockTheorique = null);
    }
  }

  Future<void> _save() async {
    if (_selectedWarehouse == null) {
      _showError('Sélectionnez un magasin');
      return;
    }
    if (_selectedProduct == null) {
      _showError('Sélectionnez un produit officiel du catalogue');
      return;
    }
    if (_selectedFormatKg == null) {
      _showError('Sélectionnez un format de contenant');
      return;
    }
    if (_actualCtrl.text.isEmpty || double.tryParse(_actualCtrl.text) == null) {
      _showError('Stock réel invalide');
      return;
    }

    setState(() => _isLoading = true);

    final product = _selectedProduct!;
    final theoretical = _stockTheorique ?? 0;
    final actual = double.parse(_actualCtrl.text);
    final label = '${product.name} [$_selectedFormatKg${product.formatUnit}]';

    try {
      final result = await ApiService.createInventory({
        'warehouse_id': _selectedWarehouse!.id,
        'movement_date': _date.toIso8601String().split('T')[0],
        'label': label,
        'product_id': product.id,
        'format': _selectedFormatKg,
        'theoretical_sacs': theoretical,
        'actual_sacs': actual,
        'observation': _obsCtrl.text.trim(),
      });

      if (result['success'] == true) {
        final diff = result['data']['difference_sacs'] ?? 0;
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text('Inventaire ${product.name} enregistré. Écart: ${diff > 0 ? '+' : ''}$diff contenants'),
              backgroundColor: diff == 0 ? Colors.green : Colors.orange,
            ),
          );
          Navigator.pop(context, true);
        }
      } else {
        _showError(result['message'] ?? 'Erreur');
      }
    } catch (e) {
      _showError('Erreur réseau : $e');
    }

    setState(() => _isLoading = false);
  }

  void _showError(String msg) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(msg), backgroundColor: Colors.red),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ecart = _stockTheorique != null && double.tryParse(_actualCtrl.text) != null
        ? double.parse(_actualCtrl.text) - _stockTheorique!
        : null;

    return Scaffold(
      appBar: AppBar(title: const Text('Inventaire Physique')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (_warehouses.isNotEmpty)
              DropdownButtonFormField<Warehouse>(
                value: _selectedWarehouse,
                decoration: const InputDecoration(labelText: 'Magasin'),
                items: _warehouses.map((w) => DropdownMenuItem(value: w, child: Text(w.name))).toList(),
                onChanged: (v) {
                  setState(() => _selectedWarehouse = v);
                  _refreshStockTheorique();
                },
              ),
            const SizedBox(height: 16),

            ListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Date d\'inventaire'),
              subtitle: Text('${_date.day}/${_date.month}/${_date.year}'),
              trailing: const Icon(Icons.calendar_today),
              onTap: () async {
                final picked = await showDatePicker(context: context, initialDate: _date, firstDate: DateTime(2020), lastDate: DateTime.now());
                if (picked != null) setState(() => _date = picked);
              },
            ),
            const SizedBox(height: 16),

            // Inventaire PAR PRODUIT : sélection officielle obligatoire
            ProductPicker(
              products: _products,
              selected: _selectedProduct,
              offline: _catalogueHorsLigne,
              label: 'Produit à inventorier',
              onSelected: (p) {
                setState(() {
                  _selectedProduct = p;
                  _selectedFormatKg = null;
                  _stockTheorique = null;
                });
              },
            ),
            const SizedBox(height: 16),

            DropdownButtonFormField<int>(
              value: _selectedFormatKg,
              decoration: InputDecoration(
                labelText: 'Format (${_selectedProduct?.formatUnit ?? 'kg'})',
                helperText: _selectedProduct == null ? 'Sélectionnez un produit' : null,
              ),
              items: (_selectedProduct?.formats ?? const <int>[])
                  .map((f) => DropdownMenuItem(
                        value: f,
                        child: Text('$f ${_selectedProduct?.formatUnit ?? 'kg'}'),
                      ))
                  .toList(),
              onChanged: _selectedProduct == null
                  ? null
                  : (v) {
                      setState(() => _selectedFormatKg = v);
                      _refreshStockTheorique();
                    },
            ),
            const SizedBox(height: 16),

            // Stock théorique officiel du produit (lecture seule, calculé serveur)
            InputDecorator(
              decoration: const InputDecoration(
                labelText: 'Stock théorique officiel (contenants)',
              ),
              child: Text(
                _stockTheorique == null
                    ? '— sélectionnez produit et format —'
                    : _stockTheorique!.toStringAsFixed(_stockTheorique == _stockTheorique!.roundToDouble() ? 0 : 1),
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w600),
              ),
            ),
            const SizedBox(height: 16),

            TextField(
              controller: _actualCtrl,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(
                labelText: 'Stock réel compté (${_selectedProduct?.containerLabel ?? 'contenants'})',
              ),
              onChanged: (_) => setState(() {}),
            ),
            if (ecart != null)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(
                  'Écart : ${ecart > 0 ? '+' : ''}${ecart.toStringAsFixed(ecart == ecart.roundToDouble() ? 0 : 1)} contenants',
                  style: TextStyle(
                    fontWeight: FontWeight.bold,
                    color: ecart == 0 ? Colors.green[700] : Colors.orange[800],
                  ),
                ),
              ),
            const SizedBox(height: 16),

            TextField(
              controller: _obsCtrl,
              maxLines: 3,
              decoration: const InputDecoration(labelText: 'Observations / Justification écart'),
            ),
            const SizedBox(height: 24),

            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _isLoading ? null : _save,
                child: _isLoading
                    ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('ENREGISTRER L\'INVENTAIRE', style: TextStyle(fontSize: 16)),
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  void dispose() {
    _actualCtrl.dispose();
    _obsCtrl.dispose();
    super.dispose();
  }
}
