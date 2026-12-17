<?php

namespace App\Http\Controllers;

use App\Models\ChatGrup;
use App\Models\GuruKelasMapel;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\PengumpulanTugas;
use App\Models\TugasPelajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuruDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $guruProfile = $user->guruProfile;
        $classIds = collect();
        $activeTaskCount = 0;
        $pendingGradingCount = 0;
        $recentSubmissions = collect();
        $latestTask = null;
        $todaySchedule = null;

        if ($guruProfile !== null) {
            $classIds = GuruKelasMapel::query()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->pluck('kelas_id')
                ->merge(Kelas::query()
                    ->where('wali_kelas_id', $guruProfile->getKey())
                    ->pluck('id'))
                ->unique();

            $activeTaskCount = TugasPelajaran::query()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->where('tenggat_waktu', '>=', now())
                ->count();

            $pendingGradingQuery = PengumpulanTugas::query()
                ->whereIn('status', ['dikumpulkan', 'menunggu'])
                ->whereNull('nilai')
                ->whereHas('tugasPelajaran', fn (Builder $query): Builder => $query
                    ->where('guru_profile_id', $guruProfile->getKey()));
            $pendingGradingCount = $pendingGradingQuery->count();

            $recentSubmissions = PengumpulanTugas::query()
                ->whereNotNull('waktu_kumpul')
                ->whereHas('tugasPelajaran', fn (Builder $query): Builder => $query
                    ->where('guru_profile_id', $guruProfile->getKey()))
                ->with([
                    'siswaProfile.user',
                    'tugasPelajaran.kelas',
                    'tugasPelajaran.mataPelajaran',
                ])
                ->orderByDesc('waktu_kumpul')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            $latestTask = TugasPelajaran::query()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->with(['kelas', 'mataPelajaran'])
                ->latest('created_at')
                ->first();

            $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
            $todaySchedule = JadwalPelajaran::query()
                ->where('guru_profile_id', $guruProfile->getKey())
                ->where('hari', $dayNames[now(config('app.local_timezone'))->dayOfWeekIso])
                ->with(['kelas', 'mataPelajaran'])
                ->orderBy('jam_mulai')
                ->first();
        }

        $activeChatCount = ChatGrup::query()
            ->whereHas('anggota', fn (Builder $query): Builder => $query->where('user_id', $user->getKey()))
            ->count();

        return view('guru.dashboard', [
            'totalClassCount' => $classIds->count(),
            'activeTaskCount' => $activeTaskCount,
            'pendingGradingCount' => $pendingGradingCount,
            'activeChatCount' => $activeChatCount,
            'recentSubmissions' => $recentSubmissions,
            'latestTask' => $latestTask,
            'todaySchedule' => $todaySchedule,
        ]);
    }
}
