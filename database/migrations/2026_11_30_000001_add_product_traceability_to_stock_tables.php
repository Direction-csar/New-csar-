<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Traçabilité catalogue produits dans le circuit de stock.
 *
 * Ajoute product_id aux opérations et mouvements tout en préservant les
 * anciens libellés. La reprise historique est progressive et conservative :
 * seules les correspondances exactes de noms sont rattachées automatiquement.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_operations') && !Schema::hasColumn('stock_operations', 'product_id')) {
            Schema::table('stock_operations', function (Blueprint $table) {
                $table->foreignId('product_id')
                    ->nullable()
                    ->after('produit')
                    ->constrained('products')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('stock_movements') && !Schema::hasColumn('stock_movements', 'product_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->foreignId('product_id')
                    ->nullable()
                    ->constrained('products')
                    ->nullOnDelete();
            });
        }

        $this->backfillStockOperations();
        $this->backfillStockMovements();
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_movements') && Schema::hasColumn('stock_movements', 'product_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropConstrainedForeignId('product_id');
            });
        }

        if (Schema::hasTable('stock_operations') && Schema::hasColumn('stock_operations', 'product_id')) {
            Schema::table('stock_operations', function (Blueprint $table) {
                $table->dropConstrainedForeignId('product_id');
            });
        }
    }

    private function backfillStockOperations(): void
    {
        if (!Schema::hasTable('stock_operations') || !Schema::hasColumn('stock_operations', 'product_id')) {
            return;
        }

        $map = $this->productNameMap();
        if ($map === []) {
            return;
        }

        DB::table('stock_operations')
            ->select(['id', 'produit'])
            ->whereNull('product_id')
            ->whereNotNull('produit')
            ->orderBy('id')
            ->chunk(200, function ($rows) use ($map) {
                foreach ($rows as $row) {
                    $key = $this->normalizeName($row->produit);
                    if ($key !== '' && isset($map[$key])) {
                        DB::table('stock_operations')->where('id', $row->id)->update(['product_id' => $map[$key]]);
                    }
                }
            });
    }

    private function backfillStockMovements(): void
    {
        if (!Schema::hasTable('stock_movements') || !Schema::hasColumn('stock_movements', 'product_id')) {
            return;
        }

        $map = $this->productNameMap();
        if ($map === []) {
            return;
        }

        $columns = ['id'];
        foreach (['produit', 'reason', 'metadata'] as $column) {
            if (Schema::hasColumn('stock_movements', $column)) {
                $columns[] = $column;
            }
        }

        DB::table('stock_movements')
            ->select($columns)
            ->whereNull('product_id')
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($map) {
                foreach ($rows as $row) {
                    $candidate = trim((string) ($row->produit ?? ''));

                    if ($candidate === '') {
                        $candidate = $this->extractProductName((string) ($row->reason ?? ''));
                    }

                    if ($candidate === '' && !empty($row->metadata)) {
                        $meta = json_decode((string) $row->metadata, true);
                        if (is_array($meta)) {
                            $candidate = trim((string) ($meta['product_name'] ?? $meta['produit'] ?? ''));
                        }
                    }

                    $key = $this->normalizeName($candidate);
                    if ($key !== '' && isset($map[$key])) {
                        DB::table('stock_movements')->where('id', $row->id)->update(['product_id' => $map[$key]]);
                    }
                }
            });
    }

    /** @return array<string, int> */
    private function productNameMap(): array
    {
        if (!Schema::hasTable('products')) {
            return [];
        }

        $map = [];
        foreach (DB::table('products')->select(['id', 'name'])->get() as $product) {
            $key = $this->normalizeName($product->name);
            // En cas d'homonymes normalisés, aucun rattachement automatique :
            // il faut éviter de fausser l'historique.
            if ($key !== '') {
                if (isset($map[$key])) {
                    $map[$key] = 0;
                } else {
                    $map[$key] = (int) $product->id;
                }
            }
        }

        return array_filter($map, fn ($id) => $id > 0);
    }

    private function extractProductName(string $reason): string
    {
        if (preg_match('/^(.+?)\s*\[\d+(?:[\.,]\d+)?\s*(?:kg|L|litres?)\]/iu', $reason, $m)) {
            return trim($m[1]);
        }
        if (preg_match('/Produit:\s*(.+?)\s*(?:\||$)/iu', $reason, $m)) {
            return trim($m[1]);
        }
        // Les libellés enrichis sont souvent « Riz [25kg] — Motif » ; sans
        // format détectable, on évite de deviner.
        return '';
    }

    private function normalizeName(?string $name): string
    {
        $value = Str::ascii((string) $name);
        $value = preg_replace('/\s+/', ' ', trim($value)) ?? '';
        return mb_strtolower($value);
    }
};
