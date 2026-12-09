<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_akademik_id',
    'nama',
    'tanggal_mulai',
    'tanggal_selesai',
    'is_active',
])]
class Semester extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    protected function totalHari(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
                    return 1;
                }

                return max(1, (int) $this->tanggal_mulai->diffInDays($this->tanggal_selesai));
            },
        );
    }

    protected function hariBerjalan(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
                    return 0;
                }

                $today = Carbon::today();
                $start = $this->tanggal_mulai->copy()->startOfDay();
                $end = $this->tanggal_selesai->copy()->startOfDay();

                if ($today->lt($start)) {
                    return 0;
                }

                if ($today->gt($end)) {
                    return $this->total_hari;
                }

                return min($this->total_hari, (int) $start->diffInDays($today));
            },
        );
    }

    protected function sisaHari(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
                    return 0;
                }

                $today = Carbon::today();
                $end = $this->tanggal_selesai->copy()->startOfDay();

                if ($today->gt($end)) {
                    return 0;
                }

                return (int) $today->diffInDays($end);
            },
        );
    }

    protected function persentaseProgress(): Attribute
    {
        return Attribute::make(
            get: fn (): int => (int) round(($this->hari_berjalan / $this->total_hari) * 100),
        );
    }

    protected function statusWaktu(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if (! $this->tanggal_mulai || ! $this->tanggal_selesai) {
                    return 'Periode belum diatur';
                }

                $today = Carbon::today();
                $start = $this->tanggal_mulai->copy()->startOfDay();
                $end = $this->tanggal_selesai->copy()->startOfDay();

                if ($today->lt($start)) {
                    $daysUntilStart = (int) $today->diffInDays($start);

                    return "Akan Datang (Mulai dalam {$daysUntilStart} hari)";
                }

                if ($today->gt($end)) {
                    return 'Periode Berakhir';
                }

                return 'Sedang Berjalan';
            },
        );
    }
}
