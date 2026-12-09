<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Semester;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        Semester::activateNextIfCurrentPeriodEnded();

        $roleCounts = Role::query()
            ->whereIn('name', ['siswa', 'guru'])
            ->withCount('users')
            ->pluck('users_count', 'name');
        $activeTahunAkademik = TahunAkademik::query()
            ->where('is_active', true)
            ->with(['semesters' => fn ($query) => $query->where('is_active', true)])
            ->first();

        return view('admin.dashboard', [
            'totalStudents' => $roleCounts->get('siswa', 0),
            'totalTeachers' => $roleCounts->get('guru', 0),
            'totalClasses' => Schema::hasTable('kelas') ? DB::table('kelas')->count() : 0,
            'totalUsers' => User::query()->count(),
            'activeTahunAkademik' => $activeTahunAkademik,
            'activeSemester' => $activeTahunAkademik?->semesters->first(),
            'recentUsers' => User::query()
                ->with('role')
                ->latest()
                ->take(5)
                ->get(),
        ]);
    }
}
