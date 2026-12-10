<?php

namespace Tests\Feature;

use App\Models\TahunAkademik;
use App\Models\User;
use Database\Seeders\AcademicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAkademikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_only_admins_can_open_academic_management(): void
    {
        $this->get(route('admin.akademik'))
            ->assertRedirect(route('login'));

        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->get(route('admin.akademik'))
            ->assertForbidden();
    }

    public function test_admin_sees_academic_year_and_schedule_tabs(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.akademik'))
            ->assertOk()
            ->assertSee('Manajemen Akademik')
            ->assertSee('Tahun Akademik')
            ->assertSee('Jadwal Pelajaran')
            ->assertSee('Tambah Tahun Akademik')
            ->assertSee(route('admin.akademik', ['tab' => 'jadwal-pelajaran']));

        $this->get(route('admin.akademik', ['tab' => 'jadwal-pelajaran']))
            ->assertOk()
            ->assertDontSee('Penyusun Jadwal Pelajaran')
            ->assertDontSee('data-schedule-kelas', false)
            ->assertSee('Belum ada data kelas')
            ->assertDontSee('Jadwal Pelajaran Segera Hadir');
    }

    public function test_active_academic_year_is_listed_before_newer_inactive_years(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => true,
        ]);
        TahunAkademik::query()->create([
            'nama_tahun' => '2027/2028',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akademik'))
            ->assertOk()
            ->assertSeeTextInOrder([
                'Tahun Pelajaran 2026/2027',
                'Tahun Pelajaran 2027/2028',
            ]);
    }

    public function test_first_created_year_and_ganjil_semester_are_activated_automatically(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->post(route('admin.akademik.store'), $this->validAcademicYearData())
            ->assertRedirect(route('admin.akademik', ['tab' => 'tahun-akademik']));

        $tahunAkademik = TahunAkademik::query()->where('nama_tahun', '2027/2028')->firstOrFail();
        $semesterGanjil = $tahunAkademik->semesters()->where('nama', 'Ganjil')->firstOrFail();
        $semesterGenap = $tahunAkademik->semesters()->where('nama', 'Genap')->firstOrFail();

        $this->assertTrue($tahunAkademik->is_active);
        $this->assertTrue($semesterGanjil->is_active);
        $this->assertFalse($semesterGenap->is_active);
        $this->assertDatabaseCount('semesters', 2);
    }

    public function test_new_year_and_its_semesters_remain_inactive_when_an_active_year_exists(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $activeYear = TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => true,
        ]);
        $activeSemester = $activeYear->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akademik'))
            ->assertOk()
            ->assertSee('Tahun 2026/2027 masih aktif');

        $this->post(route('admin.akademik.store'), $this->validAcademicYearData())
            ->assertRedirect(route('admin.akademik', ['tab' => 'tahun-akademik']));

        $newYear = TahunAkademik::query()->where('nama_tahun', '2027/2028')->firstOrFail();

        $this->assertFalse($newYear->is_active);
        $this->assertFalse($newYear->semesters()->where('nama', 'Ganjil')->value('is_active'));
        $this->assertFalse($newYear->semesters()->where('nama', 'Genap')->value('is_active'));
        $this->assertTrue($activeYear->fresh()->is_active);
        $this->assertTrue($activeSemester->fresh()->is_active);
    }

    public function test_new_year_rejects_a_genap_start_before_ganjil_ends(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $data = $this->validAcademicYearData();
        $data['semester_2_tanggal_mulai'] = $data['semester_1_tanggal_selesai'];

        $this->actingAs($admin)
            ->from(route('admin.akademik'))
            ->post(route('admin.akademik.store'), $data)
            ->assertRedirect(route('admin.akademik'))
            ->assertSessionHasErrors([
                'semester_2_tanggal_mulai' => 'Semester Genap harus dimulai setelah Semester Ganjil selesai.',
            ]);

        $this->assertDatabaseCount('tahun_akademiks', 0);
    }

    public function test_activating_a_semester_deactivates_the_previous_year_and_semester(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $activeYear = TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => true,
        ]);
        $previousSemester = $activeYear->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);
        $newYear = TahunAkademik::query()->create([
            'nama_tahun' => '2027/2028',
            'is_active' => false,
        ]);
        $selectedSemester = $newYear->semesters()->create([
            'nama' => 'Genap',
            'tanggal_mulai' => '2028-01-03',
            'tanggal_selesai' => '2028-06-16',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.akademik.semester.activate', $selectedSemester))
            ->assertRedirect(route('admin.akademik', ['tab' => 'tahun-akademik']));

        $this->assertFalse($activeYear->fresh()->is_active);
        $this->assertFalse($previousSemester->fresh()->is_active);
        $this->assertTrue($newYear->fresh()->is_active);
        $this->assertTrue($selectedSemester->fresh()->is_active);
        $this->assertDatabaseCount('semesters', 2);
    }

    public function test_opening_academic_management_activates_the_next_semester_when_its_start_date_arrives(): void
    {
        $this->travelTo('2026-12-09 09:00:00');
        $admin = User::factory()->withRole('admin')->create();
        $tahunAkademik = TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => true,
        ]);
        $semesterGanjil = $tahunAkademik->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2026-07-16',
            'tanggal_selesai' => '2026-12-08',
            'is_active' => true,
        ]);
        $semesterGenap = $tahunAkademik->semesters()->create([
            'nama' => 'Genap',
            'tanggal_mulai' => '2026-12-09',
            'tanggal_selesai' => '2027-07-15',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akademik'))
            ->assertOk()
            ->assertSee('Semester 2 (Genap)');

        $this->assertFalse($semesterGanjil->fresh()->is_active);
        $this->assertTrue($semesterGenap->fresh()->is_active);
        $this->assertTrue($tahunAkademik->fresh()->is_active);
    }

    public function test_admin_can_update_semester_dates_and_invalid_ranges_are_rejected(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $tahunAkademik = TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => false,
        ]);
        $semester = $tahunAkademik->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.akademik.semester.dates', $semester), [
                'tanggal_mulai' => '2026-07-20',
                'tanggal_selesai' => '2026-12-20',
            ])
            ->assertRedirect(route('admin.akademik', ['tab' => 'tahun-akademik']));

        $updatedSemester = $semester->fresh();
        $this->assertSame('2026-07-20', $updatedSemester->tanggal_mulai->toDateString());
        $this->assertSame('2026-12-20', $updatedSemester->tanggal_selesai->toDateString());

        $this->from(route('admin.akademik'))
            ->patch(route('admin.akademik.semester.dates', $semester), [
                'tanggal_mulai' => '2026-12-21',
                'tanggal_selesai' => '2026-12-20',
                'semester_id' => $semester->getKey(),
            ])
            ->assertRedirect(route('admin.akademik'))
            ->assertSessionHasErrors([
                'tanggal_selesai' => 'Tanggal selesai harus setelah tanggal mulai.',
            ]);
    }

    public function test_active_year_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $tahunAkademik = TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => true,
        ]);
        $semester = $tahunAkademik->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.akademik'))
            ->delete(route('admin.akademik.destroy', $tahunAkademik))
            ->assertRedirect(route('admin.akademik'))
            ->assertSessionHasErrors([
                'tahun_akademik' => 'Tahun akademik yang sedang aktif tidak dapat dihapus. Aktifkan tahun akademik lain terlebih dahulu.',
            ]);

        $this->assertModelExists($tahunAkademik->fresh());
        $this->assertModelExists($semester->fresh());
    }

    public function test_deleting_inactive_year_cascades_to_its_semesters(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $tahunAkademik = TahunAkademik::query()->create([
            'nama_tahun' => '2027/2028',
            'is_active' => false,
        ]);
        $semester = $tahunAkademik->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2027-07-12',
            'tanggal_selesai' => '2027-12-17',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.akademik.destroy', $tahunAkademik))
            ->assertRedirect(route('admin.akademik', ['tab' => 'tahun-akademik']));

        $this->assertModelMissing($tahunAkademik);
        $this->assertModelMissing($semester);
    }

    public function test_academic_seeder_creates_the_active_year_and_semesters_idempotently(): void
    {
        $this->seed(AcademicSeeder::class);
        $this->seed(AcademicSeeder::class);

        $tahunAkademik = TahunAkademik::query()->where('nama_tahun', '2026/2027')->firstOrFail();

        $this->assertTrue($tahunAkademik->is_active);
        $this->assertDatabaseHas('semesters', [
            'tahun_akademik_id' => $tahunAkademik->getKey(),
            'nama' => 'Ganjil',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('semesters', [
            'tahun_akademik_id' => $tahunAkademik->getKey(),
            'nama' => 'Genap',
            'is_active' => false,
        ]);
        $this->assertDatabaseCount('tahun_akademiks', 1);
        $this->assertDatabaseCount('semesters', 2);
    }

    /**
     * @return array<string, string>
     */
    private function validAcademicYearData(): array
    {
        return [
            'nama_tahun' => '2027/2028',
            'semester_1_tanggal_mulai' => '2027-07-12',
            'semester_1_tanggal_selesai' => '2027-12-17',
            'semester_2_tanggal_mulai' => '2028-01-03',
            'semester_2_tanggal_selesai' => '2028-06-16',
        ];
    }
}
