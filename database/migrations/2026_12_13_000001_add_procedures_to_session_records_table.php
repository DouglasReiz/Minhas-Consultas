<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_records', function (Blueprint $table) {
            $table->text('procedures')->nullable()->after('complaint');
        });
    }

    public function down(): void
    {
        Schema::table('session_records', function (Blueprint $table) {
            $table->dropColumn('procedures');
        });
    }
};
