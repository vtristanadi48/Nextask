<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'guru_profile_id',
    'kelas_id',
    'mata_pelajaran_id',
    'semester_id',
    'jenis',
    'judul',
    'instruksi',
    'file_lampiran',
    'tenggat_waktu',
    'jumlah_anggota_kelompok',
])]
class TugasPelajaran extends Model
{
    protected function casts(): array
    {
        return [
            'tenggat_waktu' => 'datetime',
            'jumlah_anggota_kelompok' => 'integer',
        ];
    }

    public function deadlineInLocalTimezone(): Carbon
    {
        return $this->tenggat_waktu->copy()->setTimezone(config('app.local_timezone'));
    }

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

    public function pengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class);
    }
}
