<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'guru_profile_id',
    'kelas_id',
    'mata_pelajaran_id',
    'semester_id',
    'judul',
    'deskripsi',
    'file_path',
    'tautan_video',
])]
class MateriAjar extends Model
{
    public function guruProfile(): BelongsTo
    {
        return $this->belongsTo(GuruProfile::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
