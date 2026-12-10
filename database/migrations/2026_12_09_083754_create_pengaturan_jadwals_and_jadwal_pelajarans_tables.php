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
        Schema::create('pengaturan_jadwals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')
                ->unique()
                ->constrained('kelas')
                ->cascadeOnDelete();
            $table->time('jam_mulai')->default('07:30:00');
            $table->unsignedSmallInteger('durasi_menit')->default(45);
            $table->unsignedTinyInteger('jumlah_sesi')->default(8);
            $table->json('hari_aktif')->default('["Senin","Selasa","Rabu","Kamis","Jumat"]');
            $table->timestamps();
        });

        Schema::create('jadwal_pelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('hari', 20);
            $table->unsignedSmallInteger('sesi_ke');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->foreignId('mata_pelajaran_id')
                ->constrained('mata_pelajarans')
                ->cascadeOnDelete();
            $table->foreignId('guru_profile_id')
                ->nullable()
                ->constrained('guru_profiles')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['kelas_id', 'hari', 'sesi_ke'],
                'jadwal_pelajaran_kelas_hari_sesi_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_pelajarans');
        Schema::dropIfExists('pengaturan_jadwals');
    }
};
