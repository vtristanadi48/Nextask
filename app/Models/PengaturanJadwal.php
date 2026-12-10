<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

#[Fillable([
    'kelas_id',
    'jam_mulai',
    'durasi_menit',
    'jumlah_sesi',
    'hari_aktif',
    'durasi_per_sesi',
    'sesi_terakhir_per_hari',
])]
class PengaturanJadwal extends Model
{
    protected $attributes = [
        'jam_mulai' => '07:30:00',
        'durasi_menit' => 45,
        'jumlah_sesi' => 8,
        'hari_aktif' => '["Senin","Selasa","Rabu","Kamis","Jumat"]',
        'durasi_per_sesi' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'durasi_menit' => 'integer',
            'jumlah_sesi' => 'integer',
            'hari_aktif' => 'array',
            'durasi_per_sesi' => 'array',
            'sesi_terakhir_per_hari' => 'array',
        ];
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /**
     * @return array<int, array{mulai: string, selesai: string, durasi: int}>
     */
    public function rentangSesi(): array
    {
        $jamPertama = Carbon::parse($this->jam_mulai);
        $rentang = [];
        $durasiBerjalan = 0;

        for ($sesi = 1; $sesi <= $this->jumlah_sesi; $sesi++) {
            $durasi = $this->durasiUntukSesi($sesi);
            $jamMulai = $jamPertama->copy()->addMinutes($durasiBerjalan);
            $jamSelesai = $jamMulai->copy()->addMinutes($durasi);
            $rentang[$sesi] = [
                'mulai' => $jamMulai->format('H:i'),
                'selesai' => $jamSelesai->format('H:i'),
                'durasi' => $durasi,
            ];
            $durasiBerjalan += $durasi;
        }

        return $rentang;
    }

    public function durasiUntukSesi(int $sesi): int
    {
        return (int) ($this->durasi_per_sesi[$sesi] ?? $this->durasi_menit);
    }

    public function sesiTerakhirUntukHari(string $hari): int
    {
        return max(1, min(
            (int) ($this->sesi_terakhir_per_hari[$hari] ?? $this->jumlah_sesi),
            (int) $this->jumlah_sesi,
        ));
    }

    /**
     * @param  Collection<string, JadwalPelajaran>  $scheduleGrid
     * @return array{
     *     breakColumns: array<int, array{label: string}>,
     *     rows: list<array{hari: string, pulang: string, cells: list<array<string, mixed>>}>,
     *     subjectSummary: list<array{nama: string, jumlah: int}>,
     *     totalWeeklySessions: int,
     *     dayCount: int
     * }
     */
    public function layoutCetak(Collection $scheduleGrid): array
    {
        $days = array_values($this->hari_aktif ?? []);
        $timeRanges = $this->rentangSesi();
        $breakColumns = [];
        $breakNumber = 0;

        foreach (array_keys($timeRanges) as $sesi) {
            $breakName = null;
            $isSharedBreak = $days !== [];

            foreach ($days as $hari) {
                if ($sesi > $this->sesiTerakhirUntukHari($hari)) {
                    $isSharedBreak = false;

                    break;
                }

                $jadwal = $scheduleGrid->get($hari.':'.$sesi);

                if (! $jadwal || $jadwal->jenis !== 'istirahat') {
                    $isSharedBreak = false;

                    break;
                }

                $currentBreakName = $jadwal->nama_kegiatan ?? JadwalPelajaran::ACTIVITIES['istirahat']['nama'];

                if ($breakName !== null && $breakName !== $currentBreakName) {
                    $isSharedBreak = false;

                    break;
                }

                $breakName = $currentBreakName;
            }

            if ($isSharedBreak) {
                $breakNumber++;
                $breakColumns[$sesi] = ['label' => 'ISTIRAHAT '.$breakNumber];
            }
        }

        $rows = [];

        foreach ($days as $dayIndex => $hari) {
            $lastSession = $this->sesiTerakhirUntukHari($hari);
            $cells = [];

            for ($sesi = 1; $sesi <= $this->jumlah_sesi;) {
                if (isset($breakColumns[$sesi])) {
                    if ($dayIndex === 0) {
                        $cells[] = [
                            'type' => 'break',
                            'span' => 1,
                            'rowspan' => count($days),
                            'label' => $breakColumns[$sesi]['label'],
                        ];
                    }

                    $sesi++;

                    continue;
                }

                if ($sesi > $lastSession) {
                    $span = 1;

                    while ($sesi + $span <= $this->jumlah_sesi
                        && ! isset($breakColumns[$sesi + $span])
                        && $sesi + $span > $lastSession) {
                        $span++;
                    }

                    $cells[] = ['type' => 'outside', 'span' => $span];
                    $sesi += $span;

                    continue;
                }

                $jadwal = $scheduleGrid->get($hari.':'.$sesi);

                if ($jadwal?->jenis === 'mapel') {
                    $span = 1;

                    if ($jadwal->mata_pelajaran_id !== null) {
                        while ($sesi + $span <= $lastSession
                            && ! isset($breakColumns[$sesi + $span])) {
                            $nextSchedule = $scheduleGrid->get($hari.':'.($sesi + $span));

                            if ($nextSchedule?->jenis !== 'mapel'
                                || $nextSchedule->mata_pelajaran_id !== $jadwal->mata_pelajaran_id
                                || $nextSchedule->guru_profile_id !== $jadwal->guru_profile_id) {
                                break;
                            }

                            $span++;
                        }
                    }

                    $cells[] = ['type' => 'mapel', 'span' => $span, 'jadwal' => $jadwal];
                    $sesi += $span;

                    continue;
                }

                if ($jadwal) {
                    $cells[] = ['type' => 'activity', 'span' => 1, 'jadwal' => $jadwal];
                } else {
                    $cells[] = ['type' => 'empty', 'span' => 1];
                }

                $sesi++;
            }

            $rows[] = [
                'hari' => $hari,
                'pulang' => $timeRanges[$lastSession]['selesai'],
                'cells' => $cells,
            ];
        }

        $subjectSummary = [];

        foreach ($scheduleGrid as $jadwal) {
            if ($jadwal->jenis !== 'mapel' || $jadwal->mata_pelajaran_id === null) {
                continue;
            }

            $subjectId = (int) $jadwal->mata_pelajaran_id;
            $subjectSummary[$subjectId] ??= [
                'nama' => $jadwal->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia',
                'jumlah' => 0,
            ];
            $subjectSummary[$subjectId]['jumlah']++;
        }

        usort(
            $subjectSummary,
            fn (array $first, array $second): int => strcasecmp($first['nama'], $second['nama']),
        );

        return [
            'breakColumns' => $breakColumns,
            'rows' => $rows,
            'subjectSummary' => array_values($subjectSummary),
            'totalWeeklySessions' => array_sum(array_column($subjectSummary, 'jumlah')),
            'dayCount' => count($days),
        ];
    }
}
