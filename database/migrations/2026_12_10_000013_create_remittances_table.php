<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('remittances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carrier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 48);
            $table->date('statement_date');
            $table->string('file_name')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('total_collected_piastres')->default(0);
            $table->unsignedInteger('total_fee_piastres')->default(0);
            $table->unsignedInteger('total_net_piastres')->default(0);
            $table->string('status', 24)->default('imported');
            $table->timestamps();

            $table->unique(['merchant_id', 'reference']);
            $table->index(['merchant_id', 'statement_date']);
        });

        Schema::create('remittance_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remittance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('shipment_reference', 32);
            $table->unsignedInteger('collected_piastres')->default(0);
            $table->unsignedInteger('fee_piastres')->default(0);
            $table->unsignedInteger('net_piastres')->default(0);
            $table->integer('variance_piastres')->default(0);
            $table->string('match_status', 24)->default('pending');
            $table->json('raw')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_note')->nullable();
            $table->timestamps();

            $table->index(['remittance_id', 'match_status']);
            $table->index('shipment_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remittance_lines');
        Schema::dropIfExists('remittances');
    }
};
