<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('carrier_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tariff_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 32);
            $table->string('status', 32)->default('created');
            $table->string('recipient_name');
            $table->string('recipient_phone', 32);
            $table->string('recipient_phone_alt', 32)->nullable();
            $table->string('address_line');
            $table->string('city', 64);
            $table->string('governorate', 64);
            $table->unsignedInteger('weight_g');
            $table->unsignedInteger('cod_amount_piastres')->default(0);
            $table->unsignedInteger('declared_value_piastres')->default(0);
            $table->boolean('insured')->default(false);
            $table->json('fee_breakdown');
            $table->unsignedInteger('total_fee_piastres')->default(0);
            $table->timestamp('price_locked_at')->nullable();
            $table->string('carrier_tracking_number', 64)->nullable();
            $table->date('scheduled_pickup_date')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedTinyInteger('delivery_attempts')->default(0);
            $table->string('last_failure_reason', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['merchant_id', 'reference']);
            $table->index(['merchant_id', 'status']);
            $table->index('carrier_tracking_number');
            $table->index(['merchant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
