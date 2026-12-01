<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sala: o nome exibido na TV nunca revela a especialidade ("Sala 3").
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('display_name', 40);
            $table->string('internal_type', 60)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Fila de atendimento (ex.: "Clínico geral", "Vacina").
        Schema::create('service_queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('prefix', 3)->default('N');
            $table->string('priority_prefix', 3)->default('P');
            $table->foreignId('default_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_queues');
        Schema::dropIfExists('rooms');
    }
};
