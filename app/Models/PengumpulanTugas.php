<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tugas_pelajaran_id',
    'siswa_profile_id',
    'nama_kelompok',
    'file_jawaban',
    'catatan_siswa',
    'waktu_kumpul',
    'nilai',
    'feedback_guru',
    'status',
])]
class PengumpulanTugas extends Model
{
    protected function casts(): array
    {
        return [
            'waktu_kumpul' => 'datetime',
            'nilai' => 'integer',
        ];
    }

    public function tugasPelajaran(): BelongsTo
    {
        return $this->belongsTo(TugasPelajaran::class);
    }

    public function siswaProfile(): BelongsTo
    {
        return $this->belongsTo(SiswaProfile::class);
    }
}
