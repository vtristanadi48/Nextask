<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chat_grup_id',
    'user_id',
    'pesan',
    'lampiran',
])]
class ChatGrupPesan extends Model
{
    public function grup(): BelongsTo
    {
        return $this->belongsTo(ChatGrup::class, 'chat_grup_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
