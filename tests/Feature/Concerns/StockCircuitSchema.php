<?php

namespace Tests\Feature\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Schéma SQLite minimal du circuit des stocks, partagé par les tests. */
trait StockCircuitSchema
{
    protected function createSchema(): void
    {
        foreach (['inspector_warehouse_assignments', 'stock_operations', 'stock_movements', 'warehouses', 'products', 'stocks', 'users', 'audit_logs', 'notifications', 'personal_access_tokens'] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password')->nullable();
            $t->string('role')->default('agent');
            $t->unsignedBigInteger('role_id')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->timestamp('last_activity')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('address')->nullable();
            $t->string('region')->nullable();
            $t->string('city')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->decimal('capacity', 15, 2)->nullable();
            $t->decimal('current_stock', 15, 2)->nullable();
            $t->string('status')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('inspector_warehouse_assignments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('inspector_id');
            $t->unsignedBigInteger('warehouse_id');
            $t->unsignedBigInteger('assigned_by')->nullable();
            $t->string('note')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamp('revoked_at')->nullable();
            $t->unsignedBigInteger('revoked_by')->nullable();
            $t->timestamps();
            $t->unique(['inspector_id', 'warehouse_id']);
        });

        Schema::create('stock_operations', function (Blueprint $t) {
            $t->id();
            $t->string('reference')->unique();
            $t->string('type');
            $t->unsignedBigInteger('warehouse_id');
            $t->unsignedBigInteger('destination_warehouse_id')->nullable();
            $t->string('produit')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('unite')->nullable();
            $t->unsignedSmallInteger('format')->nullable();
            $t->decimal('quantity_requested', 14, 2);
            $t->decimal('quantity_requested_kg', 14, 2)->nullable();
            $t->decimal('quantity_executed', 14, 2)->nullable();
            $t->decimal('quantity_executed_kg', 14, 2)->nullable();
            $t->text('instructions')->nullable();
            $t->text('dtl_comment')->nullable();
            $t->text('inspector_comment')->nullable();
            $t->text('anomaly_report')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->json('attachments')->nullable();
            $t->string('status')->default('soumise');
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('dtl_assigned_by')->nullable();
            $t->timestamp('dtl_assigned_at')->nullable();
            $t->unsignedBigInteger('assigned_inspector_id')->nullable();
            $t->timestamp('inspector_transmitted_at')->nullable();
            $t->unsignedBigInteger('assigned_magasinier_id')->nullable();
            $t->unsignedBigInteger('executed_by')->nullable();
            $t->timestamp('executed_at')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('stock_id')->nullable();
            $t->unsignedBigInteger('warehouse_id');
            $t->string('type');
            $t->decimal('quantity', 15, 2)->default(0);
            $t->decimal('quantity_before', 15, 2)->nullable();
            $t->decimal('quantity_after', 15, 2)->nullable();
            $t->string('reason')->nullable();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('reference')->nullable();
            $t->string('numero_transfert')->nullable();
            $t->unsignedBigInteger('entrepot_destination_id')->nullable();
            $t->string('raison_ajustement')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->text('metadata')->nullable();
            $t->unsignedBigInteger('public_request_id')->nullable();
            $t->unsignedBigInteger('request_mission_id')->nullable();
            $t->unsignedBigInteger('stock_operation_id')->nullable();
            $t->string('status')->default('draft');
            $t->unsignedBigInteger('validated_by')->nullable();
            $t->timestamp('validated_at')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category')->nullable();
            $t->string('unit')->nullable();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('stocks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('warehouse_id')->nullable();
            $t->string('item_name')->nullable();
            $t->decimal('quantity', 15, 2)->default(0);
            $t->date('expiry_date')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action');
            $t->string('level')->nullable();
            $t->string('status')->nullable();
            $t->string('model_type')->nullable();
            $t->unsignedBigInteger('model_id')->nullable();
            $t->text('description')->nullable();
            $t->json('data')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->string('ip_address')->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->morphs('tokenable');
            $t->string('name');
            $t->string('token', 64)->unique();
            $t->text('abilities')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->string('type')->nullable();
            $t->string('icon')->nullable();
            $t->boolean('read')->default(false);
            $t->json('data')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('notifiable_type')->nullable();
            $t->unsignedBigInteger('notifiable_id')->nullable();
            $t->string('action_url')->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

}
