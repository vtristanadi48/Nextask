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
        Schema::create('materi_ajars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_profile_id')->constrained('guru_profiles')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->string('file_path')->nullable();
            $table->string('tautan_video')->nullable();
            $table->timestamps();
            $table->index(['guru_profile_id', 'kelas_id', 'mata_pelajaran_id'], 'materi_teacher_class_subject_idx');
        });

        Schema::create('tugas_pelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_profile_id')->constrained('guru_profiles')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->enum('jenis', ['individu', 'kelompok']);
            $table->string('judul');
            $table->text('instruksi');
            $table->string('file_lampiran')->nullable();
            $table->dateTime('tenggat_waktu');
            $table->unsignedInteger('jumlah_anggota_kelompok')->nullable();
            $table->timestamps();
            $table->index(['guru_profile_id', 'kelas_id', 'mata_pelajaran_id', 'jenis'], 'tugas_teacher_class_subject_type_idx');
        });

        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_pelajaran_id')->constrained('tugas_pelajarans')->cascadeOnDelete();
            $table->foreignId('siswa_profile_id')->constrained('siswa_profiles')->cascadeOnDelete();
            $table->string('nama_kelompok')->nullable();
            $table->string('file_jawaban')->nullable();
            $table->text('catatan_siswa')->nullable();
            $table->dateTime('waktu_kumpul')->nullable();
            $table->unsignedInteger('nilai')->nullable();
            $table->text('feedback_guru')->nullable();
            $table->enum('status', ['belum_mengumpulkan', 'dikumpulkan', 'dinilai'])->default('dikumpulkan');
            $table->timestamps();
            $table->index(['tugas_pelajaran_id', 'status']);
        });

        Schema::create('evaluasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_profile_id')->constrained('guru_profiles')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->enum('kategori', ['ujian', 'quiz']);
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai');
            $table->unsignedInteger('durasi_menit')->default(60);
            $table->enum('status_publikasi', ['draft', 'terbit'])->default('terbit');
            $table->timestamps();
            $table->index(['guru_profile_id', 'kelas_id', 'mata_pelajaran_id', 'kategori'], 'evaluasi_teacher_class_subject_type_idx');
        });

        Schema::create('soal_evaluasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluasi_id')->constrained('evaluasis')->cascadeOnDelete();
            $table->text('pertanyaan');
            $table->string('opsi_a');
            $table->string('opsi_b');
            $table->string('opsi_c');
            $table->string('opsi_d');
            $table->enum('kunci_jawaban', ['A', 'B', 'C', 'D']);
            $table->unsignedInteger('bobot_nilai')->default(10);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('soal_evaluasis');
        Schema::dropIfExists('evaluasis');
        Schema::dropIfExists('pengumpulan_tugas');
        Schema::dropIfExists('tugas_pelajarans');
        Schema::dropIfExists('materi_ajars');
    }
};
