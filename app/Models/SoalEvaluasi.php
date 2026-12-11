<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'evaluasi_id',
    'pertanyaan',
    'opsi_a',
    'opsi_b',
    'opsi_c',
    'opsi_d',
    'kunci_jawaban',
    'bobot_nilai',
])]
class SoalEvaluasi extends Model
{
    protected function casts(): array
    {
        return [
            'bobot_nilai' => 'integer',
        ];
    }

    public function evaluasi(): BelongsTo
    {
        return $this->belongsTo(Evaluasi::class);
    }
}
