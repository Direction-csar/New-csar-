// Tests de traçabilité produit côté Inspecteur.
import 'package:flutter_test/flutter_test.dart';
import 'package:csar_inspector/models/stock_operation.dart';

void main() {
  group('StockOperation — produit officiel', () {
    test('product_id et relation product parsés depuis l\'API', () {
      final op = StockOperation.fromJson({
        'id': 12,
        'reference': 'OPS-TEST',
        'type': 'exit',
        'status': 'executee',
        'product_id': 7,
        'product': {'id': 7, 'name': 'Riz', 'unit': 'kg', 'category': 'Céréales'},
        'produit': 'Riz',
        'unite': 'kg',
        'format': 50,
        'quantity_requested': 10,
        'quantity_executed': 10,
      });
      expect(op.productId, 7);
      expect(op.productName, 'Riz');
      expect(op.productUnit, 'kg');
      expect(op.format, '50');
      expect(op.product?['category'], 'Céréales');
    });

    test('la relation product prime sur le libellé historique', () {
      final op = StockOperation.fromJson({
        'id': 13,
        'reference': 'OPS-2',
        'type': 'entry',
        'status': 'soumise',
        'product': {'id': 3, 'name': 'Huile végétale', 'unit': 'L'},
        'produit': 'Huile végét', // ancien libellé tronqué éventuel
      });
      expect(op.productId, 3);
      expect(op.productName, 'Huile végétale');
      expect(op.productUnit, 'L');
    });

    test('ancienne opération sans product reste lisible', () {
      final op = StockOperation.fromJson({
        'id': 14,
        'reference': 'OPS-OLD',
        'type': 'exit',
        'status': 'verifiee',
        'produit': 'Riz ancien',
        'unite': 'kg',
      });
      expect(op.productId, isNull);
      expect(op.productName, 'Riz ancien');
    });

    test('le cache hors ligne conserve product_id et product', () {
      final op = StockOperation.fromJson({
        'id': 15,
        'reference': 'OPS-CACHE',
        'type': 'transfer',
        'status': 'transmise_magasinier',
        'product_id': 7,
        'product': {'id': 7, 'name': 'Riz', 'unit': 'kg'},
        'produit': 'Riz',
      });
      final json = op.toJson();
      expect(json['product_id'], 7);
      expect(json['product'], isNotNull);

      final restored = StockOperation.fromJson(json);
      expect(restored.productId, 7);
      expect(restored.productName, 'Riz');
    });
  });
}
