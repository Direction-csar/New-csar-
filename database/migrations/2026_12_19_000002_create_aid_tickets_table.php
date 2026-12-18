<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tickets de retrait des kits pour les demandes d'aide approuvées.
 * Émis par le DTL (qui connaît le lieu de retrait), téléchargés par le
 * demandeur depuis sa page de suivi public, scannés au magasin avec
 * l'APK scanner existante.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aid_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('public_request_id')->constrained('public_requests')->cascadeOnDelete();
            $table->string('ticket_code')->unique();
            $table->string('qr_token')->unique();
            $table->enum('status', ['issued', 'collected', 'cancelled'])->default('issued');
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('pickup_location')->nullable();
            $table->text('pickup_instructions')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->datetime('issued_at');
            $table->datetime('collected_at')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('scan_location')->nullable();
            $table->timestamps();
        });

        Schema::create('aid_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aid_ticket_id')->constrained('aid_tickets')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('label');
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('unit', 30)->default('kg');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aid_ticket_items');
        Schema::dropIfExists('aid_tickets');
    }
};
