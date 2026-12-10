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
        Schema::table('pengaturan_jadwals', function (Blueprint $table) {
            $table->json('durasi_per_sesi')->nullable();
        });

        Schema::table('jadwal_pelajarans', function (Blueprint $table) {
            $table->string('jenis', 30)->default('mapel');
            $table->string('nama_kegiatan', 100)->nullable();
            $table->unsignedBigInteger('mata_pelajaran_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('jadwal_pelajarans')
            ->whereNull('mata_pelajaran_id')
            ->delete();

        Schema::table('jadwal_pelajarans', function (Blueprint $table) {
            $table->unsignedBigInteger('mata_pelajaran_id')->nullable(false)->change();
            $table->dropColumn(['jenis', 'nama_kegiatan']);
        });

        Schema::table('pengaturan_jadwals', function (Blueprint $table) {
            $table->dropColumn('durasi_per_sesi');
        });
    }
};
