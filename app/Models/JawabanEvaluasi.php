<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'hasil_evaluasi_id',
    'soal_evaluasi_id',
    'jawaban_siswa',
    'ragu_ragu',
    'is_benar',
    'skor_diperoleh',
    'catatan_koreksi',
])]
class JawabanEvaluasi extends Model
{
    protected function casts(): array
    {
        return [
            'jawaban_siswa' => 'array',
            'ragu_ragu' => 'boolean',
            'is_benar' => 'boolean',
            'skor_diperoleh' => 'integer',
        ];
    }

    public function hasilEvaluasi(): BelongsTo
    {
        return $this->belongsTo(HasilEvaluasi::class);
    }

    public function soalEvaluasi(): BelongsTo
    {
        return $this->belongsTo(SoalEvaluasi::class);
    }
}
