<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'guru_profile_id',
    'kelas_id',
    'mata_pelajaran_id',
    'semester_id',
    'kategori',
    'judul',
    'deskripsi',
    'waktu_mulai',
    'waktu_selesai',
    'durasi_menit',
    'acak_soal',
    'acak_opsi',
    'batas_pindah_tab',
    'tampilkan_nilai',
    'tampilkan_pembahasan',
    'status_publikasi',
])]
class Evaluasi extends Model
{
    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'durasi_menit' => 'integer',
            'acak_soal' => 'boolean',
            'acak_opsi' => 'boolean',
            'batas_pindah_tab' => 'integer',
            'tampilkan_nilai' => 'boolean',
            'tampilkan_pembahasan' => 'boolean',
        ];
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

    public function soalEvaluasis(): HasMany
    {
        return $this->hasMany(SoalEvaluasi::class)->orderBy('urutan')->orderBy('id');
    }

    public function hasilEvaluasis(): HasMany
    {
        return $this->hasMany(HasilEvaluasi::class);
    }
}
