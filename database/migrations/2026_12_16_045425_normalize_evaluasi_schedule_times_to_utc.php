<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('evaluasis')
            ->select(['id', 'waktu_mulai', 'waktu_selesai'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $evaluasis): void {
                foreach ($evaluasis as $evaluasi) {
                    DB::table('evaluasis')
                        ->where('id', $evaluasi->id)
                        ->update([
                            'waktu_mulai' => Carbon::parse($evaluasi->waktu_mulai, 'Asia/Jakarta')
                                ->utc()
                                ->toDateTimeString(),
                            'waktu_selesai' => Carbon::parse($evaluasi->waktu_selesai, 'Asia/Jakarta')
                                ->utc()
                                ->toDateTimeString(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('evaluasis')
            ->select(['id', 'waktu_mulai', 'waktu_selesai'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $evaluasis): void {
                foreach ($evaluasis as $evaluasi) {
                    DB::table('evaluasis')
                        ->where('id', $evaluasi->id)
                        ->update([
                            'waktu_mulai' => Carbon::parse($evaluasi->waktu_mulai, 'UTC')
                                ->setTimezone('Asia/Jakarta')
                                ->toDateTimeString(),
                            'waktu_selesai' => Carbon::parse($evaluasi->waktu_selesai, 'UTC')
                                ->setTimezone('Asia/Jakarta')
                                ->toDateTimeString(),
                        ]);
                }
            });
    }
};
