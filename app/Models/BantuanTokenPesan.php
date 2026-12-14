<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['bantuan_token_id', 'user_id', 'pesan', 'lampiran', 'is_admin'])]
class BantuanTokenPesan extends Model
{
    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
        ];
    }

    public function bantuanToken(): BelongsTo
    {
        return $this->belongsTo(BantuanToken::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
