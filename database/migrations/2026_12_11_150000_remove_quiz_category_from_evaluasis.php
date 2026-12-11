<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $quizEvaluationIds = DB::table('evaluasis')
            ->where('kategori', 'quiz')
            ->pluck('id');
        $questionImages = DB::table('soal_evaluasis')
            ->whereIn('evaluasi_id', $quizEvaluationIds)
            ->whereNotNull('gambar_soal')
            ->pluck('gambar_soal')
            ->all();

        if ($questionImages !== [] && ! Storage::disk('public')->delete($questionImages)) {
            throw new RuntimeException('Gambar soal Quiz gagal dihapus.');
        }

        DB::table('evaluasis')
            ->whereIn('id', $quizEvaluationIds)
            ->delete();

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('evaluasis', function (Blueprint $table) {
                $table->enum('kategori', ['ujian'])->change();
            });
        }
    }

    /**
     * Restore the category value; deleted Quiz records cannot be restored.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('evaluasis', function (Blueprint $table) {
                $table->enum('kategori', ['ujian', 'quiz'])->change();
            });
        }
    }
};
