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
        Schema::table('hasil_evaluasis', function (Blueprint $table) {
            $table->boolean('dikirim_karena_pindah_tab')->default(false);
        });

        Schema::table('jawaban_evaluasis', function (Blueprint $table) {
            $table->boolean('ragu_ragu')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jawaban_evaluasis', function (Blueprint $table) {
            $table->dropColumn('ragu_ragu');
        });

        Schema::table('hasil_evaluasis', function (Blueprint $table) {
            $table->dropColumn('dikirim_karena_pindah_tab');
        });
    }
};
