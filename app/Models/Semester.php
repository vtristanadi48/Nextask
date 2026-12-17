<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'tahun_akademik_id',
    'nama',
    'tanggal_mulai',
    'tanggal_selesai',
    'is_active',
])]
class Semester extends Model
{
    public static function activateNextIfCurrentPeriodEnded(): void
    {
        $today = Carbon::today(config('app.local_timezone'))->toDateString();
        $activeSemester = self::query()
            ->where('is_active', true)
            ->first();

        if ($activeSemester === null || $activeSemester->tanggal_selesai->toDateString() >= $today) {
            return;
        }

        $nextSemester = self::query()
            ->whereDate('tanggal_mulai', '<=', $today)
            ->whereDate('tanggal_selesai', '>=', $today)
            ->whereDate('tanggal_mulai', '>', $activeSemester->tanggal_mulai->toDateString())
            ->orderBy('tanggal_mulai')
            ->orderBy('id')
            ->first();

        if ($nextSemester !== null) {
            self::activate($nextSemester->getKey());
        }
    }

    public static function activate(int $semesterId): void
    {
        DB::transaction(function () use ($semesterId): void {
            $selectedSemester = self::query()
                ->lockForUpdate()
                ->findOrFail($semesterId);
            $tahunAkademik = $selectedSemester->tahunAkademik()
                ->lockForUpdate()
                ->firstOrFail();

            TahunAkademik::query()->where('is_active', true)->update(['is_active' => false]);
            self::query()->where('is_active', true)->update(['is_active' => false]);

            TahunAkademik::query()
                ->whereKey($tahunAkademik->getKey())
                ->update(['is_active' => true]);
            self::query()
                ->whereKey($selectedSemester->getKey())
                ->update(['is_active' => true]);
        });
    }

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

    public function jadwalPelajarans(): HasMany
    {
        return $this->hasMany(JadwalPelajaran::class);
    }

    public function materiAjars(): HasMany
    {
        return $this->hasMany(MateriAjar::class);
    }

    public function tugasPelajarans(): HasMany
    {
        return $this->hasMany(TugasPelajaran::class);
    }

    public function evaluasis(): HasMany
    {
        return $this->hasMany(Evaluasi::class);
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

                $today = $this->localToday();
                $start = $this->localDate('tanggal_mulai');
                $end = $this->localDate('tanggal_selesai');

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

                $today = $this->localToday();
                $end = $this->localDate('tanggal_selesai');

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

                $today = $this->localToday();
                $start = $this->localDate('tanggal_mulai');
                $end = $this->localDate('tanggal_selesai');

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

    private function localToday(): Carbon
    {
        return Carbon::today(config('app.local_timezone'));
    }

    private function localDate(string $attribute): Carbon
    {
        return Carbon::parse(
            $this->{$attribute}->toDateString(),
            config('app.local_timezone'),
        )->startOfDay();
    }
}
