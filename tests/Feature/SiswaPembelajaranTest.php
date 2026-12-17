<?php

namespace Tests\Feature;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\PengumpulanTugasAnggota;
use App\Models\SiswaProfile;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiswaPembelajaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_student_without_a_class_sees_a_helpful_empty_state(): void
    {
        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.pembelajaran'))
            ->assertOk()
            ->assertSee('Kelas belum ditetapkan')
            ->assertDontSee('Belum ada materi untuk kelas');
    }

    public function test_student_without_a_profile_sees_a_helpful_empty_state(): void
    {
        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->get(route('siswa.pembelajaran'))
            ->assertOk()
            ->assertSee('Profil siswa belum tersedia')
            ->assertSee('Hubungi administrator sekolah');
    }

    public function test_student_sees_only_materials_from_their_class(): void
    {
        $studentClass = $this->createClass('X RPL 1');
        $otherClass = $this->createClass('X RPL 2');
        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $studentClass->getKey(),
        ]);
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();

        foreach ([$studentClass, $otherClass] as $kelas) {
            GuruKelasMapel::query()->create([
                'guru_profile_id' => $teacherProfile->getKey(),
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
            ]);
        }

        MateriAjar::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $studentClass->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Materi kelas sendiri',
            'deskripsi' => 'Konten yang boleh dibaca siswa.',
        ]);
        MateriAjar::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $otherClass->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Materi kelas lain',
            'deskripsi' => 'Konten privat kelas lain.',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.pembelajaran', ['tab' => 'materi']))
            ->assertOk()
            ->assertSee('Materi kelas sendiri')
            ->assertDontSee('Materi kelas lain')
            ->assertDontSee('Quiz')
            ->assertSee('Matematika');
    }

    public function test_student_sees_formatted_material_markdown_and_list_items(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        MateriAjar::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Panduan Version Control',
            'deskripsi' => "**Panduan praktis version control**\n\nTujuan pembelajaran:\n\n- Membuat branch\n- Melakukan code review",
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'materi']))
            ->assertOk()
            ->assertSee('<strong>Panduan praktis version control</strong>', false)
            ->assertSee('<ul>', false)
            ->assertSee('<li>Membuat branch</li>', false)
            ->assertSee('<li>Melakukan code review</li>', false);
    }

    public function test_student_sees_formatted_task_instructions_and_list_items(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Version Control',
            'instruksi' => "**Petunjuk pengerjaan**\n\n- Buat branch\n- Ajukan pull request",
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('<strong>Petunjuk pengerjaan</strong>', false)
            ->assertSee('<ul>', false)
            ->assertSee('<li>Buat branch</li>', false)
            ->assertSee('<li>Ajukan pull request</li>', false);
    }

    public function test_student_can_open_exam_tab_when_a_published_exam_exists(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        Evaluasi::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'ujian',
            'judul' => 'Ujian Matematika',
            'deskripsi' => 'Ujian semester.',
            'waktu_mulai' => now()->subMinutes(5),
            'waktu_selesai' => now()->addHour(),
            'durasi_menit' => 30,
            'status_publikasi' => 'terbit',
            'tampilkan_nilai' => true,
            'tampilkan_pembahasan' => true,
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'ujian']))
            ->assertOk()
            ->assertSee('Ujian Matematika')
            ->assertSee('Kerjakan Sekarang');
    }

    public function test_only_students_can_open_the_learning_page(): void
    {
        $this->get(route('siswa.pembelajaran'))
            ->assertRedirect(route('login'));

        $teacher = User::factory()->withRole('guru')->create();

        $this->actingAs($teacher)
            ->get(route('siswa.pembelajaran'))
            ->assertForbidden();
    }

    public function test_student_can_submit_a_group_task_for_their_class(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $coordinator = $this->createStudent($kelas, '1234567890', 'Koordinator');
        $member = $this->createStudent($kelas, '1234567891', 'Anggota');
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'kelompok',
            'judul' => 'Tugas kelompok',
            'instruksi' => 'Kerjakan bersama.',
            'tenggat_waktu' => now()->addDay(),
            'jumlah_anggota_kelompok' => 2,
        ]);

        $this->actingAs($coordinator->user)
            ->post(route('siswa.pembelajaran.tugas.submit', $task), [
                'nama_kelompok' => 'Tim Biru',
                'anggota_ids' => [$member->getKey()],
                'catatan_siswa' => 'Hasil kerja kelompok.',
            ])
            ->assertRedirect(route('siswa.pembelajaran', [
                'tab' => 'tugas-kelompok',
                'mata_pelajaran_id' => $subject->getKey(),
            ]));

        $submission = PengumpulanTugas::query()->sole();
        $this->assertSame('menunggu', $submission->status);
        $this->assertSame('Tim Biru', $submission->nama_kelompok);
        $this->assertDatabaseHas('pengumpulan_tugas_anggota', [
            'pengumpulan_tugas_id' => $submission->getKey(),
            'siswa_profile_id' => $coordinator->getKey(),
        ]);
        $this->assertDatabaseHas('pengumpulan_tugas_anggota', [
            'pengumpulan_tugas_id' => $submission->getKey(),
            'siswa_profile_id' => $member->getKey(),
        ]);
    }

    public function test_group_task_form_renders_after_validation_receives_array_values_for_text_inputs(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Koordinator');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'kelompok',
            'judul' => 'Tugas kelompok validasi',
            'instruksi' => 'Kerjakan bersama.',
            'tenggat_waktu' => now()->addDay(),
            'jumlah_anggota_kelompok' => 2,
        ]);

        $this->actingAs($student->user)
            ->from(route('siswa.pembelajaran', ['tab' => 'tugas-kelompok']))
            ->post(route('siswa.pembelajaran.tugas.submit', $task), [
                'tugas_id' => $task->getKey(),
                'nama_kelompok' => ['invalid'],
                'anggota_ids' => [['invalid']],
                'catatan_siswa' => ['invalid'],
            ])
            ->assertSessionHasErrors(['nama_kelompok', 'anggota_ids.0', 'catatan_siswa']);

        $this->get(route('siswa.pembelajaran', ['tab' => 'tugas-kelompok']))
            ->assertOk()
            ->assertSee('Tugas kelompok validasi');
    }

    public function test_student_cannot_join_a_second_group_for_the_same_task(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $firstCoordinator = $this->createStudent($kelas, '1234567890', 'Koordinator Satu');
        $secondCoordinator = $this->createStudent($kelas, '1234567891', 'Koordinator Dua');
        $member = $this->createStudent($kelas, '1234567892', 'Anggota');
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'kelompok',
            'judul' => 'Tugas kelompok',
            'instruksi' => 'Kerjakan bersama.',
            'tenggat_waktu' => now()->addDay(),
            'jumlah_anggota_kelompok' => 2,
        ]);

        $this->actingAs($firstCoordinator->user)
            ->post(route('siswa.pembelajaran.tugas.submit', $task), [
                'nama_kelompok' => 'Tim Satu',
                'anggota_ids' => [$member->getKey()],
                'catatan_siswa' => 'Hasil kerja.',
            ])
            ->assertRedirect();

        $this->actingAs($secondCoordinator->user)
            ->from(route('siswa.pembelajaran', ['tab' => 'tugas-kelompok']))
            ->post(route('siswa.pembelajaran.tugas.submit', $task), [
                'nama_kelompok' => 'Tim Dua',
                'anggota_ids' => [$member->getKey()],
                'catatan_siswa' => 'Hasil kerja lain.',
            ])
            ->assertSessionHasErrors('anggota_ids');

        $this->assertSame(1, PengumpulanTugas::query()->count());
        $this->assertSame(2, PengumpulanTugasAnggota::query()->count());
    }

    public function test_student_can_upload_a_task_answer_file(): void
    {
        Storage::fake('public');
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas individu',
            'instruksi' => 'Unggah hasil pekerjaan.',
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($student->user)
            ->post(route('siswa.pembelajaran.tugas.submit', $task), [
                'file_jawaban' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $submission = PengumpulanTugas::query()->sole();
        Storage::disk('public')->assertExists($submission->file_jawaban);
        $this->assertSame('menunggu', $submission->status);
    }

    public function test_student_can_resubmit_a_revision_after_the_deadline(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas revisi',
            'instruksi' => 'Perbaiki jawaban.',
            'tenggat_waktu' => now()->subHour(),
        ]);
        $submission = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $student->getKey(),
            'catatan_siswa' => 'Jawaban lama.',
            'waktu_kumpul' => now()->subHours(2),
            'nilai' => null,
            'feedback_guru' => 'Lengkapi alasan.',
            'status' => 'revisi',
        ]);

        $this->actingAs($student->user)
            ->post(route('siswa.pembelajaran.tugas.submit', $task), [
                'catatan_siswa' => 'Jawaban sudah diperbaiki.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $submission->getKey(),
            'catatan_siswa' => 'Jawaban sudah diperbaiki.',
            'feedback_guru' => null,
            'nilai' => null,
            'status' => 'menunggu',
        ]);
    }

    public function test_group_members_can_see_shared_revision_status_and_notification(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $leader = $this->createStudent($kelas, '1234567890', 'Koordinator');
        $member = $this->createStudent($kelas, '1234567891', 'Anggota');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'kelompok',
            'judul' => 'Proyek Kelompok Revisi',
            'instruksi' => 'Selesaikan proyek.',
            'tenggat_waktu' => now()->addDay(),
            'jumlah_anggota_kelompok' => 3,
        ]);
        $submission = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $leader->getKey(),
            'nama_kelompok' => 'Tim Revisi',
            'catatan_siswa' => 'Jawaban kelompok.',
            'waktu_kumpul' => now(),
            'feedback_guru' => 'Perjelas pembagian tugas.',
            'status' => 'revisi',
        ]);
        foreach ([$leader, $member] as $participant) {
            PengumpulanTugasAnggota::query()->create([
                'pengumpulan_tugas_id' => $submission->getKey(),
                'tugas_pelajaran_id' => $task->getKey(),
                'siswa_profile_id' => $participant->getKey(),
            ]);
        }

        $this->actingAs($member->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas-kelompok']))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('Perjelas pembagian tugas.')
            ->assertSee('Tim Revisi')
            ->assertDontSee('Edit Jawaban');

        $this->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Revisi tugas diminta')
            ->assertSee('Perjelas pembagian tugas.');
    }

    public function test_student_sees_task_score_and_teacher_feedback_after_grading(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas dinilai',
            'instruksi' => 'Selesaikan latihan.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $student->getKey(),
            'catatan_siswa' => 'Jawaban siswa.',
            'waktu_kumpul' => now(),
            'nilai' => 92,
            'feedback_guru' => 'Pekerjaan sangat baik.',
            'status' => 'dinilai',
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Sudah Dinilai')
            ->assertSee('Nilai: 92/100')
            ->assertSee('Pekerjaan sangat baik.')
            ->assertDontSee('Edit Jawaban');
    }

    private function createClass(string $name): Kelas
    {
        $jurusan = Jurusan::query()->create([
            'kode_jurusan' => 'RPL'.random_int(100, 999),
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);

        return Kelas::query()->create([
            'nama_kelas' => $name,
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
    }

    /**
     * @return array{GuruProfile, MataPelajaran}
     */
    private function createTeacherAndSubject(): array
    {
        $teacher = User::factory()->withRole('guru')->create();
        $guruProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT'.random_int(100, 999),
            'nama_mapel' => 'Matematika',
        ]);

        return [$guruProfile, $subject];
    }

    private function createStudent(Kelas $kelas, string $nisn, string $name): SiswaProfile
    {
        $student = User::factory()->withRole('siswa')->create(['name' => $name]);

        return SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => $nisn,
            'kelas_id' => $kelas->getKey(),
        ])->load('user');
    }
}
