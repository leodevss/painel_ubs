<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // UBS e suas configurações de chamada.
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->time('opens_at')->default('07:00');
            $table->time('closes_at')->default('17:00');
            $table->string('call_mode', 10)->default('ambos');
            $table->decimal('voice_rate', 3, 2)->default(0.95);
            $table->decimal('voice_volume', 3, 2)->default(1.00);
            $table->unsignedTinyInteger('voice_repeat')->default(2);
            $table->unsignedTinyInteger('recall_limit')->default(3);
            $table->unsignedTinyInteger('call_display_seconds')->default(12);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign('unit_id')->references('id')->on('units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropForeign(['unit_id']);
        });
        Schema::dropIfExists('units');
    }
};
