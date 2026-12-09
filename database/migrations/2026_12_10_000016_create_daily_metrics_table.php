<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('shipments_count')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('returned_count')->default(0);
            $table->unsignedInteger('cod_collected_piastres')->default(0);
            $table->unsignedInteger('fee_revenue_piastres')->default(0);
            $table->timestamp('computed_at')->nullable();

            $table->unique(['merchant_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_metrics');
    }
};
