<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['nama_kelas', 'tingkat', 'jurusan_id', 'wali_kelas_id'])]
class Kelas extends Model
{
    protected $table = 'kelas';

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(GuruProfile::class, 'wali_kelas_id');
    }

    public function siswaProfiles(): HasMany
    {
        return $this->hasMany(SiswaProfile::class);
    }

    public function guruKelasMapels(): HasMany
    {
        return $this->hasMany(GuruKelasMapel::class);
    }

    public function pengaturanJadwal(): HasOne
    {
        return $this->hasOne(PengaturanJadwal::class);
    }

    public function jadwalPelajarans(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class);
    }

    public function materiAjars(): HasMany
    {
        return $this->hasMany(MateriAjar::class);
    }

    public function tugasPelajarans(): HasMany
    {
        return $this->hasMany(TugasPelajaran::class);
    }

    public function evaluasis(): HasMany
    {
        return $this->hasMany(Evaluasi::class);
    }
}
