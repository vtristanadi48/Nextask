<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'chat_grup_id',
    'judul_item',
    'ditugaskan_ke',
    'is_selesai',
    'created_by',
])]
class ChatGrupChecklist extends Model
{
    protected function casts(): array
    {
        return [
            'is_selesai' => 'boolean',
        ];
    }

    public function grup(): BelongsTo
    {
        return $this->belongsTo(ChatGrup::class, 'chat_grup_id');
    }

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditugaskan_ke');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
