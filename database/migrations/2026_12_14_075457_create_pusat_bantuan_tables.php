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
        Schema::create('pusat_bantuan_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 100);
            $table->string('pertanyaan');
            $table->text('jawaban');
            $table->integer('urutan')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->index(['is_aktif', 'urutan']);
        });

        Schema::create('bantuan_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('kode_token')->unique();
            $table->foreignId('user_id')->constrained();
            $table->string('role_pengirim', 20);
            $table->string('subjek');
            $table->string('kategori', 100);
            $table->string('status', 20)->default('menunggu');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('bantuan_token_pesans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bantuan_token_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('pesan');
            $table->string('lampiran')->nullable();
            $table->boolean('is_admin')->default(false);
            $table->timestamps();
            $table->index(['bantuan_token_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bantuan_token_pesans');
        Schema::dropIfExists('bantuan_tokens');
        Schema::dropIfExists('pusat_bantuan_faqs');
    }
};
