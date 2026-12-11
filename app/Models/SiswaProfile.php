<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'nisn', 'kelas_id'])]
class SiswaProfile extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugas::class);
    }

    public function keanggotaanPengumpulanTugas(): HasMany
    {
        return $this->hasMany(PengumpulanTugasAnggota::class);
    }

    public function hasilEvaluasis(): HasMany
    {
        return $this->hasMany(HasilEvaluasi::class);
    }
}
