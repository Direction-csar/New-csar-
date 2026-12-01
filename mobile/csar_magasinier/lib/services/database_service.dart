import 'dart:convert';
import 'package:sqflite/sqflite.dart';
import 'package:path/path.dart';
import '../models/stock_movement.dart';
import '../models/product.dart';

class DatabaseService {
  static Database? _db;

  static Future<Database> get database async {
    if (_db != null) return _db!;
    try {
      _db = await _initDb().timeout(const Duration(seconds: 10));
    } catch (_) {
      _db = null;
      rethrow;
    }
    return _db!;
  }

  static Future<Database> _initDb() async {
    final path = join(await getDatabasesPath(), 'csar_warehouse.db');
    return await openDatabase(
      path,
      version: 2,
      onUpgrade: (db, oldVersion, newVersion) async {
        if (oldVersion < 2) {
          // Catalogue produits hors ligne + traçabilité product_id.
          await db.execute('''
            CREATE TABLE IF NOT EXISTS products (
              id INTEGER PRIMARY KEY,
              name TEXT NOT NULL,
              category TEXT,
              unit TEXT DEFAULT 'kg',
              formats_kg TEXT DEFAULT '[]',
              synced_at TEXT
            )
          ''');
          try {
            await db.execute('ALTER TABLE stock_movements ADD COLUMN product_id INTEGER');
          } catch (_) {}
          try {
            await db.execute('ALTER TABLE stock_movements ADD COLUMN format REAL');
          } catch (_) {}
        }
      },
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE stock_movements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            warehouse_id INTEGER NOT NULL,
            movement_date TEXT NOT NULL,
            label TEXT NOT NULL,
            position TEXT,
            entry_sacs REAL DEFAULT 0,
            entry_kg REAL DEFAULT 0,
            exit_sacs REAL DEFAULT 0,
            exit_kg REAL DEFAULT 0,
            balance_sacs REAL DEFAULT 0,
            balance_kg REAL DEFAULT 0,
            observation TEXT,
            reference TEXT UNIQUE NOT NULL,
            product_id INTEGER,
            format REAL,
            movement_type TEXT NOT NULL,
            status TEXT DEFAULT 'draft',
            is_synced INTEGER DEFAULT 0,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
          )
        ''');

        await db.execute('''
          CREATE TABLE products (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            category TEXT,
            unit TEXT DEFAULT 'kg',
            formats_kg TEXT DEFAULT '[]',
            synced_at TEXT
          )
        ''');

        await db.execute('''
          CREATE TABLE warehouses (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            code TEXT,
            location TEXT,
            capacity REAL DEFAULT 0,
            current_stock REAL DEFAULT 0,
            status TEXT DEFAULT 'active'
          )
        ''');
      },
    );
  }

  // INSERT local
  static Future<int> insertMovement(StockMovement m) async {
    final db = await database;
    return await db.insert('stock_movements', m.toLocalDb());
  }

  // GET pending sync
  static Future<List<StockMovement>> getPendingSync() async {
    final db = await database;
    final maps = await db.query('stock_movements', where: 'is_synced = 0');
    return maps.map((m) => StockMovement.fromLocalDb(m)).toList();
  }

  // GET by warehouse
  static Future<List<StockMovement>> getMovementsByWarehouse(int warehouseId) async {
    final db = await database;
    final maps = await db.query(
      'stock_movements',
      where: 'warehouse_id = ?',
      whereArgs: [warehouseId],
      orderBy: 'movement_date DESC',
    );
    return maps.map((m) => StockMovement.fromLocalDb(m)).toList();
  }

  // GET all movements
  static Future<List<StockMovement>> getAllMovements() async {
    final db = await database;
    final maps = await db.query('stock_movements', orderBy: 'movement_date DESC');
    return maps.map((m) => StockMovement.fromLocalDb(m)).toList();
  }

  // MARK synced
  static Future<void> markSynced(int localId) async {
    final db = await database;
    await db.update(
      'stock_movements',
      {'is_synced': 1, 'status': 'synced'},
      where: 'id = ?',
      whereArgs: [localId],
    );
  }

  // DELETE all
  static Future<void> clearMovements() async {
    final db = await database;
    await db.delete('stock_movements');
  }

  // WAREHOUSES
  static Future<void> saveWarehouses(List<Map<String, dynamic>> list) async {
    final db = await database;
    await db.delete('warehouses');
    for (final w in list) {
      await db.insert('warehouses', w);
    }
  }

  static Future<List<Map<String, dynamic>>> getWarehouses() async {
    final db = await database;
    return await db.query('warehouses', orderBy: 'name');
  }

  // ------------------------------------------------------------------
  // CATALOGUE PRODUITS — cache hors ligne (produits actifs uniquement,
  // synchronisés depuis le serveur ; jamais de création locale).
  // ------------------------------------------------------------------
  static Future<void> saveProducts(List<Product> products) async {
    final db = await database;
    await db.delete('products');
    final now = DateTime.now().toIso8601String();
    for (final p in products) {
      await db.insert('products', {
        'id': p.id,
        'name': p.name,
        'category': p.category,
        'unit': p.unit,
        'formats_kg': jsonEncode(p.formatsKg),
        'synced_at': now,
      });
    }
  }

  static Future<List<Product>> getCachedProducts() async {
    try {
      final db = await database;
      final rows = await db.query('products', orderBy: 'category, name');
      return rows.map((r) {
        List<int> formats = [];
        try {
          formats = (jsonDecode((r['formats_kg'] as String?) ?? '[]') as List)
              .map((e) => (e as num).toInt())
              .toList();
        } catch (_) {}
        return Product(
          id: r['id'] as int,
          name: r['name'] as String,
          category: (r['category'] as String?) ?? '',
          unit: (r['unit'] as String?) ?? 'kg',
          formatsKg: formats,
        );
      }).toList();
    } catch (_) {
      return [];
    }
  }

  /// Date de dernière synchronisation du catalogue (affichage offline).
  static Future<String?> productsSyncedAt() async {
    try {
      final db = await database;
      final rows = await db.query('products', columns: ['synced_at'], limit: 1);
      return rows.isNotEmpty ? rows.first['synced_at'] as String? : null;
    } catch (_) {
      return null;
    }
  }
}
