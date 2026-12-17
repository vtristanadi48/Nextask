<?php

namespace App\Http\Controllers;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\HasilEvaluasi;
use App\Models\JawabanEvaluasi;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\SoalEvaluasi;
use App\Models\TugasPelajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class GuruKontenMengajarController extends Controller
{
    private const TABS = ['materi', 'tugas', 'tugas-kelompok', 'ujian', 'cek-tugas'];

    private const OPTION_CODES = ['A', 'B', 'C', 'D', 'E'];

    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(self::TABS)],
            'kelas_id' => ['nullable', 'integer'],
            'mata_pelajaran_id' => ['nullable', 'integer'],
            'tugas_id' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'materi';
        $guruProfile = $request->user()->guruProfile;
        $assignments = $this->teacherAssignments($guruProfile);
        $selectedTaskId = $filters['tugas_id'] ?? null;

        if ($selectedTaskId !== null) {
            $guruProfile = $this->guruProfile($request);
            $task = TugasPelajaran::query()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->findOrFail($selectedTaskId);

            return redirect()->route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]);
        }

        if ($tab === 'cek-tugas') {
            return redirect()->route('guru.konten-mengajar', ['tab' => 'tugas']);
        }

        if (isset($filters['kelas_id']) || isset($filters['mata_pelajaran_id'])) {
            $hasMatchingAssignment = $assignments->contains(
                fn (GuruKelasMapel $assignment): bool => (! isset($filters['kelas_id'])
                        || (int) $assignment->kelas_id === (int) $filters['kelas_id'])
                    && (! isset($filters['mata_pelajaran_id'])
                        || (int) $assignment->mata_pelajaran_id === (int) $filters['mata_pelajaran_id']),
            );

            if (! $hasMatchingAssignment) {
                throw ValidationException::withMessages([
                    'kelas_id' => 'Pilih kombinasi kelas dan mata pelajaran yang ditugaskan kepada Anda.',
                ]);
            }
        }

        $baseFilters = array_filter([
            'kelas_id' => $filters['kelas_id'] ?? null,
            'mata_pelajaran_id' => $filters['mata_pelajaran_id'] ?? null,
        ], fn (?int $value): bool => $value !== null);
        $materials = collect();
        $individualTasks = collect();
        $groupTasks = collect();
        $evaluations = collect();

        if ($guruProfile !== null) {
            if ($tab === 'materi') {
                $materials = MateriAjar::query()
                    ->where('guru_profile_id', $guruProfile->getKey())
                    ->with(['kelas', 'mataPelajaran'])
                    ->when(isset($baseFilters['kelas_id']), fn (Builder $query): Builder => $query->where('kelas_id', $baseFilters['kelas_id']))
                    ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $query): Builder => $query->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                    ->latest()
                    ->get();
            }

            if (in_array($tab, ['tugas', 'tugas-kelompok'], true)) {
                $taskQuery = TugasPelajaran::query()
                    ->where('guru_profile_id', $guruProfile->getKey())
                    ->with(['kelas', 'mataPelajaran'])
                    ->withCount([
                        'pengumpulanTugas as jumlah_sudah_mengumpulkan' => fn (Builder $query): Builder => $query
                            ->whereIn('status', ['dikumpulkan', 'menunggu', 'revisi', 'dinilai']),
                    ])
                    ->when(isset($baseFilters['kelas_id']), fn (Builder $query): Builder => $query->where('kelas_id', $baseFilters['kelas_id']))
                    ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $query): Builder => $query->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                    ->latest();

                $taskKind = $tab === 'tugas' ? 'individu' : 'kelompok';
                $currentTaskQuery = (clone $taskQuery)->where('jenis', $taskKind);

                if ($tab === 'tugas') {
                    $individualTasks = (clone $currentTaskQuery)->get();
                } else {
                    $groupTasks = (clone $currentTaskQuery)->get();
                }
            }

            if ($tab === 'ujian') {
                $evaluations = Evaluasi::query()
                    ->where('guru_profile_id', $guruProfile->getKey())
                    ->where('kategori', $tab)
                    ->with(['kelas', 'mataPelajaran', 'soalEvaluasis'])
                    ->withCount([
                        'soalEvaluasis',
                        'hasilEvaluasis',
                        'hasilEvaluasis as perlu_koreksi_count' => fn (Builder $query): Builder => $query
                            ->where('status', 'perlu_koreksi'),
                    ])
                    ->when(isset($baseFilters['kelas_id']), fn (Builder $query): Builder => $query->where('kelas_id', $baseFilters['kelas_id']))
                    ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $query): Builder => $query->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                    ->latest()
                    ->get();
            }
        }

        [$kelasOptions, $subjectOptions] = $this->classAndSubjectOptions(
            $assignments,
            isset($filters['kelas_id']) ? (int) $filters['kelas_id'] : null,
        );

        return view('guru.konten-mengajar', [
            'tab' => $tab,
            'guruProfile' => $guruProfile,
            'assignments' => $assignments,
            'kelasOptions' => $kelasOptions,
            'subjectOptions' => $subjectOptions,
            'selectedKelasId' => $filters['kelas_id'] ?? '',
            'selectedMataPelajaranId' => $filters['mata_pelajaran_id'] ?? '',
            'materials' => $materials,
            'individualTasks' => $individualTasks,
            'groupTasks' => $groupTasks,
            'evaluations' => $evaluations,
        ]);
    }

    public function showTugas(Request $request, TugasPelajaran $tugasPelajaran): View
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($tugasPelajaran->guru_profile_id === $guruProfile->getKey(), 404);

        $tugasPelajaran->load(['kelas', 'mataPelajaran']);
        $submissions = $tugasPelajaran->pengumpulanTugas()
            ->with(['siswaProfile.user', 'anggota.siswaProfile.user'])
            ->orderByDesc('waktu_kumpul')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('guru.tugas-detail', [
            'task' => $tugasPelajaran,
            'submissions' => $submissions,
        ]);
    }

    public function storeMateri(Request $request): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,docx', 'extensions:pdf,ppt,pptx,docx', 'max:20480'],
            'tautan_video' => ['nullable', 'url', 'max:255'],
        ]);
        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);
        unset($data['file']);

        MateriAjar::query()->create([
            ...$data,
            'guru_profile_id' => $guruProfile->getKey(),
            'file_path' => $this->storeFile($request, 'file', 'materi'),
        ]);

        return $this->redirectToTab($request, 'materi', 'Materi berhasil ditambahkan.');
    }

    public function updateMateri(Request $request, MateriAjar $materiAjar): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($materiAjar->guru_profile_id === $guruProfile->getKey(), 404);
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,docx', 'extensions:pdf,ppt,pptx,docx', 'max:20480'],
            'tautan_video' => ['nullable', 'url', 'max:255'],
        ]);
        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);
        unset($data['file']);

        if ($request->hasFile('file')) {
            $newPath = $this->storeFile($request, 'file', 'materi');
            $data['file_path'] = $newPath;
        }

        $oldPath = $materiAjar->file_path;
        $materiAjar->update($data);

        if ($request->hasFile('file') && $oldPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        return $this->redirectToTab($request, 'materi', 'Materi berhasil diperbarui.');
    }

    public function destroyMateri(Request $request, MateriAjar $materiAjar): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($materiAjar->guru_profile_id === $guruProfile->getKey(), 404);
        $filePath = $materiAjar->file_path;
        $materiAjar->delete();

        if ($filePath !== null) {
            Storage::disk('public')->delete($filePath);
        }

        return $this->redirectToTab($request, 'materi', 'Materi berhasil dihapus.');
    }

    public function storeTugas(Request $request, string $jenis): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'judul' => ['required', 'string', 'max:255'],
            'instruksi' => ['required', 'string', 'max:10000'],
            'file_lampiran' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,docx', 'extensions:pdf,ppt,pptx,docx', 'max:20480'],
            'tenggat_waktu' => ['required', 'date'],
            'jumlah_anggota_kelompok' => [
                Rule::when($jenis === 'kelompok', ['required', 'integer', 'min:2', 'max:100'], ['nullable', 'integer']),
            ],
        ]);
        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);
        $data['tenggat_waktu'] = Carbon::parse($data['tenggat_waktu'], config('app.local_timezone'))->utc();
        $data['guru_profile_id'] = $guruProfile->getKey();
        $data['jenis'] = $jenis;
        $data['file_lampiran'] = $this->storeFile($request, 'file_lampiran', 'tugas');

        if ($jenis === 'individu') {
            $data['jumlah_anggota_kelompok'] = null;
        }

        TugasPelajaran::query()->create($data);

        return $this->redirectToTab($request, $jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas', 'Tugas berhasil ditambahkan.');
    }

    public function updateTugas(Request $request, TugasPelajaran $tugasPelajaran): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($tugasPelajaran->guru_profile_id === $guruProfile->getKey(), 404);
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'judul' => ['required', 'string', 'max:255'],
            'instruksi' => ['required', 'string', 'max:10000'],
            'file_lampiran' => ['nullable', 'file', 'mimes:pdf,ppt,pptx,docx', 'extensions:pdf,ppt,pptx,docx', 'max:20480'],
            'tenggat_waktu' => ['required', 'date'],
            'jumlah_anggota_kelompok' => [
                Rule::when($tugasPelajaran->jenis === 'kelompok', ['required', 'integer', 'min:2', 'max:100'], ['nullable', 'integer']),
            ],
        ]);
        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);
        $data['tenggat_waktu'] = Carbon::parse($data['tenggat_waktu'], config('app.local_timezone'))->utc();
        unset($data['file_lampiran']);

        if ($request->hasFile('file_lampiran')) {
            $data['file_lampiran'] = $this->storeFile($request, 'file_lampiran', 'tugas');
        }

        if ($tugasPelajaran->jenis === 'individu') {
            $data['jumlah_anggota_kelompok'] = null;
        }

        $oldPath = $tugasPelajaran->file_lampiran;
        $tugasPelajaran->update($data);

        if ($request->hasFile('file_lampiran') && $oldPath !== null) {
            Storage::disk('public')->delete($oldPath);
        }

        return $this->redirectToTab(
            $request,
            $tugasPelajaran->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas',
            'Tugas berhasil diperbarui.',
        );
    }

    public function destroyTugas(Request $request, TugasPelajaran $tugasPelajaran): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($tugasPelajaran->guru_profile_id === $guruProfile->getKey(), 404);
        $tab = $tugasPelajaran->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas';
        $filePath = $tugasPelajaran->file_lampiran;
        $tugasPelajaran->delete();

        if ($filePath !== null) {
            Storage::disk('public')->delete($filePath);
        }

        return $this->redirectToTab($request, $tab, 'Tugas berhasil dihapus.');
    }

    public function createEvaluasi(Request $request): View
    {
        $filters = $request->validate([
            'kategori' => ['nullable', Rule::in(['ujian'])],
            'kelas_id' => ['nullable', 'integer'],
            'mata_pelajaran_id' => ['nullable', 'integer'],
        ]);

        $kategori = $filters['kategori'] ?? 'ujian';
        $guruProfile = $this->guruProfile($request);
        $assignments = $this->teacherAssignments($guruProfile);
        [$kelasOptions] = $this->classAndSubjectOptions($assignments);

        $defaultKelasId = '';
        $defaultMapelId = '';

        if (isset($filters['kelas_id']) && $assignments->contains('kelas_id', (int) $filters['kelas_id'])) {
            $defaultKelasId = (string) $filters['kelas_id'];
        }
        if (isset($filters['mata_pelajaran_id']) && $assignments->contains('mata_pelajaran_id', (int) $filters['mata_pelajaran_id'])) {
            $defaultMapelId = (string) $filters['mata_pelajaran_id'];
        }

        if ($defaultKelasId === '' && $assignments->count() === 1) {
            $firstAssignment = $assignments->first();
            $defaultKelasId = (string) $firstAssignment->kelas_id;
            $defaultMapelId = (string) $firstAssignment->mata_pelajaran_id;
        }

        $formState = [
            'judul' => '',
            'deskripsi' => '',
            'kelas_id' => $defaultKelasId,
            'mata_pelajaran_id' => $defaultMapelId,
            'waktu_mulai' => now(config('app.local_timezone'))->addHour()->startOfHour()->format('Y-m-d\TH:i'),
            'waktu_selesai' => now(config('app.local_timezone'))->addDays(2)->startOfHour()->format('Y-m-d\TH:i'),
            'durasi_menit' => 90,
            'acak_soal' => false,
            'acak_opsi' => false,
            'anti_curang' => true,
            'batas_pindah_tab' => 3,
            'tampilkan_nilai' => true,
            'tampilkan_pembahasan' => false,
            'status_publikasi' => 'terbit',
        ];

        $initialQuestions = $this->questionsFromOldInput($request) ?? [$this->blankQuestion()];

        return view('guru.evaluasi-builder', [
            'mode' => 'create',
            'kategori' => $kategori,
            'evaluasi' => null,
            'activeBuilderTab' => 'pertanyaan',
            'guruProfile' => $guruProfile,
            'assignments' => $assignments,
            'kelasOptions' => $kelasOptions,
            'filterQuery' => array_filter([
                'kelas_id' => $filters['kelas_id'] ?? null,
                'mata_pelajaran_id' => $filters['mata_pelajaran_id'] ?? null,
            ], fn ($v): bool => $v !== null),
            'formAction' => route('guru.konten-mengajar.evaluasi.store', [
                'kategori' => $kategori,
                ...array_filter([
                    'kelas_id' => $filters['kelas_id'] ?? null,
                    'mata_pelajaran_id' => $filters['mata_pelajaran_id'] ?? null,
                ], fn ($v): bool => $v !== null),
            ]),
            'formState' => $this->mergeOldFormState($request, $formState),
            'initialQuestions' => $initialQuestions,
            'attempts' => collect(),
            'attemptStats' => null,
        ]);
    }

    public function editEvaluasi(Request $request, Evaluasi $evaluasi): View
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $evaluasi->kategori === 'ujian'
                && $evaluasi->guru_profile_id === $guruProfile->getKey(),
            404,
        );

        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(['pertanyaan', 'pengaturan', 'jawaban'])],
            'kelas_id' => ['nullable', 'integer'],
            'mata_pelajaran_id' => ['nullable', 'integer'],
        ]);

        $evaluasi->load([
            'kelas',
            'mataPelajaran',
            'soalEvaluasis',
            'hasilEvaluasis.siswaProfile.user',
            'hasilEvaluasis.jawabanEvaluasis.soalEvaluasi',
        ]);

        $assignments = $this->teacherAssignments($guruProfile);
        [$kelasOptions] = $this->classAndSubjectOptions($assignments);

        $formState = [
            'judul' => $evaluasi->judul,
            'deskripsi' => $evaluasi->deskripsi ?? '',
            'kelas_id' => (string) $evaluasi->kelas_id,
            'mata_pelajaran_id' => (string) $evaluasi->mata_pelajaran_id,
            'waktu_mulai' => $evaluasi->waktu_mulai->copy()->setTimezone(config('app.local_timezone'))->format('Y-m-d\TH:i'),
            'waktu_selesai' => $evaluasi->waktu_selesai->copy()->setTimezone(config('app.local_timezone'))->format('Y-m-d\TH:i'),
            'durasi_menit' => $evaluasi->durasi_menit,
            'acak_soal' => (bool) $evaluasi->acak_soal,
            'acak_opsi' => (bool) $evaluasi->acak_opsi,
            'anti_curang' => $evaluasi->batas_pindah_tab !== null,
            'batas_pindah_tab' => $evaluasi->batas_pindah_tab ?? 3,
            'tampilkan_nilai' => (bool) $evaluasi->tampilkan_nilai,
            'tampilkan_pembahasan' => (bool) $evaluasi->tampilkan_pembahasan,
            'status_publikasi' => $evaluasi->status_publikasi,
        ];

        $initialQuestions = $this->questionsFromOldInput($request)
            ?? $this->questionsFromModel($evaluasi);

        if ($initialQuestions === []) {
            $initialQuestions = [$this->blankQuestion()];
        }

        $attempts = $evaluasi->hasilEvaluasis->sortByDesc('waktu_selesai')->values();
        $completedScores = $attempts->whereIn('status', ['selesai', 'perlu_koreksi', 'dinilai'])->pluck('total_skor');
        $attemptStats = [
            'total' => $attempts->count(),
            'perlu_koreksi' => $attempts->where('status', 'perlu_koreksi')->count(),
            'dinilai' => $attempts->where('status', 'dinilai')->count(),
            'rata_rata' => $completedScores->isNotEmpty() ? round($completedScores->avg(), 1) : 0,
            'tertinggi' => $completedScores->isNotEmpty() ? $completedScores->max() : 0,
        ];

        $filterQuery = array_filter([
            'kelas_id' => $filters['kelas_id'] ?? null,
            'mata_pelajaran_id' => $filters['mata_pelajaran_id'] ?? null,
        ], fn ($v): bool => $v !== null);

        return view('guru.evaluasi-builder', [
            'mode' => 'edit',
            'kategori' => $evaluasi->kategori,
            'evaluasi' => $evaluasi,
            'activeBuilderTab' => $filters['tab'] ?? 'pertanyaan',
            'guruProfile' => $guruProfile,
            'assignments' => $assignments,
            'kelasOptions' => $kelasOptions,
            'filterQuery' => $filterQuery,
            'formAction' => route('guru.konten-mengajar.evaluasi.update', ['evaluasi' => $evaluasi, ...$filterQuery]),
            'formState' => $this->mergeOldFormState($request, $formState),
            'initialQuestions' => $initialQuestions,
            'attempts' => $attempts,
            'attemptStats' => $attemptStats,
        ]);
    }

    public function storeEvaluasi(Request $request, string $kategori): RedirectResponse
    {
        abort_unless($kategori === 'ujian', 404);

        $guruProfile = $this->guruProfile($request);
        [$headerData, $questionsData] = $this->validateAndNormalizeEvaluation($request, $guruProfile);

        $headerData['guru_profile_id'] = $guruProfile->getKey();
        $headerData['kategori'] = 'ujian';
        $headerData['semester_id'] ??= Semester::query()->where('is_active', true)->value('id');

        $newlyUploadedPaths = [];

        try {
            $evaluasi = DB::transaction(function () use ($request, $headerData, $questionsData, &$newlyUploadedPaths): Evaluasi {
                $evaluasi = Evaluasi::query()->create($headerData);

                foreach ($questionsData as $index => $questionData) {
                    $imagePath = $this->storeQuestionImage($request, $index, $newlyUploadedPaths);
                    $evaluasi->soalEvaluasis()->create([
                        ...$questionData,
                        'gambar_soal' => $imagePath,
                    ]);
                }

                return $evaluasi;
            });
        } catch (Throwable $exception) {
            $this->deleteFiles($newlyUploadedPaths);
            throw $exception;
        }

        $label = 'Ujian';
        if ($request->boolean('stay_on_builder') && $evaluasi->status_publikasi === 'draft') {
            return redirect()
                ->route('guru.konten-mengajar.evaluasi.edit', [
                    'evaluasi' => $evaluasi,
                    ...$request->only(['kelas_id', 'mata_pelajaran_id']),
                ])
                ->with('status', "Draft {$label} berhasil disimpan.");
        }

        $message = $evaluasi->status_publikasi === 'terbit'
            ? "{$label} berhasil diterbitkan."
            : "Draft {$label} berhasil disimpan.";

        return $this->redirectToTab($request, $kategori, $message);
    }

    public function updateEvaluasi(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $evaluasi->kategori === 'ujian'
                && $evaluasi->guru_profile_id === $guruProfile->getKey(),
            404,
        );

        [$headerData, $questionsData] = $this->validateAndNormalizeEvaluation($request, $guruProfile);
        $hasSoalsInput = $request->has('soals') || $request->boolean('from_builder');

        $newlyUploadedPaths = [];
        $pathsToDeleteAfterCommit = [];

        try {
            DB::transaction(function () use (
                $request,
                $evaluasi,
                $headerData,
                $questionsData,
                $hasSoalsInput,
                &$newlyUploadedPaths,
                &$pathsToDeleteAfterCommit
            ): void {
                $evaluasi->update($headerData);

                if (! $hasSoalsInput) {
                    return;
                }

                $existingQuestions = $evaluasi->soalEvaluasis()->get()->keyBy('id');
                $retainedIds = [];

                foreach ($questionsData as $index => $questionData) {
                    $questionId = $questionData['id'] ?? null;
                    unset($questionData['id']);

                    /** @var SoalEvaluasi|null $existingQuestion */
                    $existingQuestion = $questionId !== null ? $existingQuestions->get($questionId) : null;
                    $removeImage = (bool) ($questionData['hapus_gambar'] ?? false);
                    unset($questionData['hapus_gambar']);

                    $uploadedPath = $this->storeQuestionImage($request, $index, $newlyUploadedPaths);

                    if ($uploadedPath !== null) {
                        if ($existingQuestion?->gambar_soal !== null) {
                            $pathsToDeleteAfterCommit[] = $existingQuestion->gambar_soal;
                        }
                        $questionData['gambar_soal'] = $uploadedPath;
                    } elseif ($removeImage) {
                        if ($existingQuestion?->gambar_soal !== null) {
                            $pathsToDeleteAfterCommit[] = $existingQuestion->gambar_soal;
                        }
                        $questionData['gambar_soal'] = null;
                    } else {
                        $questionData['gambar_soal'] = $existingQuestion?->gambar_soal;
                    }

                    if ($existingQuestion !== null) {
                        $existingQuestion->update($questionData);
                        $retainedIds[] = $existingQuestion->getKey();
                    } else {
                        $created = $evaluasi->soalEvaluasis()->create($questionData);
                        $retainedIds[] = $created->getKey();
                    }
                }

                $removedQuestions = $existingQuestions->except($retainedIds);
                if ($removedQuestions->isNotEmpty()) {
                    foreach ($removedQuestions as $removedQuestion) {
                        if ($removedQuestion->gambar_soal !== null) {
                            $pathsToDeleteAfterCommit[] = $removedQuestion->gambar_soal;
                        }
                    }

                    $evaluasi->soalEvaluasis()
                        ->whereIn('id', $removedQuestions->keys()->all())
                        ->delete();
                }
            });
        } catch (Throwable $exception) {
            $this->deleteFiles($newlyUploadedPaths);
            throw $exception;
        }

        $this->deleteFiles($pathsToDeleteAfterCommit);

        $label = 'Ujian';
        if ($request->boolean('stay_on_builder')) {
            return redirect()
                ->route('guru.konten-mengajar.evaluasi.edit', [
                    'evaluasi' => $evaluasi,
                    ...$request->only(['kelas_id', 'mata_pelajaran_id']),
                ])
                ->with('status', "Perubahan {$label} berhasil disimpan sebagai draft.");
        }

        $message = $evaluasi->status_publikasi === 'terbit'
            ? "{$label} berhasil diperbarui dan diterbitkan."
            : "Draft {$label} berhasil diperbarui.";

        return $this->redirectToTab($request, $evaluasi->kategori, $message);
    }

    public function destroyEvaluasi(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $evaluasi->kategori === 'ujian'
                && $evaluasi->guru_profile_id === $guruProfile->getKey(),
            404,
        );
        $kategori = $evaluasi->kategori;
        $imagePaths = $evaluasi->soalEvaluasis()
            ->whereNotNull('gambar_soal')
            ->pluck('gambar_soal')
            ->all();

        $evaluasi->delete();
        $this->deleteFiles($imagePaths);

        return $this->redirectToTab($request, $kategori, 'Konten evaluasi berhasil dihapus.');
    }

    public function gradeEvaluasiAttempt(Request $request, Evaluasi $evaluasi, HasilEvaluasi $hasilEvaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $evaluasi->kategori === 'ujian'
                && $evaluasi->guru_profile_id === $guruProfile->getKey()
                && $hasilEvaluasi->evaluasi_id === $evaluasi->getKey(),
            404,
        );

        $essayQuestions = $evaluasi->soalEvaluasis()
            ->where('tipe_soal', SoalEvaluasi::TIPE_ESAI)
            ->get()
            ->keyBy('id');

        $payload = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*.skor_diperoleh' => ['required', 'integer', 'min:0', 'max:1000'],
            'scores.*.catatan_koreksi' => ['nullable', 'string', 'max:2000'],
            'catatan_guru' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($hasilEvaluasi, $essayQuestions, $payload): void {
            $answers = $hasilEvaluasi->jawabanEvaluasis()
                ->whereIn('soal_evaluasi_id', $essayQuestions->keys()->all())
                ->get()
                ->keyBy('id');

            foreach ($payload['scores'] as $jawabanId => $scoreInput) {
                /** @var JawabanEvaluasi|null $answer */
                $answer = $answers->get((int) $jawabanId);
                if ($answer === null) {
                    continue;
                }

                /** @var SoalEvaluasi|null $soal */
                $soal = $essayQuestions->get($answer->soal_evaluasi_id);
                $maxScore = $soal?->bobot_nilai ?? 100;
                $score = (int) $scoreInput['skor_diperoleh'];

                if ($score > $maxScore) {
                    throw ValidationException::withMessages([
                        "scores.{$jawabanId}.skor_diperoleh" => "Skor esai tidak boleh melebihi bobot soal ({$maxScore} poin).",
                    ]);
                }

                $answer->update([
                    'skor_diperoleh' => $score,
                    'is_benar' => $score > 0,
                    'catatan_koreksi' => $scoreInput['catatan_koreksi'] ?? null,
                ]);
            }

            $essayTotal = (int) $hasilEvaluasi->jawabanEvaluasis()
                ->whereIn('soal_evaluasi_id', $essayQuestions->keys()->all())
                ->sum('skor_diperoleh');

            $hasilEvaluasi->update([
                'skor_esai' => $essayTotal,
                'total_skor' => (int) $hasilEvaluasi->skor_otomatis + $essayTotal,
                'status' => 'dinilai',
                'catatan_guru' => $payload['catatan_guru'] ?? $hasilEvaluasi->catatan_guru,
            ]);
        });

        return redirect()
            ->route('guru.konten-mengajar.evaluasi.edit', [
                'evaluasi' => $evaluasi,
                'tab' => 'jawaban',
                ...$request->only(['kelas_id', 'mata_pelajaran_id']),
            ])
            ->with('status', 'Koreksi jawaban esai siswa berhasil disimpan.');
    }

    public function storeSoal(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $evaluasi->kategori === 'ujian'
                && $evaluasi->guru_profile_id === $guruProfile->getKey(),
            404,
        );

        if ($request->has('opsi_a')) {
            $data = $request->validate([
                'pertanyaan' => ['required', 'string', 'max:10000'],
                'opsi_a' => ['required', 'string', 'max:255'],
                'opsi_b' => ['required', 'string', 'max:255'],
                'opsi_c' => ['required', 'string', 'max:255'],
                'opsi_d' => ['required', 'string', 'max:255'],
                'kunci_jawaban' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
                'bobot_nilai' => ['required', 'integer', 'min:1', 'max:1000'],
            ]);

            $nextOrder = ((int) $evaluasi->soalEvaluasis()->max('urutan')) + 1;
            $evaluasi->soalEvaluasis()->create([
                'urutan' => $nextOrder,
                'tipe_soal' => SoalEvaluasi::TIPE_PILIHAN_GANDA,
                'pertanyaan' => $data['pertanyaan'],
                'opsi_jawaban' => [
                    ['kode' => 'A', 'teks' => $data['opsi_a']],
                    ['kode' => 'B', 'teks' => $data['opsi_b']],
                    ['kode' => 'C', 'teks' => $data['opsi_c']],
                    ['kode' => 'D', 'teks' => $data['opsi_d']],
                ],
                'kunci_jawaban' => [$data['kunci_jawaban']],
                'bobot_nilai' => $data['bobot_nilai'],
                'wajib_diisi' => true,
            ]);

            return $this->redirectToTab($request, $evaluasi->kategori, 'Soal berhasil ditambahkan.');
        }

        $data = $request->validate([
            'tipe_soal' => ['required', Rule::in(array_keys(SoalEvaluasi::TIPE_LABELS))],
            'pertanyaan' => ['required', 'string', 'max:10000'],
            'opsi_jawaban' => ['nullable', 'array', 'max:5'],
            'kunci_jawaban' => ['nullable', 'array', 'max:20'],
            'pembahasan' => ['nullable', 'string', 'max:10000'],
            'bobot_nilai' => ['required', 'integer', 'min:1', 'max:1000'],
            'wajib_diisi' => ['nullable', 'boolean'],
        ]);

        $nextOrder = ((int) $evaluasi->soalEvaluasis()->max('urutan')) + 1;
        $normalized = $this->normalizeSingleQuestion($data, 0, $nextOrder);
        $evaluasi->soalEvaluasis()->create($normalized);

        return $this->redirectToTab($request, $evaluasi->kategori, 'Soal berhasil ditambahkan.');
    }

    public function destroySoal(Request $request, Evaluasi $evaluasi, SoalEvaluasi $soalEvaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $evaluasi->kategori === 'ujian'
                && $evaluasi->guru_profile_id === $guruProfile->getKey(),
            404,
        );
        $question = $evaluasi->soalEvaluasis()->whereKey($soalEvaluasi->getKey())->firstOrFail();
        $imagePath = $question->gambar_soal;
        $question->delete();

        if ($imagePath !== null) {
            Storage::disk('public')->delete($imagePath);
        }

        return $this->redirectToTab($request, $evaluasi->kategori, 'Soal berhasil dihapus.');
    }

    public function gradeSubmission(Request $request, PengumpulanTugas $pengumpulanTugas): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $pengumpulanTugas->tugasPelajaran()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->exists(),
            404,
        );
        abort_if($pengumpulanTugas->status === 'belum_mengumpulkan', 422, 'Siswa belum mengumpulkan tugas ini.');
        $data = $request->validate([
            'nilai' => ['required', 'integer', 'between:0,100'],
            'feedback_guru' => ['nullable', 'string', 'max:10000'],
        ]);
        $pengumpulanTugas->update([
            ...$data,
            'status' => 'dinilai',
        ]);

        $task = $pengumpulanTugas->tugasPelajaran;

        return redirect()
            ->route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ])
            ->with('status', 'Nilai dan umpan balik berhasil disimpan.');
    }

    public function requestRevision(Request $request, PengumpulanTugas $pengumpulanTugas): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless(
            $pengumpulanTugas->tugasPelajaran()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->exists(),
            404,
        );
        abort_if(
            in_array($pengumpulanTugas->status, ['belum_mengumpulkan', 'dinilai'], true),
            422,
            'Revisi hanya dapat diminta untuk pengumpulan yang belum dinilai.',
        );

        $data = $request->validate([
            'feedback_guru' => ['required', 'string', 'max:10000'],
        ]);
        $pengumpulanTugas->update([
            'nilai' => null,
            'feedback_guru' => $data['feedback_guru'],
            'status' => 'revisi',
        ]);

        return redirect()
            ->route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $pengumpulanTugas->tugasPelajaran,
            ])
            ->with('status', 'Permintaan revisi berhasil dikirim kepada siswa.');
    }

    private function validateAndNormalizeEvaluation(Request $request, GuruProfile $guruProfile): array
    {
        $soalsRules = ($request->boolean('from_builder') && $request->input('status_publikasi', 'terbit') === 'terbit')
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:1440'],
            'status_publikasi' => ['nullable', Rule::in(['draft', 'terbit'])],
            'acak_soal' => ['nullable', 'boolean'],
            'acak_opsi' => ['nullable', 'boolean'],
            'anti_curang' => ['nullable', 'boolean'],
            'batas_pindah_tab' => ['nullable', 'integer', 'min:1', 'max:50'],
            'tampilkan_nilai' => ['nullable', 'boolean'],
            'tampilkan_pembahasan' => ['nullable', 'boolean'],
            'soals' => $soalsRules,
            'soals.*.id' => ['nullable', 'integer'],
            'soals.*.urutan' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'soals.*.tipe_soal' => ['required', Rule::in(array_keys(SoalEvaluasi::TIPE_LABELS))],
            'soals.*.pertanyaan' => ['required', 'string', 'max:10000'],
            'soals.*.gambar_soal' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'soals.*.hapus_gambar' => ['nullable', 'boolean'],
            'soals.*.opsi_jawaban' => ['nullable', 'array', 'max:5'],
            'soals.*.opsi_jawaban.*.kode' => ['nullable', 'string', 'max:5'],
            'soals.*.opsi_jawaban.*.teks' => ['nullable', 'string', 'max:1000'],
            'soals.*.kunci_jawaban' => ['nullable', 'array', 'max:20'],
            'soals.*.kunci_jawaban.*' => ['nullable', 'string', 'max:1000'],
            'soals.*.pembahasan' => ['nullable', 'string', 'max:10000'],
            'soals.*.bobot_nilai' => ['required', 'integer', 'min:1', 'max:1000'],
            'soals.*.wajib_diisi' => ['nullable', 'boolean'],
        ], [
            'soals.required' => 'Tambahkan minimal 1 kartu soal sebelum menerbitkan ujian.',
            'soals.min' => 'Tambahkan minimal 1 kartu soal sebelum menerbitkan ujian.',
            'waktu_selesai.after' => 'Waktu selesai harus lebih lambat daripada waktu mulai.',
        ]);

        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);

        $antiCurangEnabled = $request->has('anti_curang')
            ? $request->boolean('anti_curang')
            : ($data['batas_pindah_tab'] ?? null) !== null;

        $batasPindahTab = $antiCurangEnabled
            ? (int) ($data['batas_pindah_tab'] ?? 3)
            : null;

        $headerData = [
            'kelas_id' => (int) $data['kelas_id'],
            'mata_pelajaran_id' => (int) $data['mata_pelajaran_id'],
            'semester_id' => $data['semester_id'] ?? null,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'waktu_mulai' => Carbon::parse($data['waktu_mulai'], config('app.local_timezone'))->utc(),
            'waktu_selesai' => Carbon::parse($data['waktu_selesai'], config('app.local_timezone'))->utc(),
            'durasi_menit' => (int) $data['durasi_menit'],
            'acak_soal' => $request->boolean('acak_soal'),
            'acak_opsi' => $request->boolean('acak_opsi'),
            'batas_pindah_tab' => $batasPindahTab,
            'tampilkan_nilai' => $request->has('tampilkan_nilai') ? $request->boolean('tampilkan_nilai') : true,
            'tampilkan_pembahasan' => $request->boolean('tampilkan_pembahasan'),
            'status_publikasi' => $data['status_publikasi'] ?? 'terbit',
        ];

        $normalizedQuestions = [];
        $rawQuestions = array_values($data['soals'] ?? []);

        foreach ($rawQuestions as $index => $rawQuestion) {
            $normalizedQuestions[$index] = $this->normalizeSingleQuestion($rawQuestion, $index, $index + 1);
        }

        return [$headerData, $normalizedQuestions];
    }

    private function normalizeSingleQuestion(array $rawQuestion, int $index, int $order): array
    {
        $tipe = $rawQuestion['tipe_soal'];
        $questionNumber = $index + 1;
        $opsiJawaban = null;
        $kunciJawaban = [];

        if (in_array($tipe, [SoalEvaluasi::TIPE_PILIHAN_GANDA, SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS], true)) {
            $rawOptions = array_values($rawQuestion['opsi_jawaban'] ?? []);
            $codeRemap = [];
            $normalizedOptions = [];

            foreach ($rawOptions as $optIndex => $option) {
                $text = trim((string) ($option['teks'] ?? ''));
                if ($text === '') {
                    continue;
                }

                $newIndex = count($normalizedOptions);
                if ($newIndex >= count(self::OPTION_CODES)) {
                    break;
                }

                $oldCode = strtoupper(trim((string) ($option['kode'] ?? (self::OPTION_CODES[$optIndex] ?? ''))));
                $newCode = self::OPTION_CODES[$newIndex];

                if ($oldCode !== '') {
                    $codeRemap[$oldCode] = $newCode;
                }

                $normalizedOptions[] = [
                    'kode' => $newCode,
                    'teks' => $text,
                ];
            }

            if (count($normalizedOptions) < 2) {
                throw ValidationException::withMessages([
                    "soals.{$index}.opsi_jawaban" => "Soal #{$questionNumber}: masukkan minimal 2 pilihan jawaban yang terisi.",
                ]);
            }

            $validCodes = array_column($normalizedOptions, 'kode');
            $rawKeys = array_values(array_filter(array_map(
                static fn ($key): string => strtoupper(trim((string) $key)),
                $rawQuestion['kunci_jawaban'] ?? [],
            )));

            $mappedKeys = [];
            foreach ($rawKeys as $rawKey) {
                $mapped = $codeRemap[$rawKey] ?? $rawKey;
                if (in_array($mapped, $validCodes, true) && ! in_array($mapped, $mappedKeys, true)) {
                    $mappedKeys[] = $mapped;
                }
            }

            if ($tipe === SoalEvaluasi::TIPE_PILIHAN_GANDA && count($mappedKeys) !== 1) {
                throw ValidationException::withMessages([
                    "soals.{$index}.kunci_jawaban" => "Soal #{$questionNumber}: pilih tepat 1 kunci jawaban benar untuk Pilihan Ganda.",
                ]);
            }

            if ($tipe === SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS && count($mappedKeys) < 1) {
                throw ValidationException::withMessages([
                    "soals.{$index}.kunci_jawaban" => "Soal #{$questionNumber}: pilih minimal 1 kunci jawaban benar untuk Pilihan Ganda Kompleks.",
                ]);
            }

            $opsiJawaban = $normalizedOptions;
            $kunciJawaban = $mappedKeys;
        } elseif ($tipe === SoalEvaluasi::TIPE_ISIAN_SINGKAT) {
            $keywords = array_values(array_unique(array_filter(array_map(
                static fn ($keyword): string => trim((string) $keyword),
                $rawQuestion['kunci_jawaban'] ?? [],
            ), static fn (string $keyword): bool => $keyword !== '')));

            if ($keywords === []) {
                throw ValidationException::withMessages([
                    "soals.{$index}.kunci_jawaban" => "Soal #{$questionNumber}: masukkan minimal 1 kata kunci jawaban benar untuk Isian Singkat.",
                ]);
            }

            $kunciJawaban = $keywords;
        } else {
            $rubric = array_values(array_filter(array_map(
                static fn ($line): string => trim((string) $line),
                $rawQuestion['kunci_jawaban'] ?? [],
            ), static fn (string $line): bool => $line !== ''));

            $kunciJawaban = $rubric;
        }

        return [
            'id' => isset($rawQuestion['id']) && $rawQuestion['id'] !== '' ? (int) $rawQuestion['id'] : null,
            'urutan' => $order,
            'tipe_soal' => $tipe,
            'pertanyaan' => trim((string) $rawQuestion['pertanyaan']),
            'hapus_gambar' => ! empty($rawQuestion['hapus_gambar']),
            'opsi_jawaban' => $opsiJawaban,
            'kunci_jawaban' => $kunciJawaban,
            'pembahasan' => isset($rawQuestion['pembahasan']) && trim((string) $rawQuestion['pembahasan']) !== ''
                ? trim((string) $rawQuestion['pembahasan'])
                : null,
            'bobot_nilai' => (int) $rawQuestion['bobot_nilai'],
            'wajib_diisi' => array_key_exists('wajib_diisi', $rawQuestion) ? (bool) $rawQuestion['wajib_diisi'] : true,
        ];
    }

    private function storeQuestionImage(Request $request, int $index, array &$newlyUploadedPaths): ?string
    {
        $field = "soals.{$index}.gambar_soal";
        if (! $request->hasFile($field)) {
            return null;
        }

        $path = Storage::disk('public')->putFile('soal-evaluasi', $request->file($field));

        if ($path === false) {
            throw new RuntimeException('Gambar soal gagal disimpan. Silakan coba kembali.');
        }

        $newlyUploadedPaths[] = $path;

        return $path;
    }

    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function questionsFromModel(Evaluasi $evaluasi): array
    {
        return $evaluasi->soalEvaluasis->values()->map(function (SoalEvaluasi $soal, int $index): array {
            $opsi = $soal->opsi_jawaban;
            if (! is_array($opsi) || $opsi === []) {
                $opsi = $this->defaultOptions();
            }

            $kunci = is_array($soal->kunci_jawaban) ? array_values($soal->kunci_jawaban) : [];
            if ($soal->tipe_soal === SoalEvaluasi::TIPE_ISIAN_SINGKAT && $kunci === []) {
                $kunci = [''];
            }
            if ($soal->tipe_soal === SoalEvaluasi::TIPE_ESAI && $kunci === []) {
                $kunci = [''];
            }

            return [
                'uid' => 'q-'.$soal->getKey(),
                'id' => $soal->getKey(),
                'urutan' => $soal->urutan ?: ($index + 1),
                'tipe_soal' => $soal->tipe_soal ?: SoalEvaluasi::TIPE_PILIHAN_GANDA,
                'pertanyaan' => $soal->pertanyaan,
                'gambar_soal' => $soal->gambar_soal,
                'gambar_url' => $soal->gambar_soal ? asset('storage/'.$soal->gambar_soal) : null,
                'hapus_gambar' => false,
                'opsi_jawaban' => array_values($opsi),
                'kunci_jawaban' => $kunci,
                'pembahasan' => $soal->pembahasan ?? '',
                'bobot_nilai' => $soal->bobot_nilai ?? 10,
                'wajib_diisi' => (bool) $soal->wajib_diisi,
                'showPembahasan' => filled($soal->pembahasan),
            ];
        })->all();
    }

    private function questionsFromOldInput(Request $request): ?array
    {
        $oldSoals = $request->old('soals');
        if (! is_array($oldSoals) || $oldSoals === []) {
            return null;
        }

        return collect(array_values($oldSoals))->map(function (array $item, int $index): array {
            $tipe = $item['tipe_soal'] ?? SoalEvaluasi::TIPE_PILIHAN_GANDA;
            $opsi = array_values($item['opsi_jawaban'] ?? []);
            if ($opsi === []) {
                $opsi = $this->defaultOptions();
            }

            $kunci = array_values($item['kunci_jawaban'] ?? []);
            if (in_array($tipe, [SoalEvaluasi::TIPE_ISIAN_SINGKAT, SoalEvaluasi::TIPE_ESAI], true) && $kunci === []) {
                $kunci = [''];
            }

            $existingImage = $item['existing_gambar_soal'] ?? null;

            return [
                'uid' => 'old-'.$index.'-'.($item['id'] ?? 'new'),
                'id' => $item['id'] ?? null,
                'urutan' => (int) ($item['urutan'] ?? ($index + 1)),
                'tipe_soal' => $tipe,
                'pertanyaan' => (string) ($item['pertanyaan'] ?? ''),
                'gambar_soal' => $existingImage,
                'gambar_url' => is_string($existingImage) && $existingImage !== '' ? asset('storage/'.$existingImage) : null,
                'hapus_gambar' => ! empty($item['hapus_gambar']),
                'opsi_jawaban' => $opsi,
                'kunci_jawaban' => $kunci,
                'pembahasan' => (string) ($item['pembahasan'] ?? ''),
                'bobot_nilai' => (int) ($item['bobot_nilai'] ?? 10),
                'wajib_diisi' => array_key_exists('wajib_diisi', $item) ? (bool) $item['wajib_diisi'] : true,
                'showPembahasan' => filled($item['pembahasan'] ?? ''),
            ];
        })->all();
    }

    private function mergeOldFormState(Request $request, array $defaults): array
    {
        if (! $request->session()->hasOldInput()) {
            return $defaults;
        }

        return [
            'judul' => (string) $request->old('judul', $defaults['judul']),
            'deskripsi' => (string) $request->old('deskripsi', $defaults['deskripsi']),
            'kelas_id' => (string) $request->old('kelas_id', $defaults['kelas_id']),
            'mata_pelajaran_id' => (string) $request->old('mata_pelajaran_id', $defaults['mata_pelajaran_id']),
            'waktu_mulai' => (string) $request->old('waktu_mulai', $defaults['waktu_mulai']),
            'waktu_selesai' => (string) $request->old('waktu_selesai', $defaults['waktu_selesai']),
            'durasi_menit' => (int) $request->old('durasi_menit', $defaults['durasi_menit']),
            'acak_soal' => (bool) $request->old('acak_soal', $defaults['acak_soal']),
            'acak_opsi' => (bool) $request->old('acak_opsi', $defaults['acak_opsi']),
            'anti_curang' => (bool) $request->old('anti_curang', $defaults['anti_curang']),
            'batas_pindah_tab' => (int) $request->old('batas_pindah_tab', $defaults['batas_pindah_tab']),
            'tampilkan_nilai' => (bool) $request->old('tampilkan_nilai', $defaults['tampilkan_nilai']),
            'tampilkan_pembahasan' => (bool) $request->old('tampilkan_pembahasan', $defaults['tampilkan_pembahasan']),
            'status_publikasi' => (string) $request->old('status_publikasi', $defaults['status_publikasi']),
        ];
    }

    private function blankQuestion(): array
    {
        return [
            'uid' => 'q-init-1',
            'id' => null,
            'urutan' => 1,
            'tipe_soal' => SoalEvaluasi::TIPE_PILIHAN_GANDA,
            'pertanyaan' => '',
            'gambar_soal' => null,
            'gambar_url' => null,
            'hapus_gambar' => false,
            'opsi_jawaban' => $this->defaultOptions(),
            'kunci_jawaban' => ['A'],
            'pembahasan' => '',
            'bobot_nilai' => 10,
            'wajib_diisi' => true,
            'showPembahasan' => false,
        ];
    }

    private function defaultOptions(): array
    {
        return [
            ['kode' => 'A', 'teks' => ''],
            ['kode' => 'B', 'teks' => ''],
            ['kode' => 'C', 'teks' => ''],
            ['kode' => 'D', 'teks' => ''],
        ];
    }

    private function teacherAssignments(?GuruProfile $guruProfile): Collection
    {
        if ($guruProfile === null) {
            return collect();
        }

        return GuruKelasMapel::query()
            ->where('guru_profile_id', $guruProfile->getKey())
            ->whereNotNull('kelas_id')
            ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
            ->orderBy('kelas_id')
            ->orderBy('mata_pelajaran_id')
            ->get();
    }

    private function classAndSubjectOptions(Collection $assignments, ?int $selectedKelasId = null): array
    {
        $kelasOptions = $assignments
            ->map(fn (GuruKelasMapel $assignment) => $assignment->kelas)
            ->filter()
            ->unique('id')
            ->sortBy('nama_kelas')
            ->values();

        $subjectAssignments = $selectedKelasId !== null
            ? $assignments->where('kelas_id', $selectedKelasId)
            : $assignments;

        $subjectOptions = $subjectAssignments
            ->map(fn (GuruKelasMapel $assignment) => $assignment->mataPelajaran)
            ->filter()
            ->unique('id')
            ->sortBy('nama_mapel')
            ->values();

        return [$kelasOptions, $subjectOptions];
    }

    private function guruProfile(Request $request): GuruProfile
    {
        $guruProfile = $request->user()->guruProfile;
        abort_if($guruProfile === null, 403, 'Profil guru belum tersedia.');

        return $guruProfile;
    }

    private function assertAssignedClassSubject(GuruProfile $guruProfile, int $kelasId, int $mataPelajaranId): void
    {
        $isAssigned = GuruKelasMapel::query()
            ->where('guru_profile_id', $guruProfile->getKey())
            ->where('kelas_id', $kelasId)
            ->where('mata_pelajaran_id', $mataPelajaranId)
            ->exists();

        if (! $isAssigned) {
            throw ValidationException::withMessages([
                'kelas_id' => 'Kelas dan mata pelajaran tersebut belum ditugaskan kepada Anda oleh Admin.',
            ]);
        }
    }

    private function storeFile(Request $request, string $field, string $directory): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $path = Storage::disk('public')->putFile($directory, $request->file($field));

        if ($path === false) {
            throw new RuntimeException('File gagal disimpan. Silakan coba kembali.');
        }

        return $path;
    }

    private function redirectToTab(Request $request, string $tab, string $status): RedirectResponse
    {
        return redirect()
            ->route('guru.konten-mengajar', [
                ...$request->only(['kelas_id', 'mata_pelajaran_id', 'tugas_id']),
                'tab' => $tab,
            ])
            ->with('status', $status);
    }
}
