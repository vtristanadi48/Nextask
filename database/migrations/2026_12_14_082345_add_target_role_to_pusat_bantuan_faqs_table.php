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
        Schema::table('pusat_bantuan_faqs', function (Blueprint $table): void {
            $table->string('target_role', 20)->default('keduanya');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pusat_bantuan_faqs', function (Blueprint $table): void {
            $table->dropColumn('target_role');
        });
    }
};
