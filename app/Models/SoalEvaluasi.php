<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'evaluasi_id',
    'urutan',
    'tipe_soal',
    'pertanyaan',
    'gambar_soal',
    'opsi_jawaban',
    'kunci_jawaban',
    'pembahasan',
    'bobot_nilai',
    'wajib_diisi',
])]
class SoalEvaluasi extends Model
{
    public const TIPE_PILIHAN_GANDA = 'pilihan_ganda';

    public const TIPE_PILIHAN_GANDA_KOMPLEKS = 'pilihan_ganda_kompleks';

    public const TIPE_ISIAN_SINGKAT = 'isian_singkat';

    public const TIPE_ESAI = 'esai';

    public const TIPE_LABELS = [
        self::TIPE_PILIHAN_GANDA => 'Pilihan Ganda',
        self::TIPE_PILIHAN_GANDA_KOMPLEKS => 'PG Kompleks',
        self::TIPE_ISIAN_SINGKAT => 'Isian Singkat',
        self::TIPE_ESAI => 'Esai',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'opsi_jawaban' => 'array',
            'kunci_jawaban' => 'array',
            'bobot_nilai' => 'integer',
            'wajib_diisi' => 'boolean',
        ];
    }

    public function evaluasi(): BelongsTo
    {
        return $this->belongsTo(Evaluasi::class);
    }

    public function jawabanEvaluasis(): HasMany
    {
        return $this->hasMany(JawabanEvaluasi::class);
    }
}
