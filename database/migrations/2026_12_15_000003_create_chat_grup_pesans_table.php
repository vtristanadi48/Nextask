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
        Schema::create('chat_grup_pesans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_grup_id')->constrained('chat_grups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('pesan')->nullable();
            $table->string('lampiran')->nullable();
            $table->timestamps();
            $table->index(['chat_grup_id', 'id'], 'chat_grup_pesans_grup_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_grup_pesans');
    }
};
