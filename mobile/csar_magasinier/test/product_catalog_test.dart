// Tests du catalogue produits officiel (APK Magasinier).
import 'package:flutter_test/flutter_test.dart';
import 'package:csar_warehouse_keeper/models/product.dart';
import 'package:csar_warehouse_keeper/models/stock_movement.dart';

void main() {
  group('Product — catalogue officiel', () {
    test('parsing complet depuis l\'API', () {
      final p = Product.fromJson({
        'id': 7,
        'name': 'Riz',
        'category': 'Céréales',
        'unit': 'kg',
        'formats_kg': [25, 50],
      });
      expect(p.id, 7);
      expect(p.name, 'Riz');
      expect(p.formatUnit, 'kg');
      expect(p.containerLabel, 'Sacs');
      expect(p.formats, [25, 50]);
      expect(p.isLiquid, isFalse);
    });

    test('produit liquide : unité L, bidons, formats litres', () {
      final p = Product.fromJson({
        'id': 3,
        'name': 'Huile',
        'category': 'Huiles',
        'unit': 'L',
        'formats_kg': [5, 20],
      });
      expect(p.isLiquid, isTrue);
      expect(p.formatUnit, 'L');
      expect(p.containerLabel, 'Bidons');
      expect(p.formats, [5, 20]);
    });

    test('formats de secours adaptés à l\'unité si absents', () {
      final riz = Product(id: 1, name: 'Riz', category: '', unit: 'kg', formatsKg: const []);
      expect(riz.formats, contains(50));
      final huile = Product(id: 2, name: 'Huile', category: '', unit: 'litre', formatsKg: const []);
      expect(huile.formats, contains(20));
      expect(huile.formats, isNot(contains(50)));
    });
  });

  group('StockMovement — traçabilité product_id', () {
    test('product_id et format conservés dans le cache local (aller-retour)', () {
      final m = StockMovement(
        warehouseId: 4,
        movementDate: '2026-11-30',
        label: 'Riz [50kg] — test',
        reference: 'T-1',
        movementType: 'entry',
        productId: 7,
        format: 50,
        entrySacs: 10,
        entryKg: 500,
      );
      final dbRow = m.toLocalDb();
      expect(dbRow['product_id'], 7);
      expect(dbRow['format'], 50);

      final restored = StockMovement.fromLocalDb({
        ...dbRow,
        'id': 1,
        'is_synced': 0,
        'status': 'draft',
      });
      expect(restored.productId, 7);
      expect(restored.format, 50);
    });

    test('product_id présent dans le payload JSON de synchronisation', () {
      final m = StockMovement(
        warehouseId: 4,
        movementDate: '2026-11-30',
        label: 'Riz [50kg] — test',
        reference: 'T-2',
        movementType: 'exit',
        productId: 7,
        format: 50,
      );
      final json = m.toJson();
      expect(json['product_id'], 7);
      expect(json['format'], 50);
    });

    test('les anciens mouvements sans product_id restent lisibles', () {
      final m = StockMovement.fromLocalDb({
        'id': 9,
        'warehouse_id': 4,
        'movement_date': '2026-01-01',
        'label': 'Riz [50kg] — ancien',
        'reference': 'OLD-1',
        'movement_type': 'entry',
        'status': 'synced',
        'is_synced': 1,
      });
      expect(m.productId, isNull);
      expect(m.label, contains('Riz'));
    });
  });
}
