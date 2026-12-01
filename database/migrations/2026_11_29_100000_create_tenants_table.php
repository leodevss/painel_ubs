<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Município (secretaria de saúde) que contrata o sistema.
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('state', 2)->default('SC');
            $table->string('cnpj', 18)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('plan', 30)->default('mensal');
            $table->string('status', 20)->default('piloto');
            $table->unsignedSmallInteger('retention_days')->default(30);
            $table->string('dpo_name')->nullable();
            $table->string('dpo_contact')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
