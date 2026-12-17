<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pengumpulan_tugas', function (Blueprint $table) {
            $table->enum('status', ['belum_mengumpulkan', 'dikumpulkan', 'menunggu', 'revisi', 'dinilai'])
                ->default('dikumpulkan')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('pengumpulan_tugas')
            ->whereIn('status', ['menunggu', 'revisi'])
            ->update(['status' => 'dikumpulkan']);

        Schema::table('pengumpulan_tugas', function (Blueprint $table) {
            $table->enum('status', ['belum_mengumpulkan', 'dikumpulkan', 'dinilai'])
                ->default('dikumpulkan')
                ->change();
        });
    }
};
