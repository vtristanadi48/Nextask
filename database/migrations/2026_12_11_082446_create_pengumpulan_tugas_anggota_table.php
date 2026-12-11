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
        Schema::create('pengumpulan_tugas_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumpulan_tugas_id')->constrained('pengumpulan_tugas')->cascadeOnDelete();
            $table->foreignId('tugas_pelajaran_id')->constrained('tugas_pelajarans')->cascadeOnDelete();
            $table->foreignId('siswa_profile_id')->constrained('siswa_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tugas_pelajaran_id', 'siswa_profile_id'], 'pengumpulan_tugas_anggota_task_student_unique');
            $table->unique(['pengumpulan_tugas_id', 'siswa_profile_id'], 'pengumpulan_tugas_anggota_submission_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas_anggota');
    }
};
