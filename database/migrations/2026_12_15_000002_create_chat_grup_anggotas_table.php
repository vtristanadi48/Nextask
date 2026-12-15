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
        Schema::create('chat_grup_anggotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_grup_id')->constrained('chat_grups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role_grup')->default('anggota');
            $table->timestamps();

            $table->unique(['chat_grup_id', 'user_id'], 'chat_grup_anggotas_grup_user_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_grup_anggotas');
    }
};
