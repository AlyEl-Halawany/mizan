<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('governorate', 64);
            $table->string('city', 64)->nullable();
            $table->boolean('remote')->default(false);
            $table->timestamps();

            $table->index('governorate');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
