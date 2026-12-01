<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Chegada do paciente. Dados identificáveis são anonimizados após o prazo do município.
        Schema::create('patient_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('social_name', 120)->nullable();
            $table->string('document', 20)->nullable()->comment('CPF ou CNS, opcional');
            $table->string('priority', 20)->default('nenhuma');
            $table->boolean('only_ticket')->default(false)->comment('Paciente pediu para ser chamado só pela senha');
            $table->timestamp('arrived_at');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('anonymized_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->constrained('patient_visits')->cascadeOnDelete();
            $table->foreignId('service_queue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->foreignId('target_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('issued_on');
            $table->string('prefix', 3);
            $table->unsignedSmallInteger('number');
            $table->string('code', 10);
            $table->unsignedTinyInteger('priority_rank')->default(0);
            $table->string('status', 20)->default('aguardando');
            $table->unsignedTinyInteger('call_count')->default(0);
            $table->timestamp('enqueued_at');
            $table->timestamp('first_called_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'status', 'priority_rank', 'enqueued_at'], 'tickets_next_idx');
            $table->index(['unit_id', 'issued_on', 'prefix']);
        });

        // Cada vez que um ticket aparece na TV.
        Schema::create('calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('display_name', 60)->nullable();
            $table->string('display_code', 10)->nullable();
            $table->unsignedTinyInteger('attempt')->default(1);
            $table->timestamp('called_at');
            $table->timestamps();

            $table->index(['unit_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calls');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('patient_visits');
    }
};
