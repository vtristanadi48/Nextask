<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BantuanTokenPesanResource extends JsonResource
{
    /**
     * @return array<string, int|string|bool|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'user_id' => $this->user_id,
            'pesan' => $this->pesan,
            'lampiran_url' => $this->lampiran
                ? route('bantuan-pesan.lampiran', [
                    'bantuanTokenPesan' => $this->getKey(),
                    'inline' => true,
                ])
                : null,
            'is_admin' => $this->is_admin,
            'nama_pengirim' => $this->user->name,
            'waktu_formatted' => $this->created_at->copy()->setTimezone(config('app.local_timezone'))->format('d M Y, H:i'),
        ];
    }
}
