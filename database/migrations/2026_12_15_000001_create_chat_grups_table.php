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
        Schema::create('chat_grups', function (Blueprint $table) {
            $table->id();
            $table->string('nama_grup');
            $table->string('deskripsi')->nullable();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('tugas_id')->nullable()->constrained('tugas_pelajarans')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('tipe')->default('tugas_kelompok');
            $table->timestamps();
            $table->index(['tugas_id', 'tipe'], 'chat_grups_tugas_tipe_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_grups');
    }
};
