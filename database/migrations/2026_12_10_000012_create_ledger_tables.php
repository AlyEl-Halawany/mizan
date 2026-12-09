<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('type', 16);
            $table->timestamps();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('ledger_accounts')->cascadeOnDelete();
            $table->foreignId('shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('remittance_id')->nullable();
            $table->string('entry_group', 36);
            $table->string('direction', 6);
            $table->unsignedInteger('amount_piastres');
            $table->char('currency', 3)->default('EGP');
            $table->string('description');
            $table->timestamp('occurred_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['account_id', 'occurred_at']);
            $table->index('entry_group');
            $table->index('shipment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('ledger_accounts');
    }
};
