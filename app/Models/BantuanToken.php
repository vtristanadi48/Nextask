<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode_token', 'user_id', 'role_pengirim', 'subjek', 'kategori', 'status', 'closed_at'])]
class BantuanToken extends Model
{
    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pesans(): HasMany
    {
        return $this->hasMany(BantuanTokenPesan::class);
    }
}
