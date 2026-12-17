<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sim_fiches')) {
            Schema::create('sim_fiches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('collector_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('sim_market_id')->nullable();
                $table->date('collected_on');
                $table->unsignedSmallInteger('iso_year');
                $table->unsignedTinyInteger('iso_week');
                $table->string('survey_type', 20)->default('collecte');
                $table->string('status', 20)->default('draft');
                $table->text('observations')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'collected_on']);
                $table->index(['iso_year', 'iso_week']);
                $table->index(['collector_id', 'sim_market_id', 'iso_year', 'iso_week'], 'sim_fiches_lookup_idx');
            });
        }

        Schema::table('sim_mobile_collections', function (Blueprint $table) {
            if (!Schema::hasColumn('sim_mobile_collections', 'fiche_id')) {
                $table->unsignedBigInteger('fiche_id')->nullable()->index();
            }
            if (!Schema::hasColumn('sim_mobile_collections', 'survey_type')) {
                $table->string('survey_type', 20)->default('collecte');
            }
            if (!Schema::hasColumn('sim_mobile_collections', 'semi_wholesale_price')) {
                $table->decimal('semi_wholesale_price', 10, 2)->nullable();
            }
        });

        $this->backfill();
    }

    private function backfill(): void
    {
        $fiches = [];

        DB::table('sim_mobile_collections')
            ->whereNull('fiche_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$fiches) {
                foreach ($rows as $row) {
                    $date = Carbon::parse($row->collection_date);
                    $key = implode('|', [$row->collector_id, $row->market_id ?? 0, $date->isoWeekYear, $date->isoWeek, $row->survey_type ?? 'collecte']);

                    if (!isset($fiches[$key])) {
                        $fiches[$key] = DB::table('sim_fiches')->insertGetId([
                            'collector_id' => $row->collector_id,
                            'sim_market_id' => $row->market_id,
                            'collected_on' => $date->toDateString(),
                            'iso_year' => $date->isoWeekYear,
                            'iso_week' => $date->isoWeek,
                            'survey_type' => $row->survey_type ?? 'collecte',
                            'status' => 'submitted',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('sim_mobile_collections')->where('id', $row->id)->update(['fiche_id' => $fiches[$key]]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('sim_mobile_collections', function (Blueprint $table) {
            foreach (['fiche_id', 'survey_type', 'semi_wholesale_price'] as $column) {
                if (Schema::hasColumn('sim_mobile_collections', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('sim_fiches');
    }
};
