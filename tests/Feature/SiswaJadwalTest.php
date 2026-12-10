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
use App\Models\SiswaProfile;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaJadwalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_student_sees_only_their_class_schedule_and_can_open_print_view(): void
    {
        $kelas = $this->createClass();
        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelas->getKey(),
            'jam_mulai' => '07:30:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 3,
            'hari_aktif' => ['Senin', 'Selasa'],
            'sesi_terakhir_per_hari' => ['Senin' => 2, 'Selasa' => 1],
        ]);
        [$guruProfile, $mataPelajaran] = $this->createTeacherAndSubject();
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $mataPelajaran->getKey(),
        ]);
        $semester = $this->createActiveSemester();
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 1,
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '08:15:00',
            'mata_pelajaran_id' => $mataPelajaran->getKey(),
            'guru_profile_id' => $guruProfile->getKey(),
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'semester_id' => $semester->getKey(),
            'hari' => 'Senin',
            'sesi_ke' => 2,
            'jenis' => 'istirahat',
            'nama_kegiatan' => 'Istirahat',
            'jam_mulai' => '08:15:00',
            'jam_selesai' => '09:00:00',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.jadwal'))
            ->assertOk()
            ->assertSee('Jadwal Pelajaran')
            ->assertSee('X RPL 1')
            ->assertSee('Matematika')
            ->assertSee('Guru Jadwal')
            ->assertSee('Istirahat')
            ->assertSee('Pulang 09:00')
            ->assertSee('Pulang 08:15')
            ->assertSee('Di luar jadwal')
            ->assertSee('2026/2027')
            ->assertSee(route('siswa.jadwal.print'));

        $this->get(route('siswa.jadwal.print'))
            ->assertOk()
            ->assertSee('Jadwal_Kelas_x-rpl-1')
            ->assertSee('size: A4 landscape')
            ->assertSee('window.print()')
            ->assertSee('Matematika')
            ->assertSee('Istirahat')
            ->assertSee('Pulang 09:00')
            ->assertSee('Pulang 08:15')
            ->assertSee('Di luar jadwal');
    }

    public function test_student_without_a_class_sees_a_helpful_empty_state(): void
    {
        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.jadwal'))
            ->assertOk()
            ->assertSee('Kelas belum ditetapkan')
            ->assertDontSee('Download PDF');
    }

    public function test_print_view_merges_consecutive_subjects_and_shared_breaks_and_summarizes_weekly_sessions(): void
    {
        $kelas = $this->createClass();
        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '0987654321',
            'kelas_id' => $kelas->getKey(),
        ]);
        PengaturanJadwal::query()->create([
            'kelas_id' => $kelas->getKey(),
            'jam_mulai' => '07:10:00',
            'durasi_menit' => 45,
            'jumlah_sesi' => 4,
            'hari_aktif' => ['Senin', 'Selasa'],
            'durasi_per_sesi' => [3 => 20],
        ]);
        [$guruProfile, $mataPelajaran] = $this->createTeacherAndSubject();

        foreach (['Senin', 'Selasa'] as $hari) {
            foreach ([1, 2, 4] as $sesi) {
                JadwalPelajaran::query()->create([
                    'kelas_id' => $kelas->getKey(),
                    'hari' => $hari,
                    'sesi_ke' => $sesi,
                    'jenis' => 'mapel',
                    'jam_mulai' => $sesi === 1 ? '07:10:00' : ($sesi === 2 ? '07:55:00' : '09:00:00'),
                    'jam_selesai' => $sesi === 1 ? '07:55:00' : ($sesi === 2 ? '08:40:00' : '09:45:00'),
                    'mata_pelajaran_id' => $mataPelajaran->getKey(),
                    'guru_profile_id' => $guruProfile->getKey(),
                ]);
            }

            JadwalPelajaran::query()->create([
                'kelas_id' => $kelas->getKey(),
                'hari' => $hari,
                'sesi_ke' => 3,
                'jenis' => 'istirahat',
                'nama_kegiatan' => 'Istirahat',
                'jam_mulai' => '08:40:00',
                'jam_selesai' => '09:00:00',
            ]);
        }

        $this->actingAs($student)
            ->get(route('siswa.jadwal.print'))
            ->assertOk()
            ->assertSee('07:10 - 07:55')
            ->assertSee('08:40 - 09:00')
            ->assertSee('ISTIRAHAT 1')
            ->assertSee('rowspan="2"', false)
            ->assertSee('colspan="2"', false)
            ->assertSee('Matematika')
            ->assertSee('Guru Jadwal')
            ->assertSee('Jam pelajaran/pekan')
            ->assertSee('class="count">6</td>', false);
    }

    public function test_only_students_can_open_their_schedule(): void
    {
        $this->get(route('siswa.jadwal'))
            ->assertRedirect(route('login'));

        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('siswa.jadwal'))
            ->assertForbidden();
    }

    private function createClass(): Kelas
    {
        $jurusan = Jurusan::query()->create([
            'kode_jurusan' => 'RPL'.random_int(100, 999),
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);

        return Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
    }

    /**
     * @return array{GuruProfile, MataPelajaran}
     */
    private function createTeacherAndSubject(): array
    {
        $teacher = User::factory()->withRole('guru')->create(['name' => 'Guru Jadwal']);
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $mataPelajaran = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT'.random_int(100, 999),
            'nama_mapel' => 'Matematika',
        ]);

        return [$guruProfile, $mataPelajaran];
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
