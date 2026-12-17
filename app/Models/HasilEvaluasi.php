<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'evaluasi_id',
    'siswa_profile_id',
    'waktu_mulai',
    'waktu_selesai',
    'jumlah_pindah_tab',
    'dikirim_karena_pindah_tab',
    'skor_otomatis',
    'skor_esai',
    'total_skor',
    'status',
    'catatan_guru',
])]
class HasilEvaluasi extends Model
{
    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'jumlah_pindah_tab' => 'integer',
            'dikirim_karena_pindah_tab' => 'boolean',
            'skor_otomatis' => 'integer',
            'skor_esai' => 'integer',
            'total_skor' => 'integer',
        ];
    }

    public function evaluasi(): BelongsTo
    {
        return $this->belongsTo(Evaluasi::class);
    }

    public function siswaProfile(): BelongsTo
    {
        return $this->belongsTo(SiswaProfile::class);
    }

    public function jawabanEvaluasis(): HasMany
    {
        return $this->hasMany(JawabanEvaluasi::class);
    }
}
