<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'nama_grup',
    'deskripsi',
    'kelas_id',
    'tugas_id',
    'created_by',
    'tipe',
])]
class ChatGrup extends Model
{
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tugas(): BelongsTo
    {
        return $this->belongsTo(TugasPelajaran::class, 'tugas_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function anggota(): HasMany
    {
        return $this->hasMany(ChatGrupAnggota::class);
    }

    public function pesans(): HasMany
    {
        return $this->hasMany(ChatGrupPesan::class)->orderBy('id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(ChatGrupChecklist::class)->orderBy('id');
    }

    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(ChatGrupPesan::class)->latestOfMany();
    }

    public function isAnggota(User $user): bool
    {
        return $this->anggota()->where('user_id', $user->id)->exists();
    }
}
