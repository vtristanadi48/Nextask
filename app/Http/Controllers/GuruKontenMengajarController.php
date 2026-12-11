<?php

namespace App\Http\Controllers;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\SoalEvaluasi;
use App\Models\TugasPelajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class GuruKontenMengajarController extends Controller
{
    private const TABS = ['materi', 'tugas', 'tugas-kelompok', 'ujian', 'quiz', 'cek-tugas'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(self::TABS)],
            'kelas_id' => ['nullable', 'integer'],
            'mata_pelajaran_id' => ['nullable', 'integer'],
            'tugas_id' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'materi';
        $guruProfile = $request->user()->guruProfile;
        $assignments = $guruProfile === null
            ? collect()
            : GuruKelasMapel::query()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->whereNotNull('kelas_id')
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
                ->orderBy('kelas_id')
                ->orderBy('mata_pelajaran_id')
                ->get();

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
        $taskOptions = collect();
        $submissions = null;
        $selectedTaskId = $filters['tugas_id'] ?? null;

        if ($guruProfile !== null) {
            if ($tab === 'materi') {
                $materials = MateriAjar::query()
                    ->where('guru_profile_id', $guruProfile->getKey())
                    ->with(['kelas', 'mataPelajaran', 'semester'])
                    ->when(isset($baseFilters['kelas_id']), fn (Builder $query): Builder => $query->where('kelas_id', $baseFilters['kelas_id']))
                    ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $query): Builder => $query->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                    ->latest()
                    ->get();
            }

            if (in_array($tab, ['tugas', 'tugas-kelompok', 'cek-tugas'], true)) {
                $taskQuery = TugasPelajaran::query()
                    ->where('guru_profile_id', $guruProfile->getKey())
                    ->with(['kelas', 'mataPelajaran', 'semester'])
                    ->withCount([
                        'pengumpulanTugas as jumlah_sudah_mengumpulkan' => fn (Builder $query): Builder => $query
                            ->whereIn('status', ['dikumpulkan', 'dinilai']),
                    ])
                    ->when(isset($baseFilters['kelas_id']), fn (Builder $query): Builder => $query->where('kelas_id', $baseFilters['kelas_id']))
                    ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $query): Builder => $query->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                    ->latest();

                if ($tab === 'tugas') {
                    $individualTasks = (clone $taskQuery)->where('jenis', 'individu')->get();
                } elseif ($tab === 'tugas-kelompok') {
                    $groupTasks = (clone $taskQuery)->where('jenis', 'kelompok')->get();
                } else {
                    $taskOptions = (clone $taskQuery)->get();
                    if ($selectedTaskId !== null && ! $taskOptions->contains('id', (int) $selectedTaskId)) {
                        throw ValidationException::withMessages([
                            'tugas_id' => 'Pilih tugas yang Anda buat dan sesuai dengan filter kelas/mapel.',
                        ]);
                    }

                    $submissions = PengumpulanTugas::query()
                        ->whereHas('tugasPelajaran', function (Builder $query) use ($guruProfile, $baseFilters, $selectedTaskId): void {
                            $query->where('guru_profile_id', $guruProfile->getKey())
                                ->when(isset($baseFilters['kelas_id']), fn (Builder $taskQuery): Builder => $taskQuery->where('kelas_id', $baseFilters['kelas_id']))
                                ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $taskQuery): Builder => $taskQuery->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                                ->when($selectedTaskId !== null, fn (Builder $taskQuery): Builder => $taskQuery->whereKey($selectedTaskId));
                        })
                        ->with(['tugasPelajaran', 'siswaProfile.user'])
                        ->orderByDesc('waktu_kumpul')
                        ->orderByDesc('id')
                        ->paginate(20)
                        ->withQueryString();
                }
            }

            if (in_array($tab, ['ujian', 'quiz'], true)) {
                $evaluations = Evaluasi::query()
                    ->where('guru_profile_id', $guruProfile->getKey())
                    ->where('kategori', $tab)
                    ->with(['kelas', 'mataPelajaran', 'semester', 'soalEvaluasis'])
                    ->withCount('soalEvaluasis')
                    ->when(isset($baseFilters['kelas_id']), fn (Builder $query): Builder => $query->where('kelas_id', $baseFilters['kelas_id']))
                    ->when(isset($baseFilters['mata_pelajaran_id']), fn (Builder $query): Builder => $query->where('mata_pelajaran_id', $baseFilters['mata_pelajaran_id']))
                    ->latest()
                    ->get();
            }
        }

        $kelasOptions = $assignments
            ->map(fn (GuruKelasMapel $assignment) => $assignment->kelas)
            ->filter()
            ->unique('id')
            ->sortBy('nama_kelas')
            ->values();
        $subjectAssignments = isset($filters['kelas_id'])
            ? $assignments->where('kelas_id', (int) $filters['kelas_id'])
            : $assignments;
        $subjectOptions = $subjectAssignments
            ->map(fn (GuruKelasMapel $assignment) => $assignment->mataPelajaran)
            ->filter()
            ->unique('id')
            ->sortBy('nama_mapel')
            ->values();

        return view('guru.konten-mengajar', [
            'tab' => $tab,
            'guruProfile' => $guruProfile,
            'assignments' => $assignments,
            'kelasOptions' => $kelasOptions,
            'subjectOptions' => $subjectOptions,
            'semesterOptions' => Semester::query()->with('tahunAkademik')->orderByDesc('tanggal_mulai')->get(),
            'selectedKelasId' => $filters['kelas_id'] ?? '',
            'selectedMataPelajaranId' => $filters['mata_pelajaran_id'] ?? '',
            'selectedTaskId' => $selectedTaskId ?? '',
            'materials' => $materials,
            'individualTasks' => $individualTasks,
            'groupTasks' => $groupTasks,
            'evaluations' => $evaluations,
            'taskOptions' => $taskOptions,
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

    public function storeEvaluasi(Request $request, string $kategori): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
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
        ]);
        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);
        $data['guru_profile_id'] = $guruProfile->getKey();
        $data['kategori'] = $kategori;
        $data['status_publikasi'] ??= 'terbit';
        Evaluasi::query()->create($data);

        return $this->redirectToTab($request, $kategori, ucfirst($kategori).' berhasil ditambahkan.');
    }

    public function updateEvaluasi(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($evaluasi->guru_profile_id === $guruProfile->getKey(), 404);
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mata_pelajaran_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('semesters', 'id')],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_mulai'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:1440'],
            'status_publikasi' => ['required', Rule::in(['draft', 'terbit'])],
        ]);
        $this->assertAssignedClassSubject($guruProfile, (int) $data['kelas_id'], (int) $data['mata_pelajaran_id']);
        $evaluasi->update($data);

        return $this->redirectToTab($request, $evaluasi->kategori, 'Konten evaluasi berhasil diperbarui.');
    }

    public function destroyEvaluasi(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($evaluasi->guru_profile_id === $guruProfile->getKey(), 404);
        $kategori = $evaluasi->kategori;
        $evaluasi->delete();

        return $this->redirectToTab($request, $kategori, 'Konten evaluasi berhasil dihapus.');
    }

    public function storeSoal(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($evaluasi->guru_profile_id === $guruProfile->getKey(), 404);
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'max:10000'],
            'opsi_a' => ['required', 'string', 'max:255'],
            'opsi_b' => ['required', 'string', 'max:255'],
            'opsi_c' => ['required', 'string', 'max:255'],
            'opsi_d' => ['required', 'string', 'max:255'],
            'kunci_jawaban' => ['required', Rule::in(['A', 'B', 'C', 'D'])],
            'bobot_nilai' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        $evaluasi->soalEvaluasis()->create($data);

        return $this->redirectToTab($request, $evaluasi->kategori, 'Soal berhasil ditambahkan.');
    }

    public function destroySoal(Request $request, Evaluasi $evaluasi, SoalEvaluasi $soalEvaluasi): RedirectResponse
    {
        $guruProfile = $this->guruProfile($request);
        abort_unless($evaluasi->guru_profile_id === $guruProfile->getKey(), 404);
        $evaluasi->soalEvaluasis()->whereKey($soalEvaluasi->getKey())->firstOrFail()->delete();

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

        return $this->redirectToTab($request, 'cek-tugas', 'Nilai dan umpan balik berhasil disimpan.');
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
