<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anamneses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('invite_id')->nullable()->constrained('patient_invites')->nullOnDelete();
            // Respostas criptografadas (cast encrypted:array) — dado de saúde (LGPD)
            $table->text('answers');
            $table->string('status', 30)->default('aguardando_avaliacao');
            $table->timestamp('consent_at')->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->text('therapist_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['therapist_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anamneses');
    }
};
