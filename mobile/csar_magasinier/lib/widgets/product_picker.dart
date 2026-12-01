import 'package:flutter/material.dart';
import '../models/product.dart';

/// Sélecteur de produit officiel avec recherche instantanée.
///
/// La saisie libre est impossible : l'utilisateur choisit obligatoirement
/// un produit du catalogue synchronisé (serveur ou cache hors ligne).
class ProductPicker extends StatelessWidget {
  final List<Product> products;
  final Product? selected;
  final ValueChanged<Product> onSelected;
  final String label;
  final bool offline;

  const ProductPicker({
    super.key,
    required this.products,
    required this.selected,
    required this.onSelected,
    this.label = 'Produit officiel',
    this.offline = false,
  });

  Future<void> _openSearch(BuildContext context) async {
    final result = await showModalBottomSheet<Product>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (_) => _ProductSearchSheet(products: products),
    );
    if (result != null) {
      onSelected(result);
    }
  }

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: products.isEmpty ? null : () => _openSearch(context),
      borderRadius: BorderRadius.circular(4),
      child: InputDecorator(
        decoration: InputDecoration(
          labelText: label,
          suffixIcon: const Icon(Icons.search),
          helperText: products.isEmpty
              ? 'Catalogue vide — synchronisez une première fois'
              : (offline ? 'Mode hors ligne — catalogue synchronisé' : null),
        ),
        child: Text(
          selected == null
              ? 'Rechercher et sélectionner…'
              : '${selected!.name}  •  ${selected!.unit}${selected!.category.isNotEmpty ? '  •  ${selected!.category}' : ''}',
          style: TextStyle(
            fontSize: 16,
            color: selected == null ? Colors.grey : Colors.black87,
            fontWeight: selected == null ? FontWeight.normal : FontWeight.w600,
          ),
        ),
      ),
    );
  }
}

class _ProductSearchSheet extends StatefulWidget {
  final List<Product> products;
  const _ProductSearchSheet({required this.products});

  @override
  State<_ProductSearchSheet> createState() => _ProductSearchSheetState();
}

class _ProductSearchSheetState extends State<_ProductSearchSheet> {
  final _searchCtrl = TextEditingController();
  String _query = '';

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final q = _query.trim().toLowerCase();
    final filtered = widget.products.where((p) {
      if (q.isEmpty) return true;
      return p.name.toLowerCase().contains(q) ||
          p.category.toLowerCase().contains(q);
    }).toList();

    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: SafeArea(
        child: SizedBox(
          height: MediaQuery.of(context).size.height * 0.75,
          child: Column(
            children: [
              const SizedBox(height: 8),
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: Colors.grey[400],
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(12),
                child: TextField(
                  controller: _searchCtrl,
                  autofocus: true,
                  decoration: const InputDecoration(
                    prefixIcon: Icon(Icons.search),
                    hintText: 'Rechercher un produit par nom ou catégorie…',
                    border: OutlineInputBorder(),
                  ),
                  onChanged: (v) => setState(() => _query = v),
                ),
              ),
              Expanded(
                child: filtered.isEmpty
                    ? const Center(
                        child: Text('Aucun produit officiel ne correspond.\nLa création de produit est interdite.',
                            textAlign: TextAlign.center),
                      )
                    : ListView.separated(
                        itemCount: filtered.length,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (context, i) {
                          final p = filtered[i];
                          return ListTile(
                            title: Text(p.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text(
                              '${p.category.isNotEmpty ? '${p.category} • ' : ''}Unité : ${p.unit} • Formats : ${p.formats.map((f) => '$f${p.formatUnit}').join(', ')}',
                            ),
                            trailing: Text('#${p.id}', style: const TextStyle(color: Colors.grey, fontSize: 12)),
                            onTap: () => Navigator.pop(context, p),
                          );
                        },
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
