<?php

namespace App\Http\Controllers;

use App\Models\Semester;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAkademikController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'string', Rule::in(['tahun-akademik', 'jadwal-pelajaran'])],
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

        return view('admin.akademik', [
            'tab' => $filters['tab'] ?? 'tahun-akademik',
            'tahunAkademiks' => $tahunAkademiks,
            'activeTahunAkademik' => $activeTahunAkademik,
            'activeSemester' => $activeSemester,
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
}
