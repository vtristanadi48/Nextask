<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kelas_id', 'jam_mulai', 'durasi_menit', 'jumlah_sesi', 'hari_aktif', 'durasi_per_sesi'])]
class PengaturanJadwal extends Model
{
    protected $attributes = [
        'jam_mulai' => '07:30:00',
        'durasi_menit' => 45,
        'jumlah_sesi' => 8,
        'hari_aktif' => '["Senin","Selasa","Rabu","Kamis","Jumat"]',
        'durasi_per_sesi' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'durasi_menit' => 'integer',
            'jumlah_sesi' => 'integer',
            'hari_aktif' => 'array',
            'durasi_per_sesi' => 'array',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /**
     * @return array<int, array{mulai: string, selesai: string, durasi: int}>
     */
    public function rentangSesi(): array
    {
        $jamPertama = Carbon::parse($this->jam_mulai);
        $rentang = [];
        $durasiBerjalan = 0;

        for ($sesi = 1; $sesi <= $this->jumlah_sesi; $sesi++) {
            $durasi = $this->durasiUntukSesi($sesi);
            $jamMulai = $jamPertama->copy()->addMinutes($durasiBerjalan);
            $jamSelesai = $jamMulai->copy()->addMinutes($durasi);
            $rentang[$sesi] = [
                'mulai' => $jamMulai->format('H:i'),
                'selesai' => $jamSelesai->format('H:i'),
                'durasi' => $durasi,
            ];
            $durasiBerjalan += $durasi;
        }

        return $rentang;
    }

    public function durasiUntukSesi(int $sesi): int
    {
        return (int) ($this->durasi_per_sesi[$sesi] ?? $this->durasi_menit);
    }
}
