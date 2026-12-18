<?php

namespace App\Http\Controllers;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\PengumpulanTugasAnggota;
use App\Models\Semester;
use App\Models\SiswaProfile;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SiswaPembelajaranController extends Controller
{
    private const TABS = ['materi', 'tugas', 'tugas-kelompok', 'ujian', 'nilai'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(self::TABS)],
            'mata_pelajaran_id' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'materi';
        $studentProfile = $request->user()->siswaProfile?->load([
            'kelas.jurusan',
            'kelas.waliKelas.user',
            'kelas.guruKelasMapels.mataPelajaran',
        ]);
        $kelas = $studentProfile?->kelas;
        $activeSemester = Semester::query()
            ->with('tahunAkademik')
            ->where('is_active', true)
            ->first();
        $subjectOptions = $kelas?->guruKelasMapels
            ->map(fn (GuruKelasMapel $assignment) => $assignment->mataPelajaran)
            ->filter()
            ->unique('id')
            ->sortBy('nama_mapel')
            ->values() ?? collect();
        $selectedSubjectId = isset($filters['mata_pelajaran_id'])
            ? (int) $filters['mata_pelajaran_id']
            : null;

        if ($selectedSubjectId !== null && ! $subjectOptions->contains('id', $selectedSubjectId)) {
            throw ValidationException::withMessages([
                'mata_pelajaran_id' => 'Pilih mata pelajaran yang diajarkan di kelas Anda.',
            ]);
        }

        $subjectIds = $selectedSubjectId !== null
            ? [$selectedSubjectId]
            : $subjectOptions->pluck('id')->all();
        $materials = collect();
        $tasks = collect();
        $taskSubmissions = collect();
        $groupMemberIdsByTask = collect();
        $pinnedTaskIds = collect();
        $pinnedTaskCount = $studentProfile?->kelas_id !== null
            ? $this->countPinnedTasksForStudent($request->user(), $studentProfile, $activeSemester)
            : 0;
        $evaluations = collect();
        $classmates = $kelas !== null && $studentProfile !== null
            ? $kelas->siswaProfiles()
                ->where('id', '!=', $studentProfile->getKey())
                ->with('user:id,name')
                ->orderBy('id')
                ->get()
            : collect();

        if ($kelas !== null && $subjectIds !== []) {
            $materials = $this->applyActiveSemester(
                MateriAjar::query()
                    ->where('kelas_id', $kelas->getKey())
                    ->whereIn('mata_pelajaran_id', $subjectIds)
                    ->with(['guruProfile.user', 'mataPelajaran']),
                $activeSemester,
            )
                ->latest()
                ->get();

            $tasks = $this->applyActiveSemester(
                TugasPelajaran::query()
                    ->where('kelas_id', $kelas->getKey())
                    ->whereIn('mata_pelajaran_id', $subjectIds)
                    ->with(['guruProfile.user', 'mataPelajaran']),
                $activeSemester,
            )
                ->latest()
                ->get();

            if ($studentProfile !== null && $tasks->isNotEmpty()) {
                $pinnedTaskIds = $request->user()->pinnedTasks()
                    ->whereIn('tugas_pelajarans.id', $tasks->modelKeys())
                    ->pluck('tugas_pelajarans.id')
                    ->map(fn ($taskId): int => (int) $taskId);

                $taskSubmissions = PengumpulanTugas::query()
                    ->whereIn('tugas_pelajaran_id', $tasks->pluck('id')->all())
                    ->where(function (Builder $query) use ($studentProfile): void {
                        $query->where('siswa_profile_id', $studentProfile->getKey())
                            ->orWhereHas('anggota', fn (Builder $memberQuery): Builder => $memberQuery
                                ->where('siswa_profile_id', $studentProfile->getKey()));
                    })
                    ->with([
                        'siswaProfile.user',
                        'anggota.siswaProfile.user',
                    ])
                    ->latest('waktu_kumpul')
                    ->get()
                    ->unique('tugas_pelajaran_id')
                    ->keyBy('tugas_pelajaran_id');

                $groupTaskIds = $tasks->where('jenis', 'kelompok')->pluck('id')->all();
                if ($groupTaskIds !== []) {
                    $groupMemberIdsByTask = PengumpulanTugasAnggota::query()
                        ->whereIn('tugas_pelajaran_id', $groupTaskIds)
                        ->get(['tugas_pelajaran_id', 'siswa_profile_id'])
                        ->groupBy('tugas_pelajaran_id')
                        ->map(fn (Collection $members): array => $members->pluck('siswa_profile_id')->map(
                            fn ($id): int => (int) $id,
                        )->all());
                }
            }

            $evaluations = $this->applyActiveSemester(
                Evaluasi::query()
                    ->where('kelas_id', $kelas->getKey())
                    ->where('kategori', 'ujian')
                    ->where('status_publikasi', 'terbit')
                    ->whereIn('mata_pelajaran_id', $subjectIds)
                    ->with([
                        'guruProfile.user',
                        'mataPelajaran',
                        'hasilEvaluasis' => fn (HasMany $query): HasMany => $query
                            ->where('siswa_profile_id', $studentProfile?->getKey()),
                    ]),
                $activeSemester,
            )
                ->orderBy('waktu_mulai')
                ->get();
        }

        return view('siswa.pembelajaran', [
            'tab' => $tab,
            'studentProfile' => $studentProfile,
            'kelas' => $kelas,
            'activeSemester' => $activeSemester,
            'subjectOptions' => $subjectOptions,
            'selectedSubjectId' => $selectedSubjectId,
            'materials' => $materials,
            'allTasks' => $tasks,
            'individualTasks' => $tasks->where('jenis', 'individu')->values(),
            'groupTasks' => $tasks->where('jenis', 'kelompok')->values(),
            'taskSubmissions' => $taskSubmissions,
            'pinnedTaskIds' => $pinnedTaskIds,
            'pinnedTaskCount' => $pinnedTaskCount,
            'maxPinnedTasks' => User::MAX_PINNED_TASKS,
            'classmates' => $classmates,
            'groupMemberIdsByTask' => $groupMemberIdsByTask,
            'evaluations' => $evaluations,
        ]);
    }

    public function pinTask(Request $request, TugasPelajaran $tugasPelajaran): RedirectResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->authorizeTaskForStudent($studentProfile, $tugasPelajaran);
        $user = $request->user();
        $activeSemester = Semester::query()->where('is_active', true)->first();

        $limitReached = DB::transaction(function () use ($user, $studentProfile, $activeSemester, $tugasPelajaran): bool {
            User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            $alreadyPinned = $user->pinnedTasks()
                ->where('tugas_pelajarans.id', $tugasPelajaran->getKey())
                ->exists();

            if (! $alreadyPinned && $this->countPinnedTasksForStudent($user, $studentProfile, $activeSemester) >= User::MAX_PINNED_TASKS) {
                return true;
            }

            $user->pinnedTasks()->syncWithoutDetaching([$tugasPelajaran->getKey()]);

            return false;
        });

        if ($limitReached) {
            return $this->redirectToTaskCard($tugasPelajaran)
                ->withErrors(['pin' => 'Maksimal 3 tugas dapat disematkan ke dashboard. Lepas pin tugas lain terlebih dahulu.']);
        }

        return $this->redirectToTaskCard($tugasPelajaran)
            ->with('status', 'Tugas berhasil disematkan ke dashboard.');
    }

    public function unpinTask(Request $request, TugasPelajaran $tugasPelajaran): RedirectResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->authorizeTaskForStudent($studentProfile, $tugasPelajaran);

        $request->user()->pinnedTasks()->detach($tugasPelajaran->getKey());

        return $this->redirectToTaskCard($tugasPelajaran)
            ->with('status', 'Sematan tugas dihapus dari dashboard.');
    }

    public function downloadMaterial(Request $request, MateriAjar $materiAjar): StreamedResponse
    {
        $studentProfile = $this->studentProfile($request);
        abort_unless(
            $studentProfile->kelas_id !== null
                && (int) $materiAjar->kelas_id === (int) $studentProfile->kelas_id
                && $materiAjar->file_path !== null
                && Storage::disk('public')->exists($materiAjar->file_path),
            404,
        );

        return Storage::disk('public')->download($materiAjar->file_path);
    }

    public function downloadTaskAttachment(Request $request, TugasPelajaran $tugasPelajaran): StreamedResponse
    {
        $studentProfile = $this->studentProfile($request);
        abort_unless(
            $studentProfile->kelas_id !== null
                && (int) $tugasPelajaran->kelas_id === (int) $studentProfile->kelas_id
                && $tugasPelajaran->file_lampiran !== null
                && Storage::disk('public')->exists($tugasPelajaran->file_lampiran),
            404,
        );

        return Storage::disk('public')->download($tugasPelajaran->file_lampiran);
    }

    public function submitTask(Request $request, TugasPelajaran $tugasPelajaran): RedirectResponse
    {
        $studentProfile = $this->studentProfile($request);
        abort_unless(
            $studentProfile->kelas_id !== null
                && $tugasPelajaran->kelas_id === $studentProfile->kelas_id,
            404,
        );

        $maxAdditionalMembers = max(1, (int) $tugasPelajaran->jumlah_anggota_kelompok - 1);
        $data = $request->validate([
            'file_jawaban' => [
                'nullable',
                'file',
                'mimes:pdf,docx,zip,jpg,jpeg,png,webp',
                'extensions:pdf,docx,zip,jpg,jpeg,png,webp',
                'max:20480',
            ],
            'catatan_siswa' => ['nullable', 'string', 'max:10000'],
            'nama_kelompok' => [
                $tugasPelajaran->jenis === 'kelompok' ? 'required' : 'nullable',
                'string',
                'max:255',
            ],
            'anggota_ids' => $tugasPelajaran->jenis === 'kelompok'
                ? ['required', 'array', 'min:1', 'max:'.$maxAdditionalMembers]
                : ['nullable', 'array'],
            'anggota_ids.*' => ['required', 'integer', 'distinct', Rule::exists('siswa_profiles', 'id')],
        ]);

        if (! $request->hasFile('file_jawaban') && trim((string) ($data['catatan_siswa'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'file_jawaban' => 'Unggah file jawaban atau isi catatan pengumpulan.',
            ]);
        }

        $memberIds = array_values(array_map('intval', $data['anggota_ids'] ?? []));
        if ($tugasPelajaran->jenis === 'kelompok') {
            if (in_array($studentProfile->getKey(), $memberIds, true)) {
                throw ValidationException::withMessages([
                    'anggota_ids' => 'Anda otomatis menjadi anggota kelompok dan tidak perlu memilih diri sendiri.',
                ]);
            }

            $classmateCount = SiswaProfile::query()
                ->where('kelas_id', $studentProfile->kelas_id)
                ->whereIn('id', $memberIds)
                ->count();

            if ($classmateCount !== count($memberIds)) {
                throw ValidationException::withMessages([
                    'anggota_ids' => 'Pilih anggota yang masih terdaftar di kelas Anda.',
                ]);
            }
        }

        $newFilePath = null;
        if ($request->hasFile('file_jawaban')) {
            $newFilePath = Storage::disk('public')->putFile('jawaban-tugas', $request->file('file_jawaban'));
            if ($newFilePath === false) {
                throw new RuntimeException('File jawaban gagal disimpan. Silakan coba kembali.');
            }
        }

        $oldFilePath = null;

        try {
            DB::transaction(function () use (
                $tugasPelajaran,
                $studentProfile,
                $data,
                $memberIds,
                $newFilePath,
                &$oldFilePath,
            ): void {
                $lockedTask = TugasPelajaran::query()
                    ->whereKey($tugasPelajaran->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless((int) $lockedTask->kelas_id === (int) $studentProfile->kelas_id, 404);
                if ($lockedTask->jenis === 'individu') {
                    $submission = PengumpulanTugas::query()
                        ->where('tugas_pelajaran_id', $lockedTask->getKey())
                        ->where('siswa_profile_id', $studentProfile->getKey())
                        ->lockForUpdate()
                        ->first();

                    if ($submission?->status === 'dinilai') {
                        throw ValidationException::withMessages([
                            'tugas' => 'Tugas ini sudah dinilai dan tidak dapat diubah.',
                        ]);
                    }
                    $oldFilePath = $submission?->file_jawaban;
                    $submission ??= new PengumpulanTugas([
                        'tugas_pelajaran_id' => $lockedTask->getKey(),
                        'siswa_profile_id' => $studentProfile->getKey(),
                    ]);
                    $submission->fill([
                        'nama_kelompok' => null,
                        'file_jawaban' => $newFilePath ?? $submission->file_jawaban,
                        'catatan_siswa' => $data['catatan_siswa'] ?? null,
                        'waktu_kumpul' => now(),
                        'nilai' => null,
                        'feedback_guru' => null,
                        'status' => 'menunggu',
                    ])->save();

                    return;
                }

                $participantIds = array_values(array_unique([
                    $studentProfile->getKey(),
                    ...$memberIds,
                ]));
                if (count($participantIds) > (int) $lockedTask->jumlah_anggota_kelompok) {
                    throw ValidationException::withMessages([
                        'anggota_ids' => 'Jumlah anggota melebihi batas maksimal kelompok.',
                    ]);
                }

                $membership = PengumpulanTugasAnggota::query()
                    ->where('tugas_pelajaran_id', $lockedTask->getKey())
                    ->where('siswa_profile_id', $studentProfile->getKey())
                    ->with('pengumpulanTugas')
                    ->lockForUpdate()
                    ->first();
                $submission = $membership?->pengumpulanTugas
                    ?? PengumpulanTugas::query()
                        ->where('tugas_pelajaran_id', $lockedTask->getKey())
                        ->where('siswa_profile_id', $studentProfile->getKey())
                        ->lockForUpdate()
                        ->first();

                if ($membership !== null && (int) $submission?->siswa_profile_id !== (int) $studentProfile->getKey()) {
                    throw ValidationException::withMessages([
                        'anggota_ids' => 'Anda sudah tergabung di kelompok lain untuk tugas ini. Hubungi koordinator kelompok jika perlu perubahan.',
                    ]);
                }
                if ($submission?->status === 'dinilai') {
                    throw ValidationException::withMessages([
                        'tugas' => 'Pengumpulan kelompok ini sudah dinilai dan tidak dapat diubah.',
                    ]);
                }
                $memberConflict = PengumpulanTugasAnggota::query()
                    ->where('tugas_pelajaran_id', $lockedTask->getKey())
                    ->whereIn('siswa_profile_id', $participantIds)
                    ->when(
                        $submission !== null,
                        fn (Builder $query): Builder => $query->where('pengumpulan_tugas_id', '!=', $submission->getKey()),
                    )
                    ->exists();

                if ($memberConflict) {
                    throw ValidationException::withMessages([
                        'anggota_ids' => 'Salah satu anggota sudah tergabung di kelompok lain untuk tugas ini.',
                    ]);
                }

                $oldFilePath = $submission?->file_jawaban;
                $submission ??= new PengumpulanTugas([
                    'tugas_pelajaran_id' => $lockedTask->getKey(),
                    'siswa_profile_id' => $studentProfile->getKey(),
                ]);
                $submission->fill([
                    'nama_kelompok' => $data['nama_kelompok'],
                    'file_jawaban' => $newFilePath ?? $submission->file_jawaban,
                    'catatan_siswa' => $data['catatan_siswa'] ?? null,
                    'waktu_kumpul' => now(),
                    'nilai' => null,
                    'feedback_guru' => null,
                    'status' => 'menunggu',
                ])->save();

                $submission->anggota()->delete();
                foreach ($participantIds as $participantId) {
                    $submission->anggota()->create([
                        'tugas_pelajaran_id' => $lockedTask->getKey(),
                        'siswa_profile_id' => $participantId,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            if ($newFilePath !== null) {
                Storage::disk('public')->delete($newFilePath);
            }

            throw $exception;
        }

        if ($oldFilePath !== null && $oldFilePath !== $newFilePath) {
            Storage::disk('public')->delete($oldFilePath);
        }

        return redirect()
            ->route('siswa.pembelajaran', [
                'tab' => $tugasPelajaran->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas',
                'mata_pelajaran_id' => $tugasPelajaran->mata_pelajaran_id,
            ])
            ->with('status', 'Jawaban tugas berhasil disimpan dan menunggu penilaian guru.');
    }

    private function studentProfile(Request $request): SiswaProfile
    {
        $studentProfile = $request->user()->siswaProfile;
        abort_if($studentProfile === null, 403, 'Profil siswa belum tersedia.');

        return $studentProfile;
    }

    private function authorizeTaskForStudent(SiswaProfile $studentProfile, TugasPelajaran $tugasPelajaran): void
    {
        abort_unless(
            $studentProfile->kelas_id !== null
                && (int) $tugasPelajaran->kelas_id === (int) $studentProfile->kelas_id,
            404,
        );
    }

    private function countPinnedTasksForStudent(User $user, SiswaProfile $studentProfile, ?Semester $activeSemester): int
    {
        return $user->pinnedTasks()
            ->where('tugas_pelajarans.kelas_id', $studentProfile->kelas_id)
            ->when($activeSemester !== null, fn (Builder $query): Builder => $query
                ->where(fn (Builder $semesterQuery): Builder => $semesterQuery
                    ->whereNull('tugas_pelajarans.semester_id')
                    ->orWhere('tugas_pelajarans.semester_id', $activeSemester->getKey())))
            ->count();
    }

    private function redirectToTaskCard(TugasPelajaran $tugasPelajaran): RedirectResponse
    {
        $tab = $tugasPelajaran->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas';
        $url = route('siswa.pembelajaran', [
            'tab' => $tab,
            'mata_pelajaran_id' => $tugasPelajaran->mata_pelajaran_id,
            'tugas_id' => $tugasPelajaran->getKey(),
        ]);

        return redirect()->to($url.'#tugas-'.$tugasPelajaran->getKey());
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function applyActiveSemester(Builder $query, ?Semester $activeSemester): Builder
    {
        if ($activeSemester === null) {
            return $query;
        }

        return $query->where(function (Builder $semesterQuery) use ($activeSemester): void {
            $semesterQuery->whereNull('semester_id')
                ->orWhere('semester_id', $activeSemester->getKey());
        });
    }
}
