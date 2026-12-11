<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pengumpulan_tugas_id', 'tugas_pelajaran_id', 'siswa_profile_id'])]
class PengumpulanTugasAnggota extends Model
{
    protected $table = 'pengumpulan_tugas_anggota';

    public function pengumpulanTugas(): BelongsTo
    {
        return $this->belongsTo(PengumpulanTugas::class);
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
