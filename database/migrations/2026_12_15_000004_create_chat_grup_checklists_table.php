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
        Schema::create('chat_grup_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_grup_id')->constrained('chat_grups')->cascadeOnDelete();
            $table->string('judul_item');
            $table->foreignId('ditugaskan_ke')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_selesai')->default(false);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['chat_grup_id', 'is_selesai'], 'chat_grup_checklists_grup_selesai_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_grup_checklists');
    }
};
