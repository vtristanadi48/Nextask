<?php

namespace Tests\Feature;

use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAdministrasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_only_admins_can_open_administrasi_and_class_details(): void
    {
        $this->get(route('admin.administrasi'))
            ->assertRedirect(route('login'));

        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
        ]);
        $this->get(route('admin.administrasi.kelas.show', $kelas))
            ->assertRedirect(route('login'));

        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->get(route('admin.administrasi'))
            ->assertForbidden();

        $this->get(route('admin.administrasi.kelas.show', $kelas))
            ->assertForbidden();
    }

    public function test_admin_can_open_class_details_with_safe_empty_relations(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $jurusan = $this->createJurusan();
        $teacherProfile = $this->createTeacher('Guru PAI', '198501012010011001');
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'PAI',
            'nama_mapel' => 'Pendidikan Agama Islam',
        ]);
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $teacherProfile->getKey(),
        ]);
        $student = User::factory()->withRole('siswa')->create(['name' => 'Siswa Aktif']);
        $student->siswaProfile()->create([
            'nisn' => '0012345678',
            'kelas_id' => $kelas->getKey(),
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        User::factory()->withRole('siswa')->create(['name' => 'Siswa Belum Ditempatkan'])
            ->siswaProfile()->create(['nisn' => '0012345679']);
        Kelas::query()->create([
            'nama_kelas' => 'XI Belum Diatur',
            'tingkat' => 'XI',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.administrasi.kelas.show', $kelas))
            ->assertOk()
            ->assertSee('Detail Kelas')
            ->assertSee('Kembali ke Daftar Kelas')
            ->assertSee('X RPL 1')
            ->assertSee('Rekayasa Perangkat Lunak')
            ->assertSee('Guru PAI')
            ->assertSee('Pendidikan Agama Islam')
            ->assertSee('Siswa Aktif')
            ->assertSee('Siswa Belum Ditempatkan')
            ->assertSee('Informasi Pengajaran')
            ->assertDontSee('<dt class="text-sm font-semibold text-slate-600">Wali Kelas</dt>', false)
            ->assertSee('Pengajaran')
            ->assertDontSee('name="search"', false)
            ->assertSee('class="dashboard-sidebar-link is-active"', false);
    }

    public function test_admin_can_filter_classes_by_jurusan(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $jurusan = $this->createJurusan();
        $otherJurusan = Jurusan::query()->create([
            'kode_jurusan' => 'TKJ',
            'nama_jurusan' => 'Teknik Komputer dan Jaringan',
        ]);
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
        Kelas::query()->create([
            'nama_kelas' => 'X TKJ 1',
            'tingkat' => 'X',
            'jurusan_id' => $otherJurusan->getKey(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.administrasi', ['jurusan_id' => $jurusan->getKey()]))
            ->assertOk()
            ->assertSee('X RPL 1')
            ->assertDontSee('X TKJ 1')
            ->assertSee('name="jurusan_id"', false)
            ->assertSee('value="'.$jurusan->getKey().'" selected', false)
            ->assertSee('href="'.str_replace('&', '&amp;', route('admin.administrasi.kelas.show', [
                'kelas' => $kelas,
                'jurusan_id' => $jurusan->getKey(),
            ])).'"', false)
            ->assertDontSee('Siswa di Kelas');
    }

    public function test_unknown_class_detail_returns_not_found(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.administrasi.kelas.show', 999))
            ->assertNotFound();
    }

    public function test_admin_cannot_filter_classes_by_an_unknown_jurusan(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.administrasi'))
            ->get(route('admin.administrasi', ['jurusan_id' => 999]))
            ->assertRedirect(route('admin.administrasi'))
            ->assertSessionHasErrors('jurusan_id');
    }

    public function test_class_students_and_subject_assignments_are_paginated_ten_per_page(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $teacherProfile = $this->createTeacher('Guru Wali', '198501012010011001');
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'wali_kelas_id' => $teacherProfile->getKey(),
        ]);

        foreach (range(1, 12) as $index) {
            $student = User::factory()->withRole('siswa')->create([
                'name' => 'Siswa '.$index,
            ]);
            $student->siswaProfile()->create([
                'nisn' => sprintf('%010d', $index),
                'kelas_id' => $kelas->getKey(),
            ]);

            $subject = MataPelajaran::query()->create([
                'kode_mapel' => 'MAP'.sprintf('%02d', $index),
                'nama_mapel' => 'Mata Pelajaran '.sprintf('%02d', $index),
            ]);
            GuruKelasMapel::query()->create([
                'guru_profile_id' => $teacherProfile->getKey(),
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.administrasi.kelas.show', $kelas))
            ->assertOk()
            ->assertSee('Menampilkan 1–10 dari 12')
            ->assertSee('Siswa 10')
            ->assertDontSee('Siswa 11')
            ->assertSee('Mata Pelajaran 10')
            ->assertSee('data-assigned-subject="Mata Pelajaran 10"', false)
            ->assertDontSee('data-assigned-subject="Mata Pelajaran 11"', false)
            ->assertSee('siswa_page=2', false)
            ->assertSee('mapel_page=2', false)
            ->assertSee('Wali kelas:')
            ->assertSee('Guru Wali');

        $this->get(route('admin.administrasi.kelas.show', [
            'kelas' => $kelas,
            'siswa_page' => 2,
            'mapel_page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Menampilkan 11–12 dari 12')
            ->assertSee('Siswa 11')
            ->assertSee('Siswa 12')
            ->assertSee('data-assigned-subject="Mata Pelajaran 11"', false)
            ->assertSee('data-assigned-subject="Mata Pelajaran 12"', false);
    }

    public function test_class_jurusan_is_read_only_in_administrasi_and_remains_editable_in_master_data(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $jurusan = $this->createJurusan();
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.administrasi.kelas.show', $kelas))
            ->assertOk()
            ->assertSee('X RPL 1')
            ->assertSee('Rekayasa Perangkat Lunak')
            ->assertSee('Lihat dan kelola siswa, wali kelas, serta mata pelajaran')
            ->assertDontSee('Simpan Jurusan');

        $this->patch('/admin/administrasi/'.$kelas->getKey().'/jurusan', [
            'jurusan_id' => '',
        ])->assertNotFound();

        $this->get(route('admin.master-data', ['tab' => 'kelas']))
            ->assertOk()
            ->assertSee('name="jurusan_id"', false);
        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->getKey(),
            'jurusan_id' => $jurusan->getKey(),
        ]);
    }

    public function test_admin_can_assign_multiple_unplaced_students_and_remove_one_without_deleting_accounts(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
        ]);
        $firstStudent = User::factory()->withRole('siswa')->create(['name' => 'Siswa Pertama']);
        $firstProfile = $firstStudent->siswaProfile()->create(['nisn' => '0012345678']);
        $secondStudent = User::factory()->withRole('siswa')->create(['name' => 'Siswa Kedua']);
        $secondProfile = $secondStudent->siswaProfile()->create(['nisn' => '0012345679']);

        $this->actingAs($admin)
            ->post(route('admin.administrasi.siswa.assign', $kelas), [
                'siswa_profile_ids' => [$firstProfile->getKey(), $secondProfile->getKey()],
            ])
            ->assertRedirect(route('admin.administrasi.kelas.show', $kelas));

        $this->assertDatabaseHas('siswa_profiles', [
            'id' => $firstProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
        ]);
        $this->assertDatabaseHas('siswa_profiles', [
            'id' => $secondProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
        ]);

        $this->delete(route('admin.administrasi.siswa.remove', [$kelas, $firstProfile]))
            ->assertRedirect(route('admin.administrasi.kelas.show', $kelas));

        $this->assertDatabaseHas('siswa_profiles', [
            'id' => $firstProfile->getKey(),
            'kelas_id' => null,
        ]);
        $this->assertModelExists($firstStudent);
    }

    public function test_assigning_a_student_who_is_already_in_a_class_is_rejected_without_moving_them(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $firstClass = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
        ]);
        $secondClass = Kelas::query()->create([
            'nama_kelas' => 'X RPL 2',
            'tingkat' => 'X',
        ]);
        $student = User::factory()->withRole('siswa')->create();
        $profile = $student->siswaProfile()->create([
            'nisn' => '0012345678',
            'kelas_id' => $firstClass->getKey(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.administrasi.kelas.show', $secondClass))
            ->post(route('admin.administrasi.siswa.assign', $secondClass), [
                'siswa_profile_ids' => [$profile->getKey()],
            ])
            ->assertRedirect(route('admin.administrasi.kelas.show', $secondClass))
            ->assertSessionHasErrors('siswa_profile_ids');

        $this->assertDatabaseHas('siswa_profiles', [
            'id' => $profile->getKey(),
            'kelas_id' => $firstClass->getKey(),
        ]);
    }

    public function test_admin_can_assign_subject_teachers_and_invalid_assignments_are_rejected(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
        ]);
        $firstTeacher = $this->createTeacher('Guru PAI Satu', '198501012010011001');
        $secondTeacher = $this->createTeacher('Guru PAI Dua', '198501012010011002');
        $unqualifiedTeacher = $this->createTeacher('Guru Lain', '198501012010011003');
        $pai = MataPelajaran::query()->create([
            'kode_mapel' => 'PAI',
            'nama_mapel' => 'Pendidikan Agama Islam',
        ]);
        $math = MataPelajaran::query()->create([
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
        ]);
        MataPelajaran::query()->create([
            'kode_mapel' => 'SEJ',
            'nama_mapel' => 'Sejarah',
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $firstTeacher->getKey(),
            'mata_pelajaran_id' => $pai->getKey(),
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $firstTeacher->getKey(),
            'mata_pelajaran_id' => $math->getKey(),
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $secondTeacher->getKey(),
            'mata_pelajaran_id' => $pai->getKey(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.administrasi.kelas.show', $kelas))
            ->assertOk()
            ->assertSee('Belum ada pengaturan mapel untuk guru; daftar guru umum ditampilkan.')
            ->assertSee('Guru PAI Satu')
            ->assertSee('Guru PAI Dua')
            ->assertSee('Guru Lain')
            ->assertSee('type="radio"', false)
            ->assertSee('name="guru_profile_ids['.$math->getKey().']"', false)
            ->assertSee('value="'.$firstTeacher->getKey().'"', false)
            ->assertSee('data-teacher-choice', false)
            ->assertSee('checked', false);

        $this->post(route('admin.administrasi.mapel.sync', $kelas), [
            'mata_pelajaran_ids' => [$pai->getKey(), $math->getKey()],
            'guru_profile_ids' => [
                $pai->getKey() => $secondTeacher->getKey(),
                $math->getKey() => $firstTeacher->getKey(),
            ],
        ])->assertRedirect(route('admin.administrasi.kelas.show', $kelas));

        $this->assertDatabaseHas('guru_kelas_mapels', [
            'kelas_id' => $kelas->getKey(),
            'guru_profile_id' => $secondTeacher->getKey(),
            'mata_pelajaran_id' => $pai->getKey(),
        ]);
        $this->assertDatabaseHas('guru_kelas_mapels', [
            'kelas_id' => $kelas->getKey(),
            'guru_profile_id' => $firstTeacher->getKey(),
            'mata_pelajaran_id' => $math->getKey(),
        ]);

        $this->from(route('admin.administrasi.kelas.show', $kelas))
            ->post(route('admin.administrasi.mapel.sync', $kelas), [
                'mata_pelajaran_ids' => [$pai->getKey()],
                'guru_profile_ids' => [
                    $pai->getKey() => $unqualifiedTeacher->getKey(),
                ],
            ])
            ->assertRedirect(route('admin.administrasi.kelas.show', $kelas))
            ->assertSessionHasErrors('guru_profile_ids.'.$pai->getKey());

        $this->assertDatabaseHas('guru_kelas_mapels', [
            'kelas_id' => $kelas->getKey(),
            'guru_profile_id' => $secondTeacher->getKey(),
            'mata_pelajaran_id' => $pai->getKey(),
        ]);
    }

    private function createJurusan(): Jurusan
    {
        return Jurusan::query()->create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
    }

    private function createTeacher(string $name, string $nip): GuruProfile
    {
        $teacher = User::factory()->withRole('guru')->create(['name' => $name]);

        return $teacher->guruProfile()->create(['nip' => $nip]);
    }
}
