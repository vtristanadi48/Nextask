<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_mapel', 'nama_mapel'])]
class MataPelajaran extends Model
{
    protected $table = 'mata_pelajarans';

    public function guruKelasMapels(): HasMany
    {
        return $this->hasMany(GuruKelasMapel::class, 'mata_pelajaran_id');
    }

    public function jadwalPelajarans(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class, 'mata_pelajaran_id');
    }

    public function materiAjars(): HasMany
    {
        return $this->hasMany(MateriAjar::class, 'mata_pelajaran_id');
    }

    public function tugasPelajarans(): HasMany
    {
        return $this->hasMany(TugasPelajaran::class, 'mata_pelajaran_id');
    }

    public function evaluasis(): HasMany
    {
        return $this->hasMany(Evaluasi::class, 'mata_pelajaran_id');
    }
}
