<?php

namespace App\Http\Controllers;

use App\Models\ChatGrup;
use App\Models\JadwalPelajaran;
use App\Models\PengumpulanTugas;
use App\Models\Semester;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiswaDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $studentProfile = $user->siswaProfile;
        $activeSemesterId = Semester::query()->where('is_active', true)->value('id');
        $tasks = collect();

        if ($studentProfile?->kelas_id !== null) {
            $tasks = TugasPelajaran::query()
                ->where('kelas_id', $studentProfile->kelas_id)
                ->where('tenggat_waktu', '>=', now())
                ->when($activeSemesterId !== null, fn (Builder $query): Builder => $query
                    ->where(fn (Builder $semesterQuery): Builder => $semesterQuery
                        ->whereNull('semester_id')
                        ->orWhere('semester_id', $activeSemesterId)))
                ->with('mataPelajaran')
                ->orderBy('tenggat_waktu')
                ->orderBy('id')
                ->get();
        }

        $pinnedTasks = collect();
        if ($studentProfile?->kelas_id !== null) {
            $pinnedTasks = $user->pinnedTasks()
                ->where('tugas_pelajarans.kelas_id', $studentProfile->kelas_id)
                ->when($activeSemesterId !== null, fn (Builder $query): Builder => $query
                    ->where(fn (Builder $semesterQuery): Builder => $semesterQuery
                        ->whereNull('tugas_pelajarans.semester_id')
                        ->orWhere('tugas_pelajarans.semester_id', $activeSemesterId)))
                ->with(['mataPelajaran', 'guruProfile.user'])
                ->orderBy('tugas_pelajarans.tenggat_waktu')
                ->orderBy('tugas_pelajarans.id')
                ->limit(User::MAX_PINNED_TASKS)
                ->get();
        }

        $submittedTaskIds = collect();

        if ($studentProfile !== null && $tasks->isNotEmpty()) {
            $submittedTaskIds = PengumpulanTugas::query()
                ->whereIn('tugas_pelajaran_id', $tasks->modelKeys())
                ->where(function (Builder $query) use ($studentProfile): void {
                    $query->where('siswa_profile_id', $studentProfile->getKey())
                        ->orWhereHas('anggota', fn (Builder $memberQuery): Builder => $memberQuery
                            ->where('siswa_profile_id', $studentProfile->getKey()));
                })
                ->pluck('tugas_pelajaran_id')
                ->map(fn ($taskId): int => (int) $taskId)
                ->unique()
                ->values();
        }

        $unsubmittedTasks = $tasks
            ->whereNotIn('id', $submittedTaskIds->all())
            ->values();
        $discussionGroupCount = ChatGrup::query()
            ->whereHas('anggota', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
            ->count();
        $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $todayScheduleCount = $studentProfile?->kelas_id !== null
            ? JadwalPelajaran::query()
                ->where('kelas_id', $studentProfile->kelas_id)
                ->where('hari', $dayNames[now(config('app.local_timezone'))->dayOfWeekIso])
                ->count()
            : 0;

        return view('siswa.dashboard', [
            'nextTask' => $unsubmittedTasks->first(),
            'pinnedTasks' => $pinnedTasks,
            'totalActiveTasks' => $tasks->count(),
            'unsubmittedTaskCount' => $unsubmittedTasks->count(),
            'submittedTaskCount' => $submittedTaskIds->count(),
            'discussionGroupCount' => $discussionGroupCount,
            'todayScheduleCount' => $todayScheduleCount,
        ]);
    }
}
