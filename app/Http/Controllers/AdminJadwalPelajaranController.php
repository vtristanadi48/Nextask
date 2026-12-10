<?php

namespace App\Http\Controllers;

use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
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
            'apply_to_all' => ['sometimes', 'accepted'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'durasi_menit' => ['required', 'integer', 'between:1,180'],
            'jumlah_sesi' => ['required', 'integer', 'between:1,16'],
            'durasi_per_sesi' => ['nullable', 'array'],
            'durasi_per_sesi.*' => ['nullable', 'integer', 'between:1,180'],
            'sesi_terakhir_per_hari' => ['nullable', 'array'],
            'sesi_terakhir_per_hari.*' => ['required', 'integer', 'between:1,16'],
            'hari_aktif' => ['required', 'array', 'min:1'],
            'hari_aktif.*' => ['required', 'string', 'distinct', Rule::in(self::HARI)],
        ], [
            'hari_aktif.min' => 'Pilih setidaknya satu hari aktif.',
        ]);
        $applyToAll = isset($data['apply_to_all']);

        DB::transaction(function () use ($data, $applyToAll): void {
            $kelas = Kelas::query()->lockForUpdate()->findOrFail($data['kelas_id']);
            $settings = PengaturanJadwal::query()
                ->where('kelas_id', $kelas->getKey())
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
            $sesiTerakhirPerHari = $settings->sesi_terakhir_per_hari ?? [];
            $submittedLastSessions = $data['sesi_terakhir_per_hari'] ?? [];

            foreach ($submittedLastSessions as $hari => $sesiTerakhir) {
                if (! in_array($hari, $data['hari_aktif'], true)
                    || (int) $sesiTerakhir > (int) $data['jumlah_sesi']) {
                    throw ValidationException::withMessages([
                        'sesi_terakhir_per_hari.'.$hari => 'Sesi terakhir harus sesuai hari aktif dan jumlah sesi maksimum.',
                    ]);
                }

                $sesiTerakhirPerHari[$hari] = (int) $sesiTerakhir;
            }

            foreach ($data['hari_aktif'] as $hari) {
                if (! array_key_exists($hari, $submittedLastSessions)) {
                    $wasDayActive = in_array($hari, $settings->hari_aktif, true);
                    $existingLimit = $sesiTerakhirPerHari[$hari] ?? $settings->jumlah_sesi;
                    $sesiTerakhirPerHari[$hari] = $wasDayActive
                        ? min((int) $existingLimit, (int) $data['jumlah_sesi'])
                        : (int) $data['jumlah_sesi'];
                }
            }

            foreach ($sesiTerakhirPerHari as $hari => $sesiTerakhir) {
                if (! in_array($hari, self::HARI, true)) {
                    unset($sesiTerakhirPerHari[$hari]);

                    continue;
                }

                $sesiTerakhirPerHari[$hari] = min((int) $sesiTerakhir, (int) $data['jumlah_sesi']);
            }

            $maximumDailySession = max(array_map(
                fn (string $hari): int => $sesiTerakhirPerHari[$hari],
                $data['hari_aktif'],
            ));
            $jamMulai = Carbon::createFromFormat('H:i', $data['jam_mulai']);
            $durasiTotal = ($jamMulai->hour * 60) + $jamMulai->minute;

            for ($sesi = 1; $sesi <= $maximumDailySession; $sesi++) {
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
                'sesi_terakhir_per_hari' => $sesiTerakhirPerHari,
            ]);
            $timeRanges = $settings->rentangSesi();
            $activeSemesterId = Semester::query()->where('is_active', true)->value('id');

            if ($applyToAll) {
                $this->applyTimeSettingsToAllClasses($kelas, $settings, $activeSemesterId);

                return;
            }

            $jadwalKelas = JadwalPelajaran::query()
                ->with(['mataPelajaran', 'guruProfile.user'])
                ->where('kelas_id', $kelas->getKey())
                ->when(
                    $activeSemesterId === null,
                    fn (Builder $query): Builder => $query->whereNull('semester_id'),
                    fn (Builder $query): Builder => $query->where('semester_id', $activeSemesterId),
                )
                ->get();
            $proposedSchedules = [];

            foreach ($jadwalKelas as $jadwal) {
                if ($jadwal->jenis !== 'mapel'
                    || $jadwal->guru_profile_id === null
                    || $jadwal->mata_pelajaran_id === null
                    || $jadwal->sesi_ke > $settings->jumlah_sesi
                    || (in_array($jadwal->hari, $data['hari_aktif'], true)
                        && $jadwal->sesi_ke > $settings->sesiTerakhirUntukHari($jadwal->hari))) {
                    continue;
                }

                $timeRange = $timeRanges[$jadwal->sesi_ke] ?? null;

                if ($timeRange === null) {
                    continue;
                }

                $proposedSchedules[] = [
                    'hari' => $jadwal->hari,
                    'guru_profile_id' => (int) $jadwal->guru_profile_id,
                    'mata_pelajaran_id' => (int) $jadwal->mata_pelajaran_id,
                    'teacher_name' => $jadwal->guruProfile?->user?->name ?? 'Guru tidak diketahui',
                    'subject_name' => $jadwal->mataPelajaran?->nama_mapel ?? 'Mata pelajaran tidak diketahui',
                    'jam_mulai' => $timeRange['mulai'],
                    'jam_selesai' => $timeRange['selesai'],
                ];
            }

            $this->assertNoTeacherScheduleConflicts($kelas, $proposedSchedules, $activeSemesterId);
            $settings->save();

            JadwalPelajaran::query()
                ->where('kelas_id', $kelas->getKey())
                ->get()
                ->each(function (JadwalPelajaran $jadwal) use ($data, $settings, $timeRanges): void {
                    if ($jadwal->sesi_ke > $settings->jumlah_sesi
                        || (in_array($jadwal->hari, $data['hari_aktif'], true)
                            && $jadwal->sesi_ke > $settings->sesiTerakhirUntukHari($jadwal->hari))) {
                        $jadwal->delete();

                        return;
                    }

                    $timeRange = $timeRanges[$jadwal->sesi_ke] ?? null;

                    if ($timeRange !== null) {
                        $jadwal->update([
                            'jam_mulai' => $timeRange['mulai'].':00',
                            'jam_selesai' => $timeRange['selesai'].':00',
                        ]);
                    }
                });
        }, attempts: 3);

        return $this->redirectToSchedule(
            (int) $data['kelas_id'],
            $applyToAll
                ? 'Pengaturan waktu berhasil diterapkan ke semua kelas tanpa mengubah isi jadwal.'
                : 'Pengaturan jam dan hari berhasil disimpan.',
        );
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

            $maximumDailySession = max(array_map(
                fn (string $hari): int => $settings->sesiTerakhirUntukHari($hari),
                $settings->hari_aktif,
            ));

            for ($session = 1; $session <= $maximumDailySession; $session++) {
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
                        || (int) $sesi > $settings->sesiTerakhirUntukHari((string) $hari)) {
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
                    ->with(['guruProfile.user', 'mataPelajaran'])
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
            }

            if ($assignments->count() !== count($assignmentIds)) {
                throw ValidationException::withMessages([
                    'entries_json' => 'Ada mata pelajaran atau guru yang bukan penugasan untuk kelas ini.',
                ]);
            }

            $activeSemesterId = Semester::query()->where('is_active', true)->value('id');
            $currentSchedulesBySlot = JadwalPelajaran::query()
                ->where('kelas_id', $kelas->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (JadwalPelajaran $jadwal): string => $jadwal->hari.':'.$jadwal->sesi_ke);

            foreach ($scheduleItems as $hari => $sessions) {
                foreach ($sessions as $sesi => $item) {
                    if ($item['jenis'] !== 'mapel') {
                        continue;
                    }

                    $assignment = $assignments->get($item['assignment_id']);

                    if ($assignment === null || $assignment->kelas_id !== null) {
                        continue;
                    }

                    $existingSchedule = $currentSchedulesBySlot->get($hari.':'.$sesi);

                    if ($existingSchedule !== null
                        && $existingSchedule->jenis === 'mapel'
                        && (int) $existingSchedule->mata_pelajaran_id === (int) $assignment->mata_pelajaran_id
                        && (int) $existingSchedule->guru_profile_id === (int) $assignment->guru_profile_id) {
                        continue;
                    }

                    throw ValidationException::withMessages([
                        'entries_json' => 'Mapel dan guru harus ditugaskan ke kelas melalui Administrasi Kelas sebelum dijadwalkan.',
                    ]);
                }
            }

            $timeRanges = $settings->rentangSesi();
            $proposedSchedules = [];

            foreach ($scheduleItems as $hari => $sessions) {
                foreach ($sessions as $sesi => $item) {
                    $timeRange = $timeRanges[(int) $sesi];
                    $assignment = $item['jenis'] === 'mapel'
                        ? $assignments->get($item['assignment_id'])
                        : null;

                    if ($assignment !== null) {
                        $proposedSchedules[] = [
                            'hari' => $hari,
                            'guru_profile_id' => (int) $assignment->guru_profile_id,
                            'mata_pelajaran_id' => (int) $assignment->mata_pelajaran_id,
                            'teacher_name' => $assignment->guruProfile?->user?->name ?? 'Guru tidak diketahui',
                            'subject_name' => $assignment->mataPelajaran?->nama_mapel ?? 'Mata pelajaran tidak diketahui',
                            'jam_mulai' => $timeRange['mulai'],
                            'jam_selesai' => $timeRange['selesai'],
                        ];
                    }
                }
            }

            $this->assertNoTeacherScheduleConflicts($kelas, $proposedSchedules, $activeSemesterId);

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

    private function applyTimeSettingsToAllClasses(
        Kelas $sourceClass,
        PengaturanJadwal $sourceSettings,
        ?int $activeSemesterId,
    ): void {
        $classes = Kelas::query()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $classIds = $classes->modelKeys();
        $classesById = $classes->keyBy(fn (Kelas $kelas): int => (int) $kelas->getKey());
        $storedSettings = PengaturanJadwal::query()
            ->whereIn('kelas_id', $classIds)
            ->orderBy('kelas_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('kelas_id');
        $sharedValues = [
            'jam_mulai' => $sourceSettings->jam_mulai,
            'durasi_menit' => $sourceSettings->durasi_menit,
            'jumlah_sesi' => $sourceSettings->jumlah_sesi,
            'hari_aktif' => $sourceSettings->hari_aktif,
            'durasi_per_sesi' => $sourceSettings->durasi_per_sesi,
            'sesi_terakhir_per_hari' => $sourceSettings->sesi_terakhir_per_hari,
        ];
        $settingsByClass = [];

        foreach ($classes as $kelas) {
            $settings = (int) $kelas->getKey() === (int) $sourceClass->getKey()
                ? $sourceSettings
                : ($storedSettings->get($kelas->getKey()) ?? new PengaturanJadwal);
            $settings->fill([
                'kelas_id' => $kelas->getKey(),
                ...$sharedValues,
            ]);
            $settingsByClass[(int) $kelas->getKey()] = $settings;
        }

        $scheduleQuery = JadwalPelajaran::query()
            ->whereIn('kelas_id', $classIds)
            ->orderBy('kelas_id')
            ->orderBy('id');
        $teacherIds = (clone $scheduleQuery)
            ->where('jenis', 'mapel')
            ->whereNotNull('guru_profile_id')
            ->when(
                $activeSemesterId === null,
                fn (Builder $query): Builder => $query->whereNull('semester_id'),
                fn (Builder $query): Builder => $query->where('semester_id', $activeSemesterId),
            )
            ->distinct()
            ->pluck('guru_profile_id')
            ->all();

        if ($teacherIds !== []) {
            GuruProfile::query()
                ->whereIn('id', $teacherIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
        }

        $schedules = (clone $scheduleQuery)
            ->with(['mataPelajaran', 'guruProfile.user'])
            ->lockForUpdate()
            ->get();
        $hariAktif = $sourceSettings->hari_aktif ?? [];
        $timeRanges = $sourceSettings->rentangSesi();
        $proposedSchedules = [];

        foreach ($schedules as $jadwal) {
            $sesi = (int) $jadwal->sesi_ke;
            $settings = $settingsByClass[(int) $jadwal->kelas_id];

            if (! in_array($jadwal->hari, $hariAktif, true)
                || $sesi < 1
                || $sesi > $settings->jumlah_sesi
                || $sesi > $settings->sesiTerakhirUntukHari($jadwal->hari)) {
                $reason = ! in_array($jadwal->hari, $hariAktif, true)
                    ? 'hari tersebut tidak aktif'
                    : ($sesi < 1
                        ? 'nomor sesi tidak valid'
                        : ($sesi > $settings->jumlah_sesi
                            ? 'sesi tersebut melebihi jumlah sesi maksimum'
                            : 'sesi tersebut melewati batas sesi pada hari itu'));
                $kelas = $classesById->get((int) $jadwal->kelas_id);

                throw ValidationException::withMessages([
                    'apply_to_all' => sprintf(
                        'Penerapan dibatalkan: %s memiliki jadwal pada %s sesi ke-%d, tetapi %s pada pengaturan baru.',
                        $kelas?->nama_kelas ?? 'Kelas tidak diketahui',
                        $jadwal->hari,
                        $sesi,
                        $reason,
                    ),
                ]);
            }

            if ($jadwal->jenis !== 'mapel'
                || $jadwal->guru_profile_id === null
                || $jadwal->mata_pelajaran_id === null
                || ($activeSemesterId === null
                    ? $jadwal->semester_id !== null
                    : (int) $jadwal->semester_id !== (int) $activeSemesterId)) {
                continue;
            }

            $timeRange = $timeRanges[$sesi];
            $proposedSchedules[] = [
                'kelas_id' => (int) $jadwal->kelas_id,
                'kelas_name' => $classesById->get((int) $jadwal->kelas_id)?->nama_kelas ?? 'Kelas tidak diketahui',
                'hari' => $jadwal->hari,
                'guru_profile_id' => (int) $jadwal->guru_profile_id,
                'teacher_name' => $jadwal->guruProfile?->user?->name ?? 'Guru tidak diketahui',
                'mata_pelajaran_id' => (int) $jadwal->mata_pelajaran_id,
                'subject_name' => $jadwal->mataPelajaran?->nama_mapel ?? 'Mata pelajaran tidak diketahui',
                'jam_mulai' => $timeRange['mulai'],
                'jam_selesai' => $timeRange['selesai'],
            ];
        }

        $conflicts = [];

        for ($firstIndex = 0; $firstIndex < count($proposedSchedules); $firstIndex++) {
            $first = $proposedSchedules[$firstIndex];
            $firstStart = $this->minutesFromTime($first['jam_mulai']);
            $firstEnd = $this->minutesFromTime($first['jam_selesai']);

            for ($secondIndex = $firstIndex + 1; $secondIndex < count($proposedSchedules); $secondIndex++) {
                $second = $proposedSchedules[$secondIndex];

                if ($first['kelas_id'] === $second['kelas_id']
                    || $first['guru_profile_id'] !== $second['guru_profile_id']
                    || $first['hari'] !== $second['hari']) {
                    continue;
                }

                $overlapStart = max($firstStart, $this->minutesFromTime($second['jam_mulai']));
                $overlapEnd = min($firstEnd, $this->minutesFromTime($second['jam_selesai']));

                if ($overlapStart >= $overlapEnd) {
                    continue;
                }

                $key = implode(':', [
                    $first['kelas_id'],
                    $first['guru_profile_id'],
                    $first['mata_pelajaran_id'],
                    $second['kelas_id'],
                    $second['mata_pelajaran_id'],
                    $first['hari'],
                ]);
                $conflicts[$key] ??= [
                    'hari' => $first['hari'],
                    'teacher_name' => $first['teacher_name'],
                    'proposed_class' => $first['kelas_name'],
                    'proposed_subject' => $first['subject_name'],
                    'existing_class' => $second['kelas_name'],
                    'existing_subject' => $second['subject_name'],
                    'intervals' => [],
                ];
                $conflicts[$key]['intervals'][] = [
                    'mulai' => $overlapStart,
                    'selesai' => $overlapEnd,
                ];
            }
        }

        if ($conflicts !== []) {
            throw ValidationException::withMessages([
                'apply_to_all' => $this->teacherScheduleConflictMessages(
                    $conflicts,
                    'Penerapan dibatalkan karena guru akan bentrok antar kelas:',
                ),
            ]);
        }

        foreach ($settingsByClass as $settings) {
            $settings->save();
        }

        foreach ($schedules as $jadwal) {
            $timeRange = $timeRanges[(int) $jadwal->sesi_ke];
            $jadwal->update([
                'jam_mulai' => $timeRange['mulai'].':00',
                'jam_selesai' => $timeRange['selesai'].':00',
            ]);
        }
    }

    /**
     * @param  list<array{
     *     hari: string,
     *     guru_profile_id: int,
     *     mata_pelajaran_id: int,
     *     teacher_name: string,
     *     subject_name: string,
     *     jam_mulai: string,
     *     jam_selesai: string
     * }>  $proposedSchedules
     */
    private function assertNoTeacherScheduleConflicts(
        Kelas $kelas,
        array $proposedSchedules,
        ?int $semesterId,
    ): void {
        if ($proposedSchedules === []) {
            return;
        }

        $teacherIds = array_values(array_unique(array_column($proposedSchedules, 'guru_profile_id')));
        $days = array_values(array_unique(array_column($proposedSchedules, 'hari')));

        GuruProfile::query()
            ->whereIn('id', $teacherIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        $existingSchedules = JadwalPelajaran::query()
            ->with(['kelas', 'mataPelajaran', 'guruProfile.user'])
            ->where('kelas_id', '!=', $kelas->getKey())
            ->where('jenis', 'mapel')
            ->whereNotNull('mata_pelajaran_id')
            ->whereIn('guru_profile_id', $teacherIds)
            ->whereIn('hari', $days)
            ->when(
                $semesterId === null,
                fn (Builder $query): Builder => $query->whereNull('semester_id'),
                fn (Builder $query): Builder => $query->where('semester_id', $semesterId),
            )
            ->lockForUpdate()
            ->get();
        $conflicts = [];

        foreach ($proposedSchedules as $proposedSchedule) {
            $proposedStart = $this->minutesFromTime($proposedSchedule['jam_mulai']);
            $proposedEnd = $this->minutesFromTime($proposedSchedule['jam_selesai']);

            foreach ($existingSchedules as $existingSchedule) {
                if ((int) $existingSchedule->guru_profile_id !== $proposedSchedule['guru_profile_id']
                    || $existingSchedule->hari !== $proposedSchedule['hari']) {
                    continue;
                }

                $overlapStart = max($proposedStart, $this->minutesFromTime($existingSchedule->jam_mulai));
                $overlapEnd = min($proposedEnd, $this->minutesFromTime($existingSchedule->jam_selesai));

                if ($overlapStart >= $overlapEnd) {
                    continue;
                }

                $key = implode(':', [
                    $proposedSchedule['hari'],
                    $proposedSchedule['guru_profile_id'],
                    $proposedSchedule['mata_pelajaran_id'],
                    $existingSchedule->kelas_id,
                    $existingSchedule->mata_pelajaran_id,
                ]);
                $conflicts[$key] ??= [
                    'hari' => $proposedSchedule['hari'],
                    'teacher_name' => $proposedSchedule['teacher_name'],
                    'proposed_class' => $kelas->nama_kelas,
                    'proposed_subject' => $proposedSchedule['subject_name'],
                    'existing_class' => $existingSchedule->kelas?->nama_kelas ?? 'Kelas tidak diketahui',
                    'existing_subject' => $existingSchedule->mataPelajaran?->nama_mapel
                        ?? 'Mata pelajaran tidak diketahui',
                    'intervals' => [],
                ];
                $conflicts[$key]['intervals'][] = [
                    'mulai' => $overlapStart,
                    'selesai' => $overlapEnd,
                ];
            }
        }

        if ($conflicts === []) {
            return;
        }

        throw ValidationException::withMessages([
            'entries_json' => $this->teacherScheduleConflictMessages(
                $conflicts,
                'Jadwal tidak dapat disimpan karena guru terjadwal mengajar di dua kelas pada waktu yang tumpang tindih:',
            ),
        ]);
    }

    /**
     * @param  array<string, array{
     *     hari: string,
     *     teacher_name: string,
     *     proposed_class: string,
     *     proposed_subject: string,
     *     existing_class: string,
     *     existing_subject: string,
     *     intervals: list<array{mulai: int, selesai: int}>
     * }>  $conflicts
     * @return list<string>
     */
    private function teacherScheduleConflictMessages(array $conflicts, string $heading): array
    {
        $messages = [$heading];

        foreach ($conflicts as $conflict) {
            $intervals = $conflict['intervals'];
            usort($intervals, fn (array $first, array $second): int => $first['mulai'] <=> $second['mulai']);
            $mergedIntervals = [];

            foreach ($intervals as $interval) {
                $lastInterval = array_key_last($mergedIntervals);

                if ($lastInterval !== null && $interval['mulai'] <= $mergedIntervals[$lastInterval]['selesai']) {
                    $mergedIntervals[$lastInterval]['selesai'] = max(
                        $mergedIntervals[$lastInterval]['selesai'],
                        $interval['selesai'],
                    );

                    continue;
                }

                $mergedIntervals[] = $interval;
            }

            $overlapTimes = implode(', ', array_map(
                fn (array $interval): string => $this->formatMinutes($interval['mulai'])
                    .'–'.$this->formatMinutes($interval['selesai']),
                $mergedIntervals,
            ));

            $messages[] = sprintf(
                'Guru %s: %s (%s) dan %s (%s) bentrok hari %s pukul %s.',
                $conflict['teacher_name'],
                $conflict['proposed_subject'],
                $conflict['proposed_class'],
                $conflict['existing_subject'],
                $conflict['existing_class'],
                $conflict['hari'],
                $overlapTimes,
            );
        }

        return $messages;
    }

    private function minutesFromTime(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($hour * 60) + $minute;
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
        ]);

        DB::transaction(function () use ($data): void {
            $kelas = Kelas::query()->lockForUpdate()->findOrFail($data['kelas_id']);

            JadwalPelajaran::query()
                ->where('kelas_id', $kelas->getKey())
                ->delete();
        });

        return $this->redirectToSchedule((int) $data['kelas_id'], 'Seluruh jadwal kelas berhasil direset.');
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
        $scheduleGrid = $kelas->jadwalPelajarans->keyBy(
            fn (JadwalPelajaran $jadwal): string => $jadwal->hari.':'.$jadwal->sesi_ke,
        );

        return view('jadwal-pelajaran.cetak', [
            'kelas' => $kelas,
            'settings' => $settings,
            'timeRanges' => $settings->rentangSesi(),
            'scheduleGrid' => $scheduleGrid,
            'printLayout' => $settings->layoutCetak($scheduleGrid),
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
