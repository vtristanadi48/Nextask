<?php

namespace App\Http\Controllers;

use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\SiswaProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAdministrasiController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', Rule::in(['X', 'XI', 'XII'])],
            'jurusan_id' => ['nullable', 'integer', Rule::exists('jurusans', 'id')],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);

        if (isset($filters['kelas_id'])) {
            $detailQuery = array_filter([
                'search' => $filters['search'] ?? '',
                'tingkat' => $filters['tingkat'] ?? '',
                'jurusan_id' => $filters['jurusan_id'] ?? '',
            ], fn ($value): bool => $value !== '');

            return redirect()->route('admin.administrasi.kelas.show', [
                'kelas' => $filters['kelas_id'],
                ...$detailQuery,
            ]);
        }

        $search = trim($filters['search'] ?? '');
        $kelasCardsQuery = Kelas::query()
            ->with([
                'jurusan',
                'waliKelas.user',
                'guruKelasMapels:id,kelas_id,mata_pelajaran_id',
            ])
            ->withCount('siswaProfiles')
            ->orderBy('tingkat')
            ->orderBy('nama_kelas');

        if ($search !== '') {
            $kelasCardsQuery->where('nama_kelas', 'like', '%'.$search.'%');
        }

        if (isset($filters['tingkat'])) {
            $kelasCardsQuery->where('tingkat', $filters['tingkat']);
        }

        if (isset($filters['jurusan_id'])) {
            $kelasCardsQuery->where('jurusan_id', $filters['jurusan_id']);
        }

        $kelasCards = $kelasCardsQuery->get();
        $jurusanOptions = Jurusan::query()
            ->orderBy('nama_jurusan')
            ->get(['id', 'nama_jurusan']);
        $hasClasses = Kelas::query()->exists();

        return view('admin.administrasi', [
            'search' => $search,
            'tingkat' => $filters['tingkat'] ?? '',
            'jurusanId' => $filters['jurusan_id'] ?? '',
            'kelasCards' => $kelasCards,
            'jurusanOptions' => $jurusanOptions,
            'hasClasses' => $hasClasses,
            'activeKelas' => null,
            'activeStudents' => null,
            'activeAssignments' => collect(),
            'teacherAssignments' => null,
            'unassignedStudents' => collect(),
            'subjectOptions' => collect(),
            'isClassDetail' => false,
            'backToListQuery' => [],
        ]);
    }

    public function showClass(Request $request, Kelas $kelas): View
    {
        $backToListQuery = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tingkat' => ['nullable', Rule::in(['X', 'XI', 'XII'])],
            'jurusan_id' => ['nullable', 'integer', Rule::exists('jurusans', 'id')],
        ]);

        return view('admin.administrasi', [
            'search' => '',
            'tingkat' => '',
            'jurusanId' => '',
            'kelasCards' => collect(),
            'jurusanOptions' => collect(),
            'hasClasses' => true,
            'isClassDetail' => true,
            'backToListQuery' => $backToListQuery,
            ...$this->classDetailData($kelas),
        ]);
    }

    public function assignSiswa(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'siswa_profile_ids' => ['required', 'array', 'min:1'],
            'siswa_profile_ids.*' => ['required', 'integer', 'distinct', Rule::exists('siswa_profiles', 'id')],
        ], [
            'siswa_profile_ids.required' => 'Pilih setidaknya satu siswa.',
            'siswa_profile_ids.min' => 'Pilih setidaknya satu siswa.',
            'siswa_profile_ids.*.exists' => 'Siswa yang dipilih tidak tersedia.',
        ]);
        $studentProfileIds = array_map('intval', $data['siswa_profile_ids']);

        DB::transaction(function () use ($kelas, $studentProfileIds): void {
            $lockedKelas = Kelas::query()->lockForUpdate()->findOrFail($kelas->getKey());
            $studentProfiles = SiswaProfile::query()
                ->whereIn('id', $studentProfileIds)
                ->whereNull('kelas_id')
                ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'siswa'))
                ->lockForUpdate()
                ->get();

            if ($studentProfiles->count() !== count($studentProfileIds)) {
                throw ValidationException::withMessages([
                    'siswa_profile_ids' => 'Siswa yang dipilih sudah ditempatkan atau bukan akun siswa.',
                ]);
            }

            foreach ($studentProfiles as $studentProfile) {
                $studentProfile->update(['kelas_id' => $lockedKelas->getKey()]);
            }
        });

        return $this->redirectToClassDetail($kelas, 'Siswa berhasil ditambahkan ke kelas.');
    }

    public function removeSiswa(Kelas $kelas, SiswaProfile $siswaProfile): RedirectResponse
    {
        DB::transaction(function () use ($kelas, $siswaProfile): void {
            $lockedKelas = Kelas::query()->lockForUpdate()->findOrFail($kelas->getKey());
            $lockedProfile = SiswaProfile::query()
                ->whereKey($siswaProfile->getKey())
                ->where('kelas_id', $lockedKelas->getKey())
                ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'siswa'))
                ->lockForUpdate()
                ->firstOrFail();

            $lockedProfile->update(['kelas_id' => null]);
        });

        return $this->redirectToClassDetail($kelas, 'Siswa berhasil dikeluarkan dari kelas.');
    }

    public function syncMapelGuru(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'mata_pelajaran_ids' => ['sometimes', 'array'],
            'mata_pelajaran_ids.*' => ['required', 'integer', 'distinct', Rule::exists('mata_pelajarans', 'id')],
            'guru_profile_ids' => ['sometimes', 'array'],
            'guru_profile_ids.*' => ['nullable', 'integer', Rule::exists('guru_profiles', 'id')],
        ], [
            'mata_pelajaran_ids.*.exists' => 'Mata pelajaran yang dipilih tidak tersedia.',
            'guru_profile_ids.*.exists' => 'Guru yang dipilih tidak tersedia.',
        ]);
        $teacherIdsBySubject = $data['guru_profile_ids'] ?? [];
        $assignments = [];

        foreach ($data['mata_pelajaran_ids'] ?? [] as $subjectId) {
            $subjectId = (int) $subjectId;
            $teacherId = $teacherIdsBySubject[$subjectId] ?? null;

            if ($teacherId === null || $teacherId === '') {
                throw ValidationException::withMessages([
                    'guru_profile_ids.'.$subjectId => 'Pilih guru pengajar untuk setiap mata pelajaran.',
                ]);
            }

            $teacherId = (int) $teacherId;

            if (! in_array($teacherId, $this->availableTeacherIdsForSubject($subjectId, $kelas), true)) {
                throw ValidationException::withMessages([
                    'guru_profile_ids.'.$subjectId => 'Guru yang dipilih tidak tersedia untuk mata pelajaran ini.',
                ]);
            }

            $assignments[$subjectId] = $teacherId;
        }

        DB::transaction(function () use ($assignments, $kelas): void {
            $lockedKelas = Kelas::query()->lockForUpdate()->findOrFail($kelas->getKey());
            GuruKelasMapel::query()->where('kelas_id', $lockedKelas->getKey())->delete();

            foreach ($assignments as $subjectId => $teacherId) {
                GuruKelasMapel::query()->create([
                    'guru_profile_id' => $teacherId,
                    'kelas_id' => $lockedKelas->getKey(),
                    'mata_pelajaran_id' => $subjectId,
                ]);
            }
        });

        return $this->redirectToClassDetail($kelas, 'Mata pelajaran dan guru pengajar berhasil diperbarui.');
    }

    /**
     * @return array{
     *     activeKelas: Kelas,
     *     activeStudents: LengthAwarePaginator,
     *     activeAssignments: EloquentCollection<int, GuruKelasMapel>,
     *     teacherAssignments: LengthAwarePaginator,
     *     unassignedStudents: EloquentCollection<int, SiswaProfile>,
     *     subjectOptions: Collection<int, array{
     *         subject: MataPelajaran,
     *         teachers: EloquentCollection<int, GuruProfile>,
     *         fallback: bool,
     *         selected_teacher_id: int|string
     *     }>
     * }
     */
    private function classDetailData(Kelas $kelas): array
    {
        $kelas->load(['jurusan', 'waliKelas.user']);
        $activeStudents = SiswaProfile::query()
            ->where('kelas_id', $kelas->getKey())
            ->with('user')
            ->orderBy('id')
            ->paginate(10, ['*'], 'siswa_page')
            ->withQueryString();
        $teacherAssignments = GuruKelasMapel::query()
            ->where('guru_kelas_mapels.kelas_id', $kelas->getKey())
            ->join('mata_pelajarans', 'guru_kelas_mapels.mata_pelajaran_id', '=', 'mata_pelajarans.id')
            ->select('guru_kelas_mapels.*')
            ->with(['guruProfile.user', 'mataPelajaran'])
            ->orderBy('mata_pelajarans.nama_mapel')
            ->orderBy('guru_kelas_mapels.id')
            ->paginate(10, ['guru_kelas_mapels.*'], 'mapel_page')
            ->withQueryString();
        $activeAssignments = GuruKelasMapel::query()
            ->where('kelas_id', $kelas->getKey())
            ->get(['id', 'mata_pelajaran_id', 'guru_profile_id']);
        $unassignedStudents = SiswaProfile::query()
            ->whereNull('kelas_id')
            ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'siswa'))
            ->with('user')
            ->orderBy('id')
            ->get();
        $teacherProfiles = GuruProfile::query()
            ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
            ->with(['user.role'])
            ->orderBy('id')
            ->get();
        $subjectQualifications = GuruKelasMapel::query()
            ->whereNull('kelas_id')
            ->whereHas('guruProfile.user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
            ->with(['guruProfile.user'])
            ->get()
            ->groupBy('mata_pelajaran_id');
        $subjectOptions = MataPelajaran::query()
            ->orderBy('nama_mapel')
            ->get()
            ->map(function (MataPelajaran $subject) use ($activeAssignments, $subjectQualifications, $teacherProfiles): array {
                $teachers = $subjectQualifications
                    ->get($subject->getKey(), collect())
                    ->pluck('guruProfile')
                    ->filter()
                    ->unique('id')
                    ->values();
                $usesFallback = $teachers->isEmpty();

                if ($usesFallback) {
                    $teachers = $teacherProfiles->values();
                }

                $currentAssignment = $activeAssignments
                    ->firstWhere('mata_pelajaran_id', $subject->getKey());
                $currentTeacher = $teacherProfiles
                    ->firstWhere('id', $currentAssignment?->guru_profile_id);

                if ($currentTeacher?->user?->role?->name === 'guru' && ! $teachers->contains('id', $currentTeacher->getKey())) {
                    $teachers->push($currentTeacher);
                }

                $selectedTeacherId = $currentAssignment?->guru_profile_id
                    ?? ($teachers->count() === 1 ? $teachers->first()->getKey() : '');

                return [
                    'subject' => $subject,
                    'teachers' => $teachers,
                    'fallback' => $usesFallback,
                    'selected_teacher_id' => $selectedTeacherId,
                ];
            });

        return [
            'activeKelas' => $kelas,
            'activeStudents' => $activeStudents,
            'activeAssignments' => $activeAssignments,
            'teacherAssignments' => $teacherAssignments,
            'unassignedStudents' => $unassignedStudents,
            'subjectOptions' => $subjectOptions,
        ];
    }

    private function availableTeacherIdsForSubject(int $subjectId, Kelas $kelas): array
    {
        $teacherIds = GuruKelasMapel::query()
            ->whereNull('kelas_id')
            ->where('mata_pelajaran_id', $subjectId)
            ->whereHas('guruProfile.user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
            ->pluck('guru_profile_id')
            ->map(fn (int|string $id): int => (int) $id)
            ->unique()
            ->values();

        if ($teacherIds->isEmpty()) {
            $teacherIds = GuruProfile::query()
                ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
                ->pluck('id')
                ->map(fn (int|string $id): int => (int) $id)
                ->values();
        }

        $currentTeacherId = $kelas->guruKelasMapels()
            ->where('mata_pelajaran_id', $subjectId)
            ->value('guru_profile_id');

        if ($currentTeacherId !== null
            && GuruProfile::query()
                ->whereKey($currentTeacherId)
                ->whereHas('user.role', fn (Builder $query): Builder => $query->where('name', 'guru'))
                ->exists()) {
            $teacherIds->push((int) $currentTeacherId);
        }

        return $teacherIds->unique()->values()->all();
    }

    private function redirectToClassDetail(Kelas $kelas, string $status): RedirectResponse
    {
        return redirect()
            ->route('admin.administrasi.kelas.show', $kelas)
            ->with('status', $status);
    }
}
