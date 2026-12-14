<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kategori', 'target_role', 'pertanyaan', 'jawaban', 'urutan', 'is_aktif'])]
class PusatBantuanFaq extends Model
{
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }
}
