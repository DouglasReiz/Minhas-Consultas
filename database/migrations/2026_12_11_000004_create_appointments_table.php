<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('agendada');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['therapist_id', 'starts_at']);
        });

        Schema::create('session_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained('appointments')->nullOnDelete();
            $table->dateTime('performed_at');
            $table->text('complaint')->nullable();
            $table->text('points')->nullable();
            $table->string('ear', 10)->nullable();
            $table->string('material', 30)->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'performed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_records');
        Schema::dropIfExists('appointments');
    }
};
