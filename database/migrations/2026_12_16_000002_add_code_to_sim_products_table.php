<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sim_products', 'code')) {
            return;
        }

        Schema::table('sim_products', function (Blueprint $table) {
            $table->string('code', 60)->nullable()->after('sim_product_category_id');
        });

        $used = [];
        foreach (DB::table('sim_products')->orderBy('id')->get(['id', 'name']) as $row) {
            $base = Str::upper(Str::slug($row->name, '_')) ?: 'PRODUIT';
            $code = $base;
            for ($i = 2; in_array($code, $used, true); $i++) {
                $code = $base.'_'.$i;
            }
            $used[] = $code;
            DB::table('sim_products')->where('id', $row->id)->update(['code' => $code]);
        }

        Schema::table('sim_products', function (Blueprint $table) {
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::table('sim_products', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
