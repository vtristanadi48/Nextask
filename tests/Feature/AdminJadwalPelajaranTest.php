<?php

namespace Tests\Feature;

use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\JadwalPelajaran;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengaturanJadwal;
use App\Models\Semester;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminJadwalPelajaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_open_schedule_editor_for_a_class_without_assignments(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $otherKelas = $this->createClass('X RPL 2');

        $this->actingAs($admin)
            ->get(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertOk()
            ->assertDontSee('Penyusun Jadwal Pelajaran')
            ->assertDontSee('data-class-filter', false)
            ->assertDontSee('data-schedule-kelas', false)
            ->assertSee('data-class-tabs', false)
            ->assertSee('data-class-tab-scroll="-1"', false)
            ->assertSee('data-class-tab-scroll="1"', false)
            ->assertSee('kelas_id='.$kelas->getKey(), false)
            ->assertSee('kelas_id='.$otherKelas->getKey(), false)
            ->assertSee('data-apply-break-column="1"', false)
            ->assertSee('Jeda semua hari')
            ->assertSee('misalnya 07:10')
            ->assertSee(route('admin.akademik.jadwal.reset'), false)
            ->assertSee('Reset seluruh jadwal yang sudah tersimpan', false)
            ->assertDontSee('Administrasi kelas')
            ->assertSee('Belum ada mapel dan guru untuk kelas ini.')
            ->assertSee('+ Pilih isi slot')
            ->assertSee('Istirahat')
            ->assertSee('Upacara')
            ->assertSee('08:15')
            ->assertSee('Terapkan ke Semua Kelas')
            ->assertSee('tanpa menyalin atau menghapus mata pelajaran dan kegiatan')
            ->assertSee('Buka Administrasi Kelas');
    }

    public function test_admin_palette_renders_assigned_mapels_and_scheduled_slots(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $assignment = $this->createAssignment($kelas);
        $assignment->load(['mataPelajaran', 'guruProfile.user']);
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $assignment->mata_pelajaran_id,
            'guru_profile_id' => $assignment->guru_profile_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertOk()
            ->assertSee('data-class-tabs', false)
            ->assertSee($assignment->mataPelajaran->nama_mapel)
            ->assertSee($assignment->guruProfile->user->name)
            ->assertSee('data-item-count>1', false)
            ->assertSee('sesi terpasang')
            ->assertSee('data-palette-scroll-area', false)
            ->assertSee('Mata Pelajaran')
            ->assertSee('Kegiatan Lain')
            ->assertSee('Istirahat')
            ->assertSee('Upacara')
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-session-header', false)
            ->assertSee('data-edit-session-duration', false)
            ->assertSee(route('admin.akademik.jadwal.print', $kelas));
    }

    public function test_admin_palette_deduplicates_same_teacher_subject_pair_from_class_and_global_assignments(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $classAssignment = $this->createAssignment($kelas);
        $globalAssignment = GuruKelasMapel::query()->create([
            'guru_profile_id' => $classAssignment->guru_profile_id,
            'kelas_id' => null,
            'mata_pelajaran_id' => $classAssignment->mata_pelajaran_id,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertOk();

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'data-item-id="mapel:'.$classAssignment->getKey().'"'));
        $this->assertSame(0, substr_count($html, 'data-item-id="mapel:'.$globalAssignment->getKey().'"'));
    }

    public function test_admin_palette_does_not_show_global_assignments_for_a_class_without_mapel_assignments(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $globalAssignment = $this->createAssignment();

        $response = $this->actingAs($admin)
            ->get(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Belum ada mapel dan guru untuk kelas ini.');

        $this->assertSame(
            0,
            substr_count($response->getContent(), 'data-item-id="mapel:'.$globalAssignment->getKey().'"'),
        );
    }

    public function test_admin_can_print_a_class_with_no_schedule_entries(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelas->getKey(),
            'jam_mulai' => '07:10:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 2,
            'hari_aktif' => ['Senin'],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akademik.jadwal.print', $kelas))
            ->assertOk()
            ->assertSee('Jadwal: X RPL 1')
            ->assertSee('07:10 - 07:55')
            ->assertSee('Belum ada mapel terjadwal.')
            ->assertSee('Jam pelajaran/pekan')
            ->assertSee('>0</td>', false);
    }

    public function test_admin_can_reset_a_saved_class_schedule_without_resetting_other_classes_or_time_settings(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $otherKelas = $this->createClass('X RPL 2');

        PengaturanJadwal::query()->create([
            'kelas_id' => $kelas->getKey(),
            'jam_mulai' => '08:00:00',
            'durasi_menit' => 60,
            'jumlah_sesi' => 6,
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $otherKelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.reset'), [
                'kelas_id' => $kelas->getKey(),
            ])
            ->assertRedirect(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'jurusan_id' => $kelas->jurusan_id,
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertSessionHas('status', 'Seluruh jadwal kelas berhasil direset.');

        $this->assertDatabaseMissing('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $otherKelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
        ]);
        $this->assertDatabaseHas('pengaturan_jadwals', [
            'kelas_id' => $kelas->getKey(),
            'jam_mulai' => '08:00:00',
            'durasi_menit' => 60,
            'jumlah_sesi' => 6,
        ]);
    }

    public function test_schedule_grid_reuses_palette_colors_when_class_has_many_subject_assignments(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();

        for ($index = 0; $index < 16; $index++) {
            $assignment = $this->createAssignment($kelas);
        }

        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $assignment->mata_pelajaran_id,
            'guru_profile_id' => $assignment->guru_profile_id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertOk()
            ->assertSee($assignment->mataPelajaran->nama_mapel)
            ->assertSee('border-amber-200 bg-amber-50', false);
    }

    public function test_admin_can_save_class_schedule_settings_and_recalculate_session_times(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '08:00',
                'durasi_menit' => 60,
                'jumlah_sesi' => 6,
                'durasi_per_sesi' => [3 => 40, 4 => 60],
                'hari_aktif' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
            ])
            ->assertRedirect(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'jurusan_id' => $kelas->jurusan_id,
                'kelas_id' => $kelas->getKey(),
            ]));

        $settings = PengaturanJadwal::query()->where('kelas_id', $kelas->getKey())->firstOrFail();
        $this->assertSame('08:00:00', $settings->jam_mulai);
        $this->assertSame(60, $settings->durasi_menit);
        $this->assertSame(6, $settings->jumlah_sesi);
        $this->assertSame([3 => 40, 4 => 60], $settings->durasi_per_sesi);
        $this->assertSame(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], $settings->hari_aktif);
        $this->assertSame('10:40', $settings->rentangSesi()[3]['selesai']);
        $this->assertSame('11:40', $settings->rentangSesi()[4]['selesai']);
        $this->assertSame('13:40', $settings->rentangSesi()[6]['selesai']);
    }

    public function test_admin_can_apply_time_settings_to_all_classes_without_changing_schedule_contents(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $semester = $this->createActiveSemester();
        $sourceClass = $this->createClass('X RPL 1');
        $otherClass = $this->createClass('X RPL 2');
        $classWithoutSettings = $this->createClass('X RPL 3');
        $sourceAssignment = $this->createAssignment($sourceClass);
        $otherAssignment = $this->createAssignment($otherClass);

        PengaturanJadwal::query()->create([
            'kelas_id' => $sourceClass->getKey(),
            'jam_mulai' => '08:00:00',
            'durasi_menit' => 50,
            'jumlah_sesi' => 4,
            'hari_aktif' => ['Senin'],
            'sesi_terakhir_per_hari' => ['Senin' => 4],
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'jam_mulai' => '09:00:00',
            'durasi_menit' => 60,
            'jumlah_sesi' => 5,
            'hari_aktif' => ['Senin', 'Selasa'],
            'sesi_terakhir_per_hari' => ['Senin' => 5, 'Selasa' => 4],
        ]);

        $sourceSchedule = JadwalPelajaran::query()->create([
            'kelas_id' => $sourceClass->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '08:50:00',
            'mata_pelajaran_id' => $sourceAssignment->mata_pelajaran_id,
            'guru_profile_id' => $sourceAssignment->guru_profile_id,
        ]);
        $otherSchedule = JadwalPelajaran::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Selasa',
            'sesi_ke' => 2,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'mata_pelajaran_id' => $otherAssignment->mata_pelajaran_id,
            'guru_profile_id' => $otherAssignment->guru_profile_id,
        ]);
        $activitySchedule = JadwalPelajaran::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Rabu',
            'sesi_ke' => 3,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'jam_mulai' => '11:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $sourceClass->getKey(),
            ]))
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $sourceClass->getKey(),
                'jam_mulai' => '07:10',
                'durasi_menit' => 45,
                'jumlah_sesi' => 3,
                'durasi_per_sesi' => [2 => 30],
                'sesi_terakhir_per_hari' => ['Senin' => 3, 'Selasa' => 3, 'Rabu' => 3],
                'hari_aktif' => ['Senin', 'Selasa', 'Rabu'],
                'apply_to_all' => '1',
            ])
            ->assertRedirect(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'jurusan_id' => $sourceClass->jurusan_id,
                'kelas_id' => $sourceClass->getKey(),
            ]))
            ->assertSessionHas(
                'status',
                'Pengaturan waktu berhasil diterapkan ke semua kelas tanpa mengubah isi jadwal.',
            );

        foreach ([$sourceClass, $otherClass, $classWithoutSettings] as $kelas) {
            $settings = PengaturanJadwal::query()->where('kelas_id', $kelas->getKey())->firstOrFail();

            $this->assertSame('07:10:00', $settings->jam_mulai);
            $this->assertSame(45, $settings->durasi_menit);
            $this->assertSame(3, $settings->jumlah_sesi);
            $this->assertSame(['Senin', 'Selasa', 'Rabu'], $settings->hari_aktif);
            $this->assertSame([2 => 30], $settings->durasi_per_sesi);
            $this->assertSame(['Senin' => 3, 'Selasa' => 3, 'Rabu' => 3], $settings->sesi_terakhir_per_hari);
        }

        $this->assertDatabaseHas('jadwal_pelajarans', [
            'id' => $sourceSchedule->getKey(),
            'kelas_id' => $sourceClass->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'mata_pelajaran_id' => $sourceAssignment->mata_pelajaran_id,
            'guru_profile_id' => $sourceAssignment->guru_profile_id,
            'jam_mulai' => '07:10:00',
            'jam_selesai' => '07:55:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'id' => $otherSchedule->getKey(),
            'kelas_id' => $otherClass->getKey(),
            'hari' => 'Selasa',
            'sesi_ke' => 2,
            'mata_pelajaran_id' => $otherAssignment->mata_pelajaran_id,
            'guru_profile_id' => $otherAssignment->guru_profile_id,
            'jam_mulai' => '07:55:00',
            'jam_selesai' => '08:25:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'id' => $activitySchedule->getKey(),
            'kelas_id' => $otherClass->getKey(),
            'hari' => 'Rabu',
            'sesi_ke' => 3,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'jam_mulai' => '08:25:00',
            'jam_selesai' => '09:10:00',
        ]);
        $this->assertDatabaseCount('jadwal_pelajarans', 3);
    }

    public function test_admin_cannot_apply_time_settings_to_all_classes_when_a_saved_slot_would_become_unavailable(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $sourceClass = $this->createClass('X RPL 1');
        $otherClass = $this->createClass('X RPL 2');

        PengaturanJadwal::query()->create([
            'kelas_id' => $sourceClass->getKey(),
            'jam_mulai' => '08:00:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 5,
            'hari_aktif' => ['Senin', 'Sabtu'],
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'jam_mulai' => '09:00:00',
            'durasi_menit' => 60,
            'jumlah_sesi' => 5,
            'hari_aktif' => ['Senin', 'Sabtu'],
        ]);
        $savedSchedule = JadwalPelajaran::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'hari' => 'Sabtu',
            'sesi_ke' => 1,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $sourceClass->getKey(),
            ]))
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $sourceClass->getKey(),
                'jam_mulai' => '07:10',
                'durasi_menit' => 45,
                'jumlah_sesi' => 3,
                'sesi_terakhir_per_hari' => ['Senin' => 3],
                'hari_aktif' => ['Senin'],
                'apply_to_all' => '1',
            ])
            ->assertInvalid([
                'apply_to_all' => 'Penerapan dibatalkan: X RPL 2 memiliki jadwal pada Sabtu sesi ke-1, tetapi hari tersebut tidak aktif pada pengaturan baru.',
            ]);

        $this->assertDatabaseHas('pengaturan_jadwals', [
            'kelas_id' => $sourceClass->getKey(),
            'jam_mulai' => '08:00:00',
        ]);
        $this->assertDatabaseHas('pengaturan_jadwals', [
            'kelas_id' => $otherClass->getKey(),
            'jam_mulai' => '09:00:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'id' => $savedSchedule->getKey(),
            'kelas_id' => $otherClass->getKey(),
            'hari' => 'Sabtu',
            'sesi_ke' => 1,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
        ]);
    }

    public function test_admin_cannot_apply_time_settings_to_all_classes_when_the_shared_times_create_teacher_conflicts(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $semester = $this->createActiveSemester();
        $sourceClass = $this->createClass('X RPL 1');
        $otherClass = $this->createClass('X RPL 2');
        $teacher = User::factory()->withRole('guru')->create();
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $sourceAssignment = $this->createAssignmentForTeacher($sourceClass, $guruProfile, 'Matematika');
        $otherAssignment = $this->createAssignmentForTeacher($otherClass, $guruProfile, 'Bahasa Inggris');

        PengaturanJadwal::query()->create([
            'kelas_id' => $sourceClass->getKey(),
            'jam_mulai' => '07:30:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 1,
            'hari_aktif' => ['Senin'],
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'jam_mulai' => '09:30:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 1,
            'hari_aktif' => ['Senin'],
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $sourceClass->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $sourceAssignment->mata_pelajaran_id,
            'guru_profile_id' => $guruProfile->getKey(),
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $otherClass->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '09:30:00',
            'jam_selesai' => '10:15:00',
            'mata_pelajaran_id' => $otherAssignment->mata_pelajaran_id,
            'guru_profile_id' => $guruProfile->getKey(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $sourceClass->getKey(),
            ]))
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $sourceClass->getKey(),
                'jam_mulai' => '07:10',
                'durasi_menit' => 45,
                'jumlah_sesi' => 1,
                'sesi_terakhir_per_hari' => ['Senin' => 1],
                'hari_aktif' => ['Senin'],
                'apply_to_all' => '1',
            ])
            ->assertInvalid([
                'apply_to_all' => [
                    'Penerapan dibatalkan karena guru akan bentrok antar kelas:',
                    'Guru '.$teacher->name.': Matematika (X RPL 1) dan Bahasa Inggris (X RPL 2) bentrok hari Senin pukul 07:10–07:55.',
                ],
            ]);

        $this->assertDatabaseHas('pengaturan_jadwals', [
            'kelas_id' => $sourceClass->getKey(),
            'jam_mulai' => '07:30:00',
        ]);
        $this->assertDatabaseHas('pengaturan_jadwals', [
            'kelas_id' => $otherClass->getKey(),
            'jam_mulai' => '09:30:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $sourceClass->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $otherClass->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '09:30:00',
            'jam_selesai' => '10:15:00',
        ]);
    }

    public function test_admin_can_set_a_different_last_session_and_dismissal_time_for_each_day(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '07:10',
                'durasi_menit' => 45,
                'jumlah_sesi' => 13,
                'durasi_per_sesi' => [5 => 20, 8 => 50, 9 => 50],
                'sesi_terakhir_per_hari' => ['Senin' => 13, 'Selasa' => 12],
                'hari_aktif' => ['Senin', 'Selasa'],
            ])
            ->assertRedirect(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'jurusan_id' => $kelas->jurusan_id,
                'kelas_id' => $kelas->getKey(),
            ]));

        $settings = PengaturanJadwal::query()->where('kelas_id', $kelas->getKey())->firstOrFail();
        $this->assertSame(13, $settings->jumlah_sesi);
        $this->assertSame(13, $settings->sesiTerakhirUntukHari('Senin'));
        $this->assertSame(12, $settings->sesiTerakhirUntukHari('Selasa'));
        $this->assertSame('16:40', $settings->rentangSesi()[$settings->sesiTerakhirUntukHari('Senin')]['selesai']);
        $this->assertSame('15:55', $settings->rentangSesi()[$settings->sesiTerakhirUntukHari('Selasa')]['selesai']);

        $this->get(route('admin.akademik', [
            'tab' => 'jadwal-pelajaran',
            'kelas_id' => $kelas->getKey(),
        ]))
            ->assertOk()
            ->assertSee('Pulang 16:40')
            ->assertSee('Pulang 15:55')
            ->assertSee('Di luar jadwal')
            ->assertSee('Maksimum Kolom per Hari');
    }

    public function test_admin_cannot_save_a_slot_after_that_days_last_session(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $assignment = $this->createAssignment($kelas);

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '07:10',
                'durasi_menit' => 45,
                'jumlah_sesi' => 13,
                'sesi_terakhir_per_hari' => ['Senin' => 13, 'Selasa' => 12],
                'hari_aktif' => ['Senin', 'Selasa'],
            ])
            ->assertRedirect();

        $this->from(route('admin.akademik', [
            'tab' => 'jadwal-pelajaran',
            'kelas_id' => $kelas->getKey(),
        ]))
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => json_encode([
                    'Selasa' => [13 => 'mapel:'.$assignment->getKey()],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertSessionHasErrors('entries_json');

        $this->assertDatabaseCount('jadwal_pelajarans', 0);
    }

    public function test_admin_can_schedule_breaks_and_school_activities_with_individual_column_durations(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $assignment = $this->createAssignment($kelas);
        $semester = $this->createActiveSemester();

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '07:30',
                'durasi_menit' => 45,
                'jumlah_sesi' => 4,
                'durasi_per_sesi' => [3 => 40, 4 => 60],
                'hari_aktif' => ['Senin'],
            ])
            ->assertRedirect();

        $entries = json_encode([
            'Senin' => [
                '1' => 'mapel:'.$assignment->getKey(),
                '3' => 'activity:istirahat',
                '4' => 'activity:upacara',
            ],
        ], JSON_THROW_ON_ERROR);

        $this->put(route('admin.akademik.jadwal.store'), [
            'kelas_id' => $kelas->getKey(),
            'entries_json' => $entries,
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jenis' => 'mapel',
            'mata_pelajaran_id' => $assignment->mata_pelajaran_id,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 3,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'mata_pelajaran_id' => null,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '09:40:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 4,
            'jenis' => 'upacara',
            'nama_kegiatan' => 'Upacara',
            'jam_mulai' => '09:40:00',
            'jam_selesai' => '10:40:00',
        ]);
    }

    public function test_reordered_columns_keep_their_schedule_items_and_custom_durations(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $firstAssignment = $this->createAssignment($kelas);
        $secondAssignment = $this->createAssignment($kelas);

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '07:30',
                'durasi_menit' => 45,
                'jumlah_sesi' => 3,
                'durasi_per_sesi' => [1 => 40, 3 => 60],
                'hari_aktif' => ['Senin'],
            ])
            ->assertRedirect();

        $entries = json_encode([
            'Senin' => [
                '1' => 'activity:istirahat',
                '2' => 'mapel:'.$firstAssignment->getKey(),
                '3' => 'mapel:'.$secondAssignment->getKey(),
            ],
        ], JSON_THROW_ON_ERROR);

        $this->put(route('admin.akademik.jadwal.store'), [
            'kelas_id' => $kelas->getKey(),
            'entries_json' => $entries,
            'durasi_per_sesi_json' => json_encode(['2' => 40, '3' => 60], JSON_THROW_ON_ERROR),
        ])->assertRedirect();

        $settings = PengaturanJadwal::query()->where('kelas_id', $kelas->getKey())->firstOrFail();
        $this->assertSame([2 => 40, 3 => 60], $settings->durasi_per_sesi);
        $this->assertSame(['07:30', '08:15'], [
            $settings->rentangSesi()[1]['mulai'],
            $settings->rentangSesi()[1]['selesai'],
        ]);
        $this->assertSame(['08:15', '08:55'], [
            $settings->rentangSesi()[2]['mulai'],
            $settings->rentangSesi()[2]['selesai'],
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jenis' => 'istirahat',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 2,
            'mata_pelajaran_id' => $firstAssignment->mata_pelajaran_id,
            'jam_mulai' => '08:15:00',
            'jam_selesai' => '08:55:00',
        ]);
    }

    public function test_admin_can_save_assigned_subjects_with_current_semester_and_calculated_times(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $assignment = $this->createAssignment($kelas);
        $semester = $this->createActiveSemester();
        $entries = json_encode([
            'Senin' => (object) ['1' => $assignment->getKey()],
            'Rabu' => (object) ['3' => $assignment->getKey()],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => $entries,
            ])
            ->assertRedirect(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'jurusan_id' => $kelas->jurusan_id,
                'kelas_id' => $kelas->getKey(),
            ]));

        $this->assertDatabaseCount('jadwal_pelajarans', 2);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $assignment->mata_pelajaran_id,
            'guru_profile_id' => $assignment->guru_profile_id,
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'hari' => 'Rabu',
            'sesi_ke' => 3,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '09:45:00',
        ]);
    }

    public function test_admin_cannot_save_different_subjects_for_the_same_teacher_at_overlapping_times(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelasDkv = $this->createClass('X DKV 1');
        $kelasPplg = $this->createClass('X PPLG 1');
        $teacher = User::factory()->withRole('guru')->create(['name' => 'Rina']);
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $japanese = $this->createAssignmentForTeacher($kelasDkv, $guruProfile, 'Bahasa Jepang');
        $german = $this->createAssignmentForTeacher($kelasPplg, $guruProfile, 'Bahasa Jerman');
        $this->createActiveSemester();
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelasDkv->getKey(),
            'jam_mulai' => '07:10:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 4,
            'hari_aktif' => ['Senin'],
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelasPplg->getKey(),
            'jam_mulai' => '09:30:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 1,
            'hari_aktif' => ['Senin'],
        ]);
        $kelasPplgUrl = route('admin.akademik', [
            'tab' => 'jadwal-pelajaran',
            'kelas_id' => $kelasPplg->getKey(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelasDkv->getKey(),
                'entries_json' => json_encode([
                    'Senin' => [
                        1 => 'mapel:'.$japanese->getKey(),
                        2 => 'mapel:'.$japanese->getKey(),
                        3 => 'mapel:'.$japanese->getKey(),
                        4 => 'mapel:'.$japanese->getKey(),
                    ],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect();

        $this->from($kelasPplgUrl)
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelasPplg->getKey(),
                'entries_json' => json_encode([
                    'Senin' => [1 => 'mapel:'.$german->getKey()],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect($kelasPplgUrl)
            ->assertInvalid([
                'entries_json' => 'Guru Rina: Bahasa Jerman (X PPLG 1) dan Bahasa Jepang (X DKV 1) bentrok hari Senin pukul 09:30–10:10.',
            ]);

        $this->assertDatabaseCount('jadwal_pelajarans', 4);
        $this->assertDatabaseMissing('jadwal_pelajarans', [
            'kelas_id' => $kelasPplg->getKey(),
        ]);
    }

    public function test_admin_can_save_same_teacher_schedules_that_only_touch_at_their_end_time(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelasDkv = $this->createClass('X DKV 1');
        $kelasPplg = $this->createClass('X PPLG 1');
        $teacher = User::factory()->withRole('guru')->create(['name' => 'Rina']);
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $japanese = $this->createAssignmentForTeacher($kelasDkv, $guruProfile, 'Bahasa Jepang');
        $german = $this->createAssignmentForTeacher($kelasPplg, $guruProfile, 'Bahasa Jerman');
        $this->createActiveSemester();
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelasDkv->getKey(),
            'jam_mulai' => '07:10:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 1,
            'hari_aktif' => ['Senin'],
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelasPplg->getKey(),
            'jam_mulai' => '07:55:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 1,
            'hari_aktif' => ['Senin'],
        ]);

        $this->actingAs($admin)
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelasDkv->getKey(),
                'entries_json' => json_encode([
                    'Senin' => [1 => 'mapel:'.$japanese->getKey()],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect();

        $this->put(route('admin.akademik.jadwal.store'), [
            'kelas_id' => $kelasPplg->getKey(),
            'entries_json' => json_encode([
                'Senin' => [1 => 'mapel:'.$german->getKey()],
            ], JSON_THROW_ON_ERROR),
        ])->assertRedirect();

        $this->assertDatabaseCount('jadwal_pelajarans', 2);
    }

    public function test_admin_cannot_change_class_times_to_create_a_teacher_schedule_conflict(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelasDkv = $this->createClass('X DKV 1');
        $kelasPplg = $this->createClass('X PPLG 1');
        $teacher = User::factory()->withRole('guru')->create(['name' => 'Rina']);
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $japanese = $this->createAssignmentForTeacher($kelasDkv, $guruProfile, 'Bahasa Jepang');
        $german = $this->createAssignmentForTeacher($kelasPplg, $guruProfile, 'Bahasa Jerman');
        $this->createActiveSemester();
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelasDkv->getKey(),
            'jam_mulai' => '07:10:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 4,
            'hari_aktif' => ['Senin'],
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelasPplg->getKey(),
            'jam_mulai' => '10:10:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 1,
            'hari_aktif' => ['Senin'],
        ]);

        $this->actingAs($admin)
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelasDkv->getKey(),
                'entries_json' => json_encode([
                    'Senin' => [
                        1 => 'mapel:'.$japanese->getKey(),
                        2 => 'mapel:'.$japanese->getKey(),
                        3 => 'mapel:'.$japanese->getKey(),
                        4 => 'mapel:'.$japanese->getKey(),
                    ],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect();

        $this->put(route('admin.akademik.jadwal.store'), [
            'kelas_id' => $kelasPplg->getKey(),
            'entries_json' => json_encode([
                'Senin' => [1 => 'mapel:'.$german->getKey()],
            ], JSON_THROW_ON_ERROR),
        ])->assertRedirect();

        $this->from(route('admin.akademik', [
            'tab' => 'jadwal-pelajaran',
            'kelas_id' => $kelasPplg->getKey(),
        ]))
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelasPplg->getKey(),
                'jam_mulai' => '09:30',
                'durasi_menit' => 45,
                'jumlah_sesi' => 1,
                'hari_aktif' => ['Senin'],
            ])
            ->assertInvalid([
                'entries_json' => 'Guru Rina: Bahasa Jerman (X PPLG 1) dan Bahasa Jepang (X DKV 1) bentrok hari Senin pukul 09:30–10:10.',
            ]);

        $this->assertDatabaseHas('pengaturan_jadwals', [
            'kelas_id' => $kelasPplg->getKey(),
            'jam_mulai' => '10:10:00',
        ]);
        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelasPplg->getKey(),
            'jam_mulai' => '10:10:00',
            'jam_selesai' => '10:55:00',
        ]);
    }

    public function test_admin_preserves_an_existing_global_assignment_schedule_without_showing_it_in_the_palette(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $globalAssignment = $this->createAssignment();
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $globalAssignment->mata_pelajaran_id,
            'guru_profile_id' => $globalAssignment->guru_profile_id,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->assertOk()
            ->assertSee('data-legacy-schedule-item="true"', false)
            ->assertSee($globalAssignment->mataPelajaran->nama_mapel);

        $this->assertSame(
            0,
            preg_match(
                '/<button\b(?=[^>]*data-palette-item)(?=[^>]*data-item-id="mapel:'.$globalAssignment->getKey().'")[^>]*>/s',
                $response->getContent(),
            ),
        );

        $this->put(route('admin.akademik.jadwal.store'), [
            'kelas_id' => $kelas->getKey(),
            'entries_json' => json_encode([
                'Senin' => [1 => 'mapel:'.$globalAssignment->getKey()],
            ], JSON_THROW_ON_ERROR),
        ])->assertRedirect();

        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'mata_pelajaran_id' => $globalAssignment->mata_pelajaran_id,
            'guru_profile_id' => $globalAssignment->guru_profile_id,
        ]);
    }

    public function test_admin_cannot_move_an_existing_global_assignment_to_another_slot(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $globalAssignment = $this->createAssignment();
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $globalAssignment->mata_pelajaran_id,
            'guru_profile_id' => $globalAssignment->guru_profile_id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.akademik', [
                'tab' => 'jadwal-pelajaran',
                'kelas_id' => $kelas->getKey(),
            ]))
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => json_encode([
                    'Senin' => [2 => 'mapel:'.$globalAssignment->getKey()],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertInvalid([
                'entries_json' => 'Mapel dan guru harus ditugaskan ke kelas melalui Administrasi Kelas sebelum dijadwalkan.',
            ]);

        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
        ]);
        $this->assertDatabaseMissing('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 2,
        ]);
    }

    public function test_admin_cannot_schedule_a_global_teacher_subject_assignment_before_class_assignment(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $globalAssignment = $this->createAssignment();
        $entries = json_encode([
            'Senin' => (object) ['1' => $globalAssignment->getKey()],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->from(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => $entries,
            ])
            ->assertInvalid([
                'entries_json' => 'Mapel dan guru harus ditugaskan ke kelas melalui Administrasi Kelas sebelum dijadwalkan.',
            ]);

        $this->assertDatabaseCount('jadwal_pelajarans', 0);
        $this->assertDatabaseMissing('guru_kelas_mapels', [
            'kelas_id' => $kelas->getKey(),
            'guru_profile_id' => $globalAssignment->guru_profile_id,
            'mata_pelajaran_id' => $globalAssignment->mata_pelajaran_id,
        ]);
    }

    public function test_admin_cannot_schedule_a_teacher_subject_assignment_from_another_class(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $otherClass = $this->createClass('X RPL 2');
        $foreignAssignment = $this->createAssignment($otherClass);
        $entries = json_encode([
            'Senin' => (object) ['1' => $foreignAssignment->getKey()],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->from(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => $entries,
            ])
            ->assertRedirect(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->assertSessionHasErrors('entries_json');

        $this->assertDatabaseCount('jadwal_pelajarans', 0);
    }

    public function test_admin_cannot_schedule_an_unknown_activity_type(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $entries = json_encode([
            'Senin' => (object) ['1' => 'activity:unknown'],
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->from(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => $entries,
            ])
            ->assertRedirect(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->assertSessionHasErrors('entries_json');

        $this->assertDatabaseCount('jadwal_pelajarans', 0);
    }

    public function test_admin_cannot_configure_sessions_that_continue_after_midnight(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();

        $this->actingAs($admin)
            ->from(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '23:00',
                'durasi_menit' => 60,
                'jumlah_sesi' => 2,
                'hari_aktif' => ['Senin'],
            ])
            ->assertRedirect(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->assertSessionHasErrors('durasi_menit');

        $this->assertDatabaseCount('pengaturan_jadwals', 0);
    }

    public function test_admin_cannot_save_column_durations_that_cross_midnight(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();

        $this->actingAs($admin)
            ->post(route('admin.akademik.jadwal.settings'), [
                'kelas_id' => $kelas->getKey(),
                'jam_mulai' => '21:00',
                'durasi_menit' => 45,
                'jumlah_sesi' => 2,
                'hari_aktif' => ['Senin'],
            ])
            ->assertRedirect();

        $this->from(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->put(route('admin.akademik.jadwal.store'), [
                'kelas_id' => $kelas->getKey(),
                'entries_json' => json_encode([], JSON_THROW_ON_ERROR),
                'durasi_per_sesi_json' => json_encode([1 => 180, 2 => 180], JSON_THROW_ON_ERROR),
            ])
            ->assertRedirect(route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelas->getKey()]))
            ->assertSessionHasErrors('durasi_per_sesi_json');

        $this->assertDatabaseCount('jadwal_pelajarans', 0);
    }

    private function createClass(string $className = 'X RPL 1'): Kelas
    {
        $jurusan = Jurusan::query()->create([
            'kode_jurusan' => 'RPL'.random_int(100, 999),
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);

        return Kelas::query()->create([
            'nama_kelas' => $className,
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
    }

    private function createAssignment(?Kelas $kelas = null): GuruKelasMapel
    {
        $teacher = User::factory()->withRole('guru')->create();
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $mataPelajaran = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT'.sprintf('%04d', MataPelajaran::query()->count() + 1),
            'nama_mapel' => 'Matematika',
        ]);

        return GuruKelasMapel::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas?->getKey(),
            'mata_pelajaran_id' => $mataPelajaran->getKey(),
        ]);
    }

    private function createAssignmentForTeacher(Kelas $kelas, GuruProfile $guruProfile, string $subjectName): GuruKelasMapel
    {
        $mataPelajaran = MataPelajaran::query()->create([
            'kode_mapel' => 'MAP'.random_int(100000, 999999),
            'nama_mapel' => $subjectName,
        ]);

        return GuruKelasMapel::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $mataPelajaran->getKey(),
        ]);
    }

    private function createActiveSemester(): Semester
    {
        $tahunAkademik = TahunAkademik::query()->create([
            'nama_tahun' => '2026/2027',
            'is_active' => true,
        ]);

        return $tahunAkademik->semesters()->create([
            'nama' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2027-01-15',
            'is_active' => true,
        ]);
    }
}
