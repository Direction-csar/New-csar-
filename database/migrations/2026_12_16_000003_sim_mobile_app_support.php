<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sim_mobile_collections', function (Blueprint $table) {
            if (!Schema::hasColumn('sim_mobile_collections', 'high_price')) {
                $table->decimal('high_price', 10, 2)->nullable()->after('semi_wholesale_price');
            }
            if (!Schema::hasColumn('sim_mobile_collections', 'low_price')) {
                $table->decimal('low_price', 10, 2)->nullable()->after('high_price');
            }
        });

        Schema::table('sim_products', function (Blueprint $table) {
            if (!Schema::hasColumn('sim_products', 'survey_type')) {
                $table->string('survey_type', 20)->nullable()->after('origin_type')->index();
            }
        });

        Schema::table('sim_fiches', function (Blueprint $table) {
            if (!Schema::hasColumn('sim_fiches', 'client_uuid')) {
                $table->string('client_uuid', 64)->nullable()->unique();
            }
        });

        Schema::table('sim_collectors', function (Blueprint $table) {
            if (!Schema::hasColumn('sim_collectors', 'read_notifications_at')) {
                $table->timestamp('read_notifications_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sim_mobile_collections', function (Blueprint $table) {
            $table->dropColumn(['high_price', 'low_price']);
        });
        Schema::table('sim_products', function (Blueprint $table) {
            $table->dropColumn('survey_type');
        });
        Schema::table('sim_fiches', function (Blueprint $table) {
            $table->dropUnique(['client_uuid']);
            $table->dropColumn('client_uuid');
        });
        Schema::table('sim_collectors', function (Blueprint $table) {
            $table->dropColumn('read_notifications_at');
        });
    }
};
