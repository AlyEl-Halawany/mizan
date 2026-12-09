<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('base_fee_piastres');
            $table->unsignedInteger('per_kg_piastres')->default(0);
            $table->unsignedInteger('cod_fee_bps')->default(0);
            $table->unsignedInteger('insurance_fee_bps')->default(0);
            $table->unsignedInteger('min_weight_g')->default(0);
            $table->unsignedInteger('max_weight_g')->nullable();
            $table->unsignedInteger('weight_slab_g')->default(1000);
            $table->boolean('active')->default(true);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'zone_id', 'active'], 'tariffs_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tariffs');
    }
};
