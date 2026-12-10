<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengaturan_jadwals', function (Blueprint $table) {
            $table->json('sesi_terakhir_per_hari')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan_jadwals', function (Blueprint $table) {
            $table->dropColumn('sesi_terakhir_per_hari');
        });
    }
};
