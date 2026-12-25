import 'package:flutter/material.dart';
import '../models/warehouse.dart';
import '../models/product.dart';
import '../services/api_service.dart';
import '../widgets/product_picker.dart';

class TransferFormScreen extends StatefulWidget {
  final Warehouse? warehouse;
  const TransferFormScreen({super.key, this.warehouse});

  @override
  State<TransferFormScreen> createState() => _TransferFormScreenState();
}

class _TransferFormScreenState extends State<TransferFormScreen> {
  final _sacsCtrl = TextEditingController();
  final _kgCtrl = TextEditingController();
  final _obsCtrl = TextEditingController();
  DateTime _date = DateTime.now();
  bool _isLoading = false;
  List<Warehouse> _warehouses = [];
  Warehouse? _sourceWarehouse;
  Warehouse? _destWarehouse;
  List<Product> _products = [];
  Product? _selectedProduct;
  int? _selectedFormatKg;
  double? _stockSource;
  bool _catalogueHorsLigne = false;

  @override
  void initState() {
    super.initState();
    _sourceWarehouse = widget.warehouse;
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

  /// Stock disponible du produit/format dans le magasin SOURCE.
  /// Le serveur rejette tout transfert incohérent ; cet affichage
  /// permet au magasinier de contrôler avant l'envoi.
  Future<void> _refreshStockSource() async {
    final wh = _sourceWarehouse;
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
      if (mounted) setState(() => _stockSource = found ?? 0);
    } catch (_) {
      if (mounted) setState(() => _stockSource = null);
    }
  }

  Future<void> _save() async {
    if (_sourceWarehouse == null) {
      _showError('Sélectionnez le magasin source');
      return;
    }
    if (_destWarehouse == null) {
      _showError('Sélectionnez le magasin destination');
      return;
    }
    if (_selectedProduct == null) {
      _showError('Sélectionnez un produit officiel du catalogue');
      return;
    }
    if (_selectedFormatKg == null) {
      _showError('Sélectionnez un format');
      return;
    }
    if (_sacsCtrl.text.isEmpty || double.tryParse(_sacsCtrl.text) == null) {
      _showError('Quantité invalide');
      return;
    }

    setState(() => _isLoading = true);
    final unit = _selectedProduct?.formatUnit ?? 'kg';
    final sacs = double.parse(_sacsCtrl.text);
    final kg = sacs * _selectedFormatKg!;
    final label = '${_selectedProduct!.name} [${_selectedFormatKg}$unit]';

    try {
      final result = await ApiService.createTransfer({
        'warehouse_id': _sourceWarehouse!.id,
        'destination_warehouse_id': _destWarehouse!.id,
        'movement_date': _date.toIso8601String().split('T')[0],
        'label': label,
        'product_id': _selectedProduct!.id,
        'format': _selectedFormatKg,
        'sacs': sacs,
        'kg': kg,
        'observation': _obsCtrl.text.trim(),
        'client_ref': 'TRF-${DateTime.now().millisecondsSinceEpoch}',
      });

      if (result['success'] == true) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Transfert ${result['data']['numero_transfert']} effectué !'), backgroundColor: Colors.green),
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

  void _updateKg() {
    final s = double.tryParse(_sacsCtrl.text);
    if (s != null && _selectedFormatKg != null) {
      _kgCtrl.text = (s * _selectedFormatKg!).toStringAsFixed(0);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Transfert Inter-Magasin')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Magasin source
            if (_warehouses.isNotEmpty)
              DropdownButtonFormField<Warehouse>(
                value: _sourceWarehouse,
                decoration: const InputDecoration(labelText: 'Magasin Source'),
                items: _warehouses.map((w) => DropdownMenuItem(value: w, child: Text(w.name))).toList(),
                onChanged: (v) {
                  setState(() => _sourceWarehouse = v);
                  _refreshStockSource();
                },
              ),
            const SizedBox(height: 16),

            // Magasin destination
            if (_warehouses.isNotEmpty)
              DropdownButtonFormField<Warehouse>(
                value: _destWarehouse,
                decoration: const InputDecoration(labelText: 'Magasin Destination'),
                items: _warehouses
                    .where((w) => w.id != _sourceWarehouse?.id)
                    .map((w) => DropdownMenuItem(value: w, child: Text(w.name)))
                    .toList(),
                onChanged: (v) => setState(() => _destWarehouse = v),
              ),
            const SizedBox(height: 16),

            // Date
            ListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Date'),
              subtitle: Text('${_date.day}/${_date.month}/${_date.year}'),
              trailing: const Icon(Icons.calendar_today),
              onTap: () async {
                final picked = await showDatePicker(context: context, initialDate: _date, firstDate: DateTime(2020), lastDate: DateTime.now());
                if (picked != null) setState(() => _date = picked);
              },
            ),
            const SizedBox(height: 16),

            // Produit officiel — recherche catalogue (obligatoire)
            ProductPicker(
              products: _products,
              selected: _selectedProduct,
              offline: _catalogueHorsLigne,
              onSelected: (p) {
                setState(() {
                  _selectedProduct = p;
                  _selectedFormatKg = null;
                  _stockSource = null;
                });
              },
            ),
            const SizedBox(height: 16),

            // Format (unité selon le produit : kg, L...)
            DropdownButtonFormField<int>(
              value: _selectedFormatKg,
              decoration: InputDecoration(
                labelText: 'Format (${_selectedProduct?.formatUnit ?? 'kg'})',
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
                      setState(() { _selectedFormatKg = v; _updateKg(); });
                      _refreshStockSource();
                    },
            ),
            if (_stockSource != null && _selectedProduct != null && _selectedFormatKg != null)
              Padding(
                padding: const EdgeInsets.only(top: 6),
                child: Text(
                  'Stock source disponible : ${_stockSource == _stockSource!.roundToDouble() ? _stockSource!.toStringAsFixed(0) : _stockSource!.toStringAsFixed(1)} ${_selectedProduct!.containerLabel.toLowerCase()} — le même produit sera crédité au magasin destinataire',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                    color: (_stockSource ?? 0) > 0 ? Colors.green[700] : Colors.red[700],
                  ),
                ),
              ),
            const SizedBox(height: 16),

            // Sacs et KG
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _sacsCtrl,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(
                      labelText: _selectedProduct?.containerLabel ?? 'Sacs',
                    ),
                    onChanged: (_) => _updateKg(),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TextField(
                    controller: _kgCtrl,
                    readOnly: true,
                    decoration: InputDecoration(
                      labelText: '${(_selectedProduct?.formatUnit ?? 'kg').toUpperCase()}${_selectedFormatKg != null ? ' (×$_selectedFormatKg)' : ''}',
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Observation
            TextField(
              controller: _obsCtrl,
              maxLines: 2,
              decoration: const InputDecoration(labelText: 'Observations'),
            ),
            const SizedBox(height: 24),

            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _isLoading ? null : _save,
                child: _isLoading
                    ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('EFFECTUER LE TRANSFERT', style: TextStyle(fontSize: 16)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
