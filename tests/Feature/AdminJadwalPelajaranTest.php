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
            ->assertDontSee('Administrasi kelas')
            ->assertSee('Belum ada mapel dan guru untuk kelas ini.')
            ->assertSee('Istirahat')
            ->assertSee('Upacara')
            ->assertSee('08:15')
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
            ->assertSee('Klik kartu untuk mengisi slot kosong berikutnya.')
            ->assertSee('Istirahat')
            ->assertSee('Upacara')
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-session-header', false)
            ->assertSee('data-edit-session-duration', false)
            ->assertSee(route('admin.akademik.jadwal.print', $kelas));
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

    public function test_admin_can_use_global_teacher_subject_assignments_for_a_class_schedule(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $kelas = $this->createClass();
        $globalAssignment = $this->createAssignment();
        $entries = json_encode([
            'Senin' => (object) ['1' => $globalAssignment->getKey()],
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

        $this->assertDatabaseHas('jadwal_pelajarans', [
            'kelas_id' => $kelas->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'mata_pelajaran_id' => $globalAssignment->mata_pelajaran_id,
            'guru_profile_id' => $globalAssignment->guru_profile_id,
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
            'kode_mapel' => 'MAT'.random_int(100, 999),
            'nama_mapel' => 'Matematika',
        ]);

        return GuruKelasMapel::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas?->getKey(),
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
