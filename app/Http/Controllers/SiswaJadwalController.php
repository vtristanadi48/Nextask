<?php

namespace App\Http\Controllers;

use App\Models\JadwalPelajaran;
use App\Models\PengaturanJadwal;
use App\Models\Semester;
use Illuminate\View\View;

class SiswaJadwalController extends Controller
{
    public function index(): View
    {
        return view('siswa.jadwal', $this->scheduleData());
    }

    public function print(): View
    {
        $scheduleData = $this->scheduleData();

        return view('jadwal-pelajaran.cetak', [
            ...$scheduleData,
            'printLayout' => $scheduleData['settings']->layoutCetak($scheduleData['scheduleGrid']),
            'autoPrint' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduleData(): array
    {
        $siswaProfile = auth()->user()
            ->siswaProfile()
            ->with([
                'kelas.jurusan',
                'kelas.waliKelas.user',
                'kelas.pengaturanJadwal',
            ])
            ->first();
        $kelas = $siswaProfile?->kelas;
        $settings = $kelas?->pengaturanJadwal ?? new PengaturanJadwal;
        $scheduleGrid = $kelas === null
            ? collect()
            : $kelas->jadwalPelajarans()
                ->with(['mataPelajaran', 'guruProfile.user'])
                ->get()
                ->keyBy(fn (JadwalPelajaran $jadwal): string => $jadwal->hari.':'.$jadwal->sesi_ke);
        $activeSemester = Semester::query()
            ->with('tahunAkademik')
            ->where('is_active', true)
            ->first();

        return [
            'kelas' => $kelas,
            'settings' => $settings,
            'timeRanges' => $settings->rentangSesi(),
            'scheduleGrid' => $scheduleGrid,
            'activeSemester' => $activeSemester,
            'autoPrint' => false,
        ];
    }
}
