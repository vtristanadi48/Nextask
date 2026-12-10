<?php

namespace App\Http\Controllers;

use App\Models\GuruKelasMapel;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\PengaturanJadwal;
use App\Models\Semester;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminJadwalPelajaranController extends Controller
{
    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function storeSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'durasi_menit' => ['required', 'integer', 'between:1,180'],
            'jumlah_sesi' => ['required', 'integer', 'between:1,12'],
            'durasi_per_sesi' => ['nullable', 'array'],
            'durasi_per_sesi.*' => ['nullable', 'integer', 'between:1,180'],
            'hari_aktif' => ['required', 'array', 'min:1'],
            'hari_aktif.*' => ['required', 'string', 'distinct', Rule::in(self::HARI)],
        ], [
            'hari_aktif.min' => 'Pilih setidaknya satu hari aktif.',
        ]);
        DB::transaction(function () use ($data): void {
            $settings = PengaturanJadwal::query()
                ->where('kelas_id', $data['kelas_id'])
                ->lockForUpdate()
                ->first() ?? new PengaturanJadwal;
            $durasiPerSesi = array_key_exists('durasi_per_sesi', $data)
                ? $data['durasi_per_sesi']
                : $settings->durasi_per_sesi;
            $durasiPerSesi = array_filter(
                $durasiPerSesi ?? [],
                fn (mixed $durasi, int|string $sesi): bool => $durasi !== null
                    && $durasi !== ''
                    && ctype_digit((string) $sesi)
                    && (int) $sesi >= 1
                    && (int) $sesi <= (int) $data['jumlah_sesi'],
                ARRAY_FILTER_USE_BOTH,
            );
            $jamMulai = Carbon::createFromFormat('H:i', $data['jam_mulai']);
            $durasiTotal = ($jamMulai->hour * 60) + $jamMulai->minute;

            for ($sesi = 1; $sesi <= (int) $data['jumlah_sesi']; $sesi++) {
                $durasiTotal += (int) ($durasiPerSesi[$sesi] ?? $data['durasi_menit']);
            }

            if ($durasiTotal >= 24 * 60) {
                throw ValidationException::withMessages([
                    'durasi_menit' => 'Seluruh sesi harus selesai sebelum tengah malam.',
                ]);
            }

            $settings->fill([
                'kelas_id' => $data['kelas_id'],
                'jam_mulai' => $data['jam_mulai'].':00',
                'durasi_menit' => $data['durasi_menit'],
                'jumlah_sesi' => $data['jumlah_sesi'],
                'hari_aktif' => $data['hari_aktif'],
                'durasi_per_sesi' => $durasiPerSesi,
            ]);
            $settings->save();
            $timeRanges = $settings->rentangSesi();

            JadwalPelajaran::query()
                ->where('kelas_id', $data['kelas_id'])
                ->get()
                ->each(function (JadwalPelajaran $jadwal) use ($timeRanges): void {
                    $timeRange = $timeRanges[$jadwal->sesi_ke] ?? null;

                    if ($timeRange !== null) {
                        $jadwal->update([
                            'jam_mulai' => $timeRange['mulai'].':00',
                            'jam_selesai' => $timeRange['selesai'].':00',
                        ]);
                    }
                });
        });

        return $this->redirectToSchedule((int) $data['kelas_id'], 'Pengaturan jam dan hari berhasil disimpan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'entries_json' => ['required', 'json'],
            'durasi_per_sesi_json' => ['sometimes', 'nullable', 'json'],
        ]);
        $entries = json_decode($data['entries_json'], true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($entries)) {
            throw ValidationException::withMessages([
                'entries_json' => 'Susunan jadwal tidak valid. Muat ulang halaman lalu coba kembali.',
            ]);
        }

        DB::transaction(function () use ($data, $entries): void {
            $kelas = Kelas::query()->lockForUpdate()->findOrFail($data['kelas_id']);
            $settings = PengaturanJadwal::query()
                ->where('kelas_id', $kelas->getKey())
                ->lockForUpdate()
                ->first() ?? new PengaturanJadwal;
            $durationOverrides = $settings->durasi_per_sesi ?? [];

            if (array_key_exists('durasi_per_sesi_json', $data) && $data['durasi_per_sesi_json'] !== null) {
                $durationOverrides = json_decode($data['durasi_per_sesi_json'], true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($durationOverrides)) {
                    throw ValidationException::withMessages([
                        'durasi_per_sesi_json' => 'Pengaturan durasi kolom tidak valid.',
                    ]);
                }

                foreach ($durationOverrides as $session => $duration) {
                    if (! ctype_digit((string) $session)
                        || (int) $session < 1
                        || (int) $session > $settings->jumlah_sesi
                        || (! is_int($duration) && (! is_string($duration) || ! ctype_digit($duration)))
                        || (int) $duration < 1
                        || (int) $duration > 180) {
                        throw ValidationException::withMessages([
                            'durasi_per_sesi_json' => 'Durasi harus antara 1–180 menit dan sesuai jumlah kolom.',
                        ]);
                    }
                }
            }

            $start = Carbon::parse($settings->jam_mulai);
            $scheduleEndMinutes = ($start->hour * 60) + $start->minute;

            for ($session = 1; $session <= $settings->jumlah_sesi; $session++) {
                $scheduleEndMinutes += (int) ($durationOverrides[$session] ?? $settings->durasi_menit);
            }

            if ($scheduleEndMinutes >= 24 * 60) {
                throw ValidationException::withMessages([
                    'durasi_per_sesi_json' => 'Seluruh sesi harus selesai sebelum tengah malam.',
                ]);
            }

            if (array_key_exists('durasi_per_sesi_json', $data) && $data['durasi_per_sesi_json'] !== null) {
                $settings->durasi_per_sesi = $durationOverrides;

                if ($settings->exists || $durationOverrides !== []) {
                    $settings->kelas_id = $kelas->getKey();
                    $settings->save();
                }
            }

            $hariAktif = $settings->hari_aktif;
            $scheduleItems = [];
            $assignmentIds = [];

            foreach ($entries as $hari => $sessions) {
                if (! in_array($hari, $hariAktif, true) || ! is_array($sessions)) {
                    throw ValidationException::withMessages([
                        'entries_json' => 'Jadwal memuat hari yang tidak aktif atau format yang tidak valid.',
                    ]);
                }

                foreach ($sessions as $sesi => $assignmentId) {
                    if (! ctype_digit((string) $sesi)
                        || (int) $sesi < 1
                        || (int) $sesi > $settings->jumlah_sesi) {
                        throw ValidationException::withMessages([
                            'entries_json' => 'Jadwal memuat nomor sesi di luar pengaturan kelas.',
                        ]);
                    }

                    if ($assignmentId === null || $assignmentId === '') {
                        continue;
                    }

                    if (is_string($assignmentId) && str_starts_with($assignmentId, 'activity:')) {
                        $activityKey = substr($assignmentId, strlen('activity:'));

                        if (! array_key_exists($activityKey, JadwalPelajaran::ACTIVITIES)) {
                            throw ValidationException::withMessages([
                                'entries_json' => 'Jenis kegiatan pada jadwal tidak dikenal.',
                            ]);
                        }

                        $scheduleItems[$hari][$sesi] = [
                            'jenis' => $activityKey,
                            'assignment_id' => null,
                        ];

                        continue;
                    }

                    $rawAssignmentId = is_string($assignmentId) && str_starts_with($assignmentId, 'mapel:')
                        ? substr($assignmentId, strlen('mapel:'))
                        : $assignmentId;

                    if (! is_int($rawAssignmentId)
                        && (! is_string($rawAssignmentId) || ! ctype_digit($rawAssignmentId))) {
                        throw ValidationException::withMessages([
                            'entries_json' => 'Pilihan mata pelajaran pada jadwal tidak valid.',
                        ]);
                    }

                    $normalizedAssignmentId = (int) $rawAssignmentId;
                    $assignmentIds[] = $normalizedAssignmentId;
                    $scheduleItems[$hari][$sesi] = [
                        'jenis' => 'mapel',
                        'assignment_id' => $normalizedAssignmentId,
                    ];
                }
            }

            $assignmentIds = array_values(array_unique($assignmentIds));
            $assignments = collect();

            if ($assignmentIds !== []) {
                $assignments = GuruKelasMapel::query()
                    ->whereIn('id', $assignmentIds)
                    ->where(fn (Builder $query): Builder => $query
                        ->where('kelas_id', $kelas->getKey())
                        ->orWhereNull('kelas_id'))
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
            }

            if ($assignments->count() !== count($assignmentIds)) {
                throw ValidationException::withMessages([
                    'entries_json' => 'Ada mata pelajaran atau guru yang bukan penugasan untuk kelas ini.',
                ]);
            }

            $timeRanges = $settings->rentangSesi();
            $activeSemesterId = Semester::query()->where('is_active', true)->value('id');

            JadwalPelajaran::query()
                ->where('kelas_id', $kelas->getKey())
                ->delete();

            foreach ($scheduleItems as $hari => $sessions) {
                foreach ($sessions as $sesi => $item) {
                    $timeRange = $timeRanges[(int) $sesi];
                    $assignment = $item['jenis'] === 'mapel'
                        ? $assignments->get($item['assignment_id'])
                        : null;
                    JadwalPelajaran::query()->create([
                        'kelas_id' => $kelas->getKey(),
                        'semester_id' => $activeSemesterId,
                        'hari' => $hari,
                        'sesi_ke' => (int) $sesi,
                        'jenis' => $item['jenis'],
                        'nama_kegiatan' => $item['jenis'] === 'mapel'
                            ? null
                            : JadwalPelajaran::ACTIVITIES[$item['jenis']]['nama'],
                        'jam_mulai' => $timeRange['mulai'].':00',
                        'jam_selesai' => $timeRange['selesai'].':00',
                        'mata_pelajaran_id' => $assignment?->mata_pelajaran_id,
                        'guru_profile_id' => $assignment?->guru_profile_id,
                    ]);
                }
            }
        });

        return $this->redirectToSchedule((int) $data['kelas_id'], 'Jadwal pelajaran berhasil disimpan.');
    }

    public function print(Kelas $kelas): View
    {
        $kelas->load([
            'jurusan',
            'waliKelas.user',
            'pengaturanJadwal',
            'jadwalPelajarans.mataPelajaran',
            'jadwalPelajarans.guruProfile.user',
        ]);
        $settings = $kelas->pengaturanJadwal ?? new PengaturanJadwal;
        $activeSemester = Semester::query()
            ->with('tahunAkademik')
            ->where('is_active', true)
            ->first();

        return view('jadwal-pelajaran.cetak', [
            'kelas' => $kelas,
            'settings' => $settings,
            'timeRanges' => $settings->rentangSesi(),
            'scheduleGrid' => $kelas->jadwalPelajarans->keyBy(
                fn (JadwalPelajaran $jadwal): string => $jadwal->hari.':'.$jadwal->sesi_ke,
            ),
            'activeSemester' => $activeSemester,
            'autoPrint' => true,
        ]);
    }

    private function redirectToSchedule(int $kelasId, string $message): RedirectResponse
    {
        $kelas = Kelas::query()->select(['id', 'jurusan_id'])->findOrFail($kelasId);

        return redirect()
            ->route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'jurusan_id' => $kelas->jurusan_id,
                'kelas_id' => $kelas->getKey(),
            ])
            ->with('status', $message);
    }
}
