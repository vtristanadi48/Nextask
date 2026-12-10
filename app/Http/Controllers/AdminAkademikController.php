<?php

namespace App\Http\Controllers;

use App\Models\GuruKelasMapel;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\PengaturanJadwal;
use App\Models\Semester;
use App\Models\TahunAkademik;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAkademikController extends Controller
{
    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'string', Rule::in(['tahun-akademik', 'jadwal-pelajaran'])],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);
        Semester::activateNextIfCurrentPeriodEnded();

        $tahunAkademiks = TahunAkademik::query()
            ->with('semesters')
            ->orderByDesc('is_active')
            ->orderByDesc('nama_tahun')
            ->get();
        $activeTahunAkademik = $tahunAkademiks->first(
            fn (TahunAkademik $tahunAkademik): bool => $tahunAkademik->is_active,
        );
        $activeSemester = $activeTahunAkademik?->semesters->first(
            fn (Semester $semester): bool => $semester->is_active,
        );
        $scheduleData = $this->scheduleEditorData($filters);

        return view('admin.akademik', [
            'tab' => $filters['tab'] ?? 'tahun-akademik',
            'tahunAkademiks' => $tahunAkademiks,
            'activeTahunAkademik' => $activeTahunAkademik,
            'activeSemester' => $activeSemester,
            ...$scheduleData,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_tahun' => [
                'required',
                'string',
                'max:9',
                'regex:/^\d{4}\/\d{4}$/',
                'unique:tahun_akademiks,nama_tahun',
            ],
            'semester_1_tanggal_mulai' => ['required', 'date'],
            'semester_1_tanggal_selesai' => ['required', 'date', 'after:semester_1_tanggal_mulai'],
            'semester_2_tanggal_mulai' => ['required', 'date', 'after:semester_1_tanggal_selesai'],
            'semester_2_tanggal_selesai' => ['required', 'date', 'after:semester_2_tanggal_mulai'],
        ], [
            'nama_tahun.regex' => 'Format tahun akademik harus seperti 2026/2027.',
            'semester_1_tanggal_selesai.after' => 'Tanggal selesai Semester Ganjil harus setelah tanggal mulai.',
            'semester_2_tanggal_mulai.after' => 'Semester Genap harus dimulai setelah Semester Ganjil selesai.',
            'semester_2_tanggal_selesai.after' => 'Tanggal selesai Semester Genap harus setelah tanggal mulai.',
        ]);

        DB::transaction(function () use ($data): void {
            $activateFirstYear = ! TahunAkademik::query()
                ->where('is_active', true)
                ->exists();

            if ($activateFirstYear) {
                Semester::query()->where('is_active', true)->update(['is_active' => false]);
            }

            $tahunAkademik = TahunAkademik::query()->create([
                'nama_tahun' => $data['nama_tahun'],
                'is_active' => $activateFirstYear,
            ]);

            $tahunAkademik->semesters()->createMany([
                [
                    'nama' => 'Ganjil',
                    'tanggal_mulai' => $data['semester_1_tanggal_mulai'],
                    'tanggal_selesai' => $data['semester_1_tanggal_selesai'],
                    'is_active' => $activateFirstYear,
                ],
                [
                    'nama' => 'Genap',
                    'tanggal_mulai' => $data['semester_2_tanggal_mulai'],
                    'tanggal_selesai' => $data['semester_2_tanggal_selesai'],
                    'is_active' => false,
                ],
            ]);
        });

        return redirect()
            ->route('admin.akademik', ['tab' => 'tahun-akademik'])
            ->with('status', 'Tahun akademik berhasil ditambahkan.');
    }

    public function activateSemester(Semester $semester): RedirectResponse
    {
        Semester::activate($semester->getKey());

        return redirect()
            ->route('admin.akademik', ['tab' => 'tahun-akademik'])
            ->with('status', 'Semester aktif berhasil diperbarui.');
    }

    public function updateSemesterDates(Request $request, Semester $semester): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ], [
            'tanggal_selesai.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ]);

        $semester->update($data);

        return redirect()
            ->route('admin.akademik', ['tab' => 'tahun-akademik'])
            ->with('status', 'Tanggal semester berhasil diperbarui.');
    }

    public function destroy(TahunAkademik $tahunAkademik): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($tahunAkademik): bool {
            $lockedTahunAkademik = TahunAkademik::query()
                ->lockForUpdate()
                ->findOrFail($tahunAkademik->getKey());

            if ($lockedTahunAkademik->is_active) {
                return false;
            }

            $lockedTahunAkademik->delete();

            return true;
        });

        if (! $deleted) {
            return back()->withErrors([
                'tahun_akademik' => 'Tahun akademik yang sedang aktif tidak dapat dihapus. Aktifkan tahun akademik lain terlebih dahulu.',
            ]);
        }

        return redirect()
            ->route('admin.akademik', ['tab' => 'tahun-akademik'])
            ->with('status', 'Tahun akademik berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function scheduleEditorData(array $filters): array
    {
        $kelasOptions = Kelas::query()
            ->with('jurusan')
            ->orderBy('nama_kelas')
            ->orderBy('id')
            ->get();
        $selectedKelas = $kelasOptions->firstWhere('id', (int) ($filters['kelas_id'] ?? 0))
            ?? $kelasOptions->first();
        $settings = $selectedKelas?->pengaturanJadwal ?? new PengaturanJadwal;
        $assignmentRows = collect();
        $scheduleRows = collect();

        if (($filters['tab'] ?? 'tahun-akademik') === 'jadwal-pelajaran' && $selectedKelas !== null) {
            $assignmentRows = GuruKelasMapel::query()
                ->where(fn (Builder $query): Builder => $query
                    ->where('kelas_id', $selectedKelas->getKey())
                    ->orWhereNull('kelas_id'))
                ->with(['mataPelajaran', 'guruProfile.user'])
                ->orderBy('id')
                ->get();
            $scheduleRows = $selectedKelas->jadwalPelajarans()
                ->with(['mataPelajaran', 'guruProfile.user'])
                ->get()
                ->filter(fn (JadwalPelajaran $jadwal): bool => in_array($jadwal->hari, $settings->hari_aktif, true)
                    && $jadwal->sesi_ke <= $settings->jumlah_sesi
                    && $jadwal->sesi_ke <= $settings->sesiTerakhirUntukHari($jadwal->hari))
                ->values();
        }

        $assignmentByPair = collect();

        foreach ($assignmentRows as $assignment) {
            $pair = $assignment->mata_pelajaran_id.':'.$assignment->guru_profile_id;
            $existingAssignment = $assignmentByPair->get($pair);

            if ($existingAssignment === null
                || $assignment->kelas_id !== null
                || $existingAssignment->kelas_id === null) {
                $assignmentByPair->put($pair, $assignment);
            }
        }

        $hoursByItem = $scheduleRows
            ->map(function (JadwalPelajaran $jadwal) use ($assignmentByPair): ?string {
                if ($jadwal->jenis === 'mapel') {
                    $pair = $jadwal->mata_pelajaran_id.':'.($jadwal->guru_profile_id ?? 'null');
                    $assignment = $assignmentByPair->get($pair);

                    return $assignment ? 'mapel:'.$assignment->getKey() : null;
                }

                return array_key_exists($jadwal->jenis, JadwalPelajaran::ACTIVITIES)
                    ? 'activity:'.$jadwal->jenis
                    : null;
            })
            ->filter()
            ->countBy();
        $assignmentColors = [];
        foreach ($assignmentByPair->values() as $index => $assignment) {
            $assignmentColors[$assignment->getKey()] = $index % 6;
        }

        $paletteAssignments = $assignmentByPair
            ->filter(fn (GuruKelasMapel $assignment): bool => $assignment->kelas_id !== null)
            ->values()
            ->map(fn (GuruKelasMapel $assignment): array => [
                'id' => 'mapel:'.$assignment->getKey(),
                'jenis' => 'mapel',
                'kode' => $assignment->mataPelajaran?->kode_mapel ?? '—',
                'nama' => $assignment->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia',
                'keterangan' => $assignment->guruProfile?->user?->name ?? 'Guru belum tersedia',
                'jam_terpasang' => $hoursByItem->get('mapel:'.$assignment->getKey(), 0),
                'warna' => $assignmentColors[$assignment->getKey()],
            ])
            ->all();
        $legacyScheduleItems = $scheduleRows
            ->map(function (JadwalPelajaran $jadwal) use ($assignmentByPair): ?GuruKelasMapel {
                if ($jadwal->jenis !== 'mapel') {
                    return null;
                }

                $pair = $jadwal->mata_pelajaran_id.':'.($jadwal->guru_profile_id ?? 'null');
                $assignment = $assignmentByPair->get($pair);

                return $assignment?->kelas_id === null ? $assignment : null;
            })
            ->filter()
            ->unique('id')
            ->values()
            ->map(function (GuruKelasMapel $assignment) use ($hoursByItem, $assignmentColors): array {
                return [
                    'id' => 'mapel:'.$assignment->getKey(),
                    'jenis' => 'mapel',
                    'kode' => $assignment->mataPelajaran?->kode_mapel ?? '—',
                    'nama' => $assignment->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia',
                    'keterangan' => $assignment->guruProfile?->user?->name ?? 'Guru belum tersedia',
                    'jam_terpasang' => $hoursByItem->get('mapel:'.$assignment->getKey(), 0),
                    'warna' => $assignmentColors[$assignment->getKey()] ?? 0,
                    'legacy' => true,
                ];
            })
            ->all();
        $paletteActivities = collect(JadwalPelajaran::ACTIVITIES)
            ->map(function (array $activity, string $key) use ($hoursByItem): array {
                return [
                    'id' => 'activity:'.$key,
                    'jenis' => $key,
                    'kode' => $activity['kode'],
                    'nama' => $activity['nama'],
                    'keterangan' => $activity['keterangan'],
                    'jam_terpasang' => $hoursByItem->get('activity:'.$key, 0),
                    'warna' => $activity['warna'],
                ];
            })
            ->values()
            ->all();

        $scheduleGrid = [];
        $initialGrid = [];

        foreach ($scheduleRows as $jadwal) {
            if ($jadwal->jenis === 'mapel') {
                $pair = $jadwal->mata_pelajaran_id.':'.($jadwal->guru_profile_id ?? 'null');
                $assignment = $assignmentByPair->get($pair);
                $itemId = $assignment ? 'mapel:'.$assignment->getKey() : null;
                $scheduleGrid[$jadwal->hari][$jadwal->sesi_ke] = [
                    'item_id' => $itemId,
                    'jenis' => 'mapel',
                    'legacy' => $assignment !== null && $assignment->kelas_id === null,
                    'kode' => $jadwal->mataPelajaran?->kode_mapel ?? '—',
                    'nama' => $jadwal->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia',
                    'keterangan' => $jadwal->guruProfile?->user?->name ?? 'Guru belum tersedia',
                    'warna' => $assignment ? ($assignmentColors[$assignment->getKey()] ?? 0) : 0,
                ];
            } else {
                $activity = JadwalPelajaran::ACTIVITIES[$jadwal->jenis] ?? null;
                $itemId = $activity ? 'activity:'.$jadwal->jenis : null;
                $scheduleGrid[$jadwal->hari][$jadwal->sesi_ke] = [
                    'item_id' => $itemId,
                    'jenis' => $jadwal->jenis,
                    'kode' => $activity['kode'] ?? 'KEGIATAN',
                    'nama' => $jadwal->nama_kegiatan ?? $activity['nama'] ?? 'Kegiatan sekolah',
                    'keterangan' => $activity['keterangan'] ?? 'Kegiatan sekolah',
                    'warna' => $activity['warna'] ?? 1,
                ];
            }

            $initialGrid[$jadwal->hari][$jadwal->sesi_ke] = $itemId;
        }

        return [
            'kelasOptions' => $kelasOptions,
            'selectedKelas' => $selectedKelas,
            'scheduleSettings' => $settings,
            'scheduleDays' => self::HARI,
            'scheduleTimeRanges' => $settings->rentangSesi(),
            'paletteAssignments' => $paletteAssignments,
            'paletteActivities' => $paletteActivities,
            'paletteItems' => [...$paletteAssignments, ...$paletteActivities],
            'legacyScheduleItems' => $legacyScheduleItems,
            'scheduleItems' => [...$paletteAssignments, ...$legacyScheduleItems, ...$paletteActivities],
            'scheduleGrid' => $scheduleGrid,
            'initialGrid' => $initialGrid,
        ];
    }
}
