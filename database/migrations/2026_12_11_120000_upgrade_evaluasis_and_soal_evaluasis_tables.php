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
        Schema::table('evaluasis', function (Blueprint $table) {
            $table->boolean('acak_soal')->default(false)->after('durasi_menit');
            $table->boolean('acak_opsi')->default(false)->after('acak_soal');
            $table->unsignedInteger('batas_pindah_tab')->nullable()->after('acak_opsi');
            $table->boolean('tampilkan_nilai')->default(true)->after('batas_pindah_tab');
            $table->boolean('tampilkan_pembahasan')->default(false)->after('tampilkan_nilai');
        });

        Schema::table('soal_evaluasis', function (Blueprint $table) {
            $table->unsignedInteger('urutan')->default(1)->after('evaluasi_id');
            $table->string('tipe_soal', 40)->default('pilihan_ganda')->after('urutan');
            $table->string('gambar_soal')->nullable()->after('pertanyaan');
            $table->json('opsi_jawaban')->nullable()->after('gambar_soal');
            $table->json('kunci_jawaban_json')->nullable()->after('opsi_jawaban');
            $table->text('pembahasan')->nullable()->after('kunci_jawaban_json');
            $table->boolean('wajib_diisi')->default(true)->after('bobot_nilai');
        });

        // Migrate any existing multiple-choice questions to the flexible JSON structure.
        $existingQuestions = DB::table('soal_evaluasis')->orderBy('id')->get();
        $orderByEvaluation = [];

        foreach ($existingQuestions as $question) {
            $evalId = $question->evaluasi_id;
            $orderByEvaluation[$evalId] = ($orderByEvaluation[$evalId] ?? 0) + 1;

            $options = [];
            foreach (['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d'] as $code => $column) {
                if (isset($question->{$column}) && $question->{$column} !== '') {
                    $options[] = [
                        'kode' => $code,
                        'teks' => $question->{$column},
                    ];
                }
            }

            $answerKey = $question->kunci_jawaban !== null && $question->kunci_jawaban !== ''
                ? [$question->kunci_jawaban]
                : [];

            DB::table('soal_evaluasis')
                ->where('id', $question->id)
                ->update([
                    'urutan' => $orderByEvaluation[$evalId],
                    'tipe_soal' => 'pilihan_ganda',
                    'opsi_jawaban' => json_encode($options),
                    'kunci_jawaban_json' => json_encode($answerKey),
                ]);
        }

        Schema::table('soal_evaluasis', function (Blueprint $table) {
            $table->dropColumn(['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'kunci_jawaban']);
        });

        Schema::table('soal_evaluasis', function (Blueprint $table) {
            $table->renameColumn('kunci_jawaban_json', 'kunci_jawaban');
        });

        Schema::create('hasil_evaluasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluasi_id')->constrained('evaluasis')->cascadeOnDelete();
            $table->foreignId('siswa_profile_id')->constrained('siswa_profiles')->cascadeOnDelete();
            $table->dateTime('waktu_mulai')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->unsignedInteger('jumlah_pindah_tab')->default(0);
            $table->unsignedInteger('skor_otomatis')->default(0);
            $table->unsignedInteger('skor_esai')->default(0);
            $table->unsignedInteger('total_skor')->default(0);
            $table->enum('status', ['sedang_dikerjakan', 'selesai', 'perlu_koreksi', 'dinilai'])->default('selesai');
            $table->text('catatan_guru')->nullable();
            $table->timestamps();

            $table->unique(['evaluasi_id', 'siswa_profile_id'], 'hasil_evaluasi_siswa_unique');
        });

        Schema::create('jawaban_evaluasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hasil_evaluasi_id')->constrained('hasil_evaluasis')->cascadeOnDelete();
            $table->foreignId('soal_evaluasi_id')->constrained('soal_evaluasis')->cascadeOnDelete();
            $table->json('jawaban_siswa')->nullable();
            $table->boolean('is_benar')->nullable();
            $table->unsignedInteger('skor_diperoleh')->nullable();
            $table->text('catatan_koreksi')->nullable();
            $table->timestamps();

            $table->unique(['hasil_evaluasi_id', 'soal_evaluasi_id'], 'jawaban_hasil_soal_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jawaban_evaluasis');
        Schema::dropIfExists('hasil_evaluasis');

        Schema::table('soal_evaluasis', function (Blueprint $table) {
            $table->string('opsi_a')->default('')->after('pertanyaan');
            $table->string('opsi_b')->default('')->after('opsi_a');
            $table->string('opsi_c')->default('')->after('opsi_b');
            $table->string('opsi_d')->default('')->after('opsi_c');
            $table->renameColumn('kunci_jawaban', 'kunci_jawaban_json');
        });

        Schema::table('soal_evaluasis', function (Blueprint $table) {
            $table->enum('kunci_jawaban', ['A', 'B', 'C', 'D'])->default('A')->after('opsi_d');
        });

        Schema::table('soal_evaluasis', function (Blueprint $table) {
            $table->dropColumn([
                'urutan',
                'tipe_soal',
                'gambar_soal',
                'opsi_jawaban',
                'kunci_jawaban_json',
                'pembahasan',
                'wajib_diisi',
            ]);
        });

        Schema::table('evaluasis', function (Blueprint $table) {
            $table->dropColumn([
                'acak_soal',
                'acak_opsi',
                'batas_pindah_tab',
                'tampilkan_nilai',
                'tampilkan_pembahasan',
            ]);
        });
    }
};
