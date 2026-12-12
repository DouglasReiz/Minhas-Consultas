<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Janelas semanais em que o terapeuta atende (ex.: terça 09:00–12:00, consultas de 50 min)
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday'); // 0 = domingo ... 6 = sábado (Carbon dayOfWeek)
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time', 5);
            $table->unsignedSmallInteger('slot_minutes')->default(50);
            $table->timestamps();

            $table->index(['therapist_id', 'weekday']);
        });

        // Dias em que não atende (folga, férias, feriado)
        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('therapist_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['therapist_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_dates');
        Schema::dropIfExists('availabilities');
    }
};
