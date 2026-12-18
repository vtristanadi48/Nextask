<?php

namespace Tests\Feature;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\HasilEvaluasi;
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
            'instruksi' => "**Petunjuk pengerjaan**\n\nFormat **PDF **atau DOCX.\n\n- Buat branch\n- Ajukan pull request",
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('<strong>Petunjuk pengerjaan</strong>', false)
            ->assertSee('<strong>PDF</strong> atau DOCX.', false)
            ->assertSee('<ul>', false)
            ->assertSee('<li>Buat branch</li>', false)
            ->assertSee('<li>Ajukan pull request</li>', false);
    }

    public function test_task_id_opens_the_task_without_filtering_other_subjects(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $firstSubject] = $this->createTeacherAndSubject();
        $secondSubject = MataPelajaran::query()->create([
            'kode_mapel' => 'FIS'.random_int(100, 999),
            'nama_mapel' => 'Fisika',
        ]);
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');

        foreach ([$firstSubject, $secondSubject] as $subject) {
            GuruKelasMapel::query()->create([
                'guru_profile_id' => $teacherProfile->getKey(),
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
            ]);
        }

        $firstTask = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $firstSubject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Matematika',
            'instruksi' => 'Kerjakan soal matematika.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $secondTask = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $secondSubject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Fisika',
            'instruksi' => 'Kerjakan soal fisika.',
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', [
                'tab' => 'tugas',
                'tugas_id' => $firstTask->getKey(),
            ]))
            ->assertOk()
            ->assertViewHas('selectedSubjectId', null)
            ->assertViewHas('individualTasks', fn ($tasks): bool => $tasks->count() === 2)
            ->assertSee('id="tugas-'.$firstTask->getKey().'"', false)
            ->assertSee('id="tugas-'.$secondTask->getKey().'"', false);

        $this->get(route('siswa.pembelajaran', [
            'tab' => 'tugas',
            'mata_pelajaran_id' => $firstSubject->getKey(),
        ]))
            ->assertOk()
            ->assertViewHas('selectedSubjectId', $firstSubject->getKey())
            ->assertViewHas('individualTasks', fn ($tasks): bool => $tasks->modelKeys() === [$firstTask->getKey()])
            ->assertSee('id="tugas-'.$firstTask->getKey().'"', false)
            ->assertDontSee('id="tugas-'.$secondTask->getKey().'"', false);
    }

    public function test_student_can_pin_individual_and_group_tasks_to_dashboard_and_unpin_them(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $studentProfile = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        $individualTask = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas individu yang disematkan',
            'instruksi' => 'Kerjakan sendiri.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $groupTask = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'kelompok',
            'judul' => 'Tugas kelompok yang disematkan',
            'instruksi' => 'Kerjakan bersama.',
            'tenggat_waktu' => now()->addDays(2),
            'jumlah_anggota_kelompok' => 3,
        ]);

        $this->actingAs($studentProfile->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Sematkan ke dashboard')
            ->assertSee('class="absolute right-0 top-0"', false);

        $individualResponse = $this->put(route('siswa.pembelajaran.tugas.pin.store', $individualTask));

        $individualResponse->assertRedirect(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertSessionHas('status', 'Tugas berhasil disematkan ke dashboard.');
        $this->assertDatabaseHas('tugas_pelajaran_pins', [
            'user_id' => $studentProfile->user_id,
            'tugas_pelajaran_id' => $individualTask->getKey(),
        ]);

        $this->get(route('siswa.pembelajaran', ['tab' => 'tugas-kelompok']))
            ->assertOk()
            ->assertSee('Sematkan ke dashboard');
        $this->put(route('siswa.pembelajaran.tugas.pin.store', $groupTask))
            ->assertRedirect(route('siswa.pembelajaran', ['tab' => 'tugas-kelompok']))
            ->assertSessionHas('status', 'Tugas berhasil disematkan ke dashboard.');

        $dashboard = $this->get(route('siswa.dashboard'));
        $dashboard->assertOk()
            ->assertSee('Tugas individu yang disematkan')
            ->assertSee('Tugas kelompok yang disematkan')
            ->assertSee('Tugas yang disematkan')
            ->assertSee('Kerjakan sendiri.')
            ->assertSee('Kerjakan bersama.')
            ->assertSee('student-task-panel-pinned', false)
            ->assertSee('class="relative mt-5 w-full"', false)
            ->assertSee('x-data="pinnedTaskCarousel(2)"', false)
            ->assertSee('x-on:click.stop="prev()"', false)
            ->assertSee('x-on:click.stop="next()"', false)
            ->assertSee('goTo(0)', false)
            ->assertSee('goTo(1)', false)
            ->assertSee('x-on:mouseenter="isHovered = true; stopAutoplay()"', false)
            ->assertSee('x-on:mouseleave="isHovered = false; startAutoplay()"', false)
            ->assertSee('href="'.e(route('siswa.pembelajaran', [
                'tab' => 'tugas',
                'tugas_id' => $individualTask->getKey(),
            ]).'#tugas-'.$individualTask->getKey()).'"', false);

        $otherStudent = $this->createStudent($kelas, '1234567891', 'Siswa Lain');
        $this->actingAs($otherStudent->user)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertViewHas('pinnedTasks', fn ($pinnedTasks): bool => $pinnedTasks->isEmpty());

        $this->actingAs($studentProfile->user)
            ->delete(route('siswa.pembelajaran.tugas.pin.destroy', $individualTask))
            ->assertRedirect(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertSessionHas('status', 'Sematan tugas dihapus dari dashboard.');
        $this->assertDatabaseMissing('tugas_pelajaran_pins', [
            'user_id' => $studentProfile->user_id,
            'tugas_pelajaran_id' => $individualTask->getKey(),
        ]);

        $this->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertViewHas('pinnedTasks', fn ($pinnedTasks): bool => $pinnedTasks->modelKeys() === [$groupTask->getKey()])
            ->assertSee('Kerjakan bersama.')
            ->assertSee('x-data="pinnedTaskCarousel(1)"', false)
            ->assertDontSee('x-on:click.stop="prev()"', false)
            ->assertDontSee('goTo(0)', false);
    }

    public function test_student_cannot_pin_more_than_three_tasks(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $studentProfile = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        $tasks = [];

        foreach ([1, 2, 3, 4] as $number) {
            $tasks[] = TugasPelajaran::query()->create([
                'guru_profile_id' => $teacherProfile->getKey(),
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'jenis' => 'individu',
                'judul' => "Tugas {$number}",
                'instruksi' => 'Kerjakan.',
                'tenggat_waktu' => now()->addDay(),
            ]);
        }

        $this->actingAs($studentProfile->user);

        foreach ([$tasks[0], $tasks[1], $tasks[2]] as $task) {
            $this->put(route('siswa.pembelajaran.tugas.pin.store', $task))
                ->assertSessionHas('status', 'Tugas berhasil disematkan ke dashboard.');
        }

        $this->put(route('siswa.pembelajaran.tugas.pin.store', $tasks[0]))
            ->assertSessionHas('status', 'Tugas berhasil disematkan ke dashboard.');

        $this->put(route('siswa.pembelajaran.tugas.pin.store', $tasks[3]))
            ->assertSessionHasErrors([
                'pin' => 'Maksimal 3 tugas dapat disematkan ke dashboard. Lepas pin tugas lain terlebih dahulu.',
            ]);
        $this->assertDatabaseMissing('tugas_pelajaran_pins', [
            'user_id' => $studentProfile->user_id,
            'tugas_pelajaran_id' => $tasks[3]->getKey(),
        ]);
        $this->assertDatabaseCount('tugas_pelajaran_pins', 3);

        $this->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Maks. 3 pin')
            ->assertSee('disabled', false);

        $studentProfile->user->pinnedTasks()->syncWithoutDetaching([$tasks[3]->getKey()]);

        $this->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertViewHas('pinnedTasks', fn ($pinnedTasks): bool => $pinnedTasks->count() === 3);
    }

    public function test_student_cannot_pin_a_task_from_another_class(): void
    {
        $studentClass = $this->createClass('X RPL 1');
        $otherClass = $this->createClass('X RPL 2');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $studentProfile = $this->createStudent($studentClass, '1234567890', 'Siswa');
        $otherClassTask = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $otherClass->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas kelas lain',
            'instruksi' => 'Jangan dibuka siswa lain.',
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($studentProfile->user)
            ->put(route('siswa.pembelajaran.tugas.pin.store', $otherClassTask))
            ->assertNotFound();

        $this->assertDatabaseMissing('tugas_pelajaran_pins', [
            'user_id' => $studentProfile->user_id,
            'tugas_pelajaran_id' => $otherClassTask->getKey(),
        ]);
    }

    public function test_non_student_cannot_pin_a_task(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $teacher = $teacherProfile->user;
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas',
            'instruksi' => 'Kerjakan.',
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($teacher)
            ->put(route('siswa.pembelajaran.tugas.pin.store', $task))
            ->assertForbidden();

        $this->assertDatabaseEmpty('tugas_pelajaran_pins');
    }

    public function test_guest_cannot_pin_a_task(): void
    {
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas',
            'instruksi' => 'Kerjakan.',
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->put(route('siswa.pembelajaran.tugas.pin.store', $task))
            ->assertRedirect(route('login'));

        $this->assertDatabaseEmpty('tugas_pelajaran_pins');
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

    public function test_expired_exam_shows_as_overdue_instead_of_resumable(): void
    {
        $this->travelTo(now()->setTime(16, 17));
        $kelas = $this->createClass('X RPL 1');
        [$teacherProfile, $subject] = $this->createTeacherAndSubject();
        $student = $this->createStudent($kelas, '1234567890', 'Siswa');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        $exam = Evaluasi::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'ujian',
            'judul' => 'Ujian yang telah berakhir',
            'deskripsi' => 'Ujian semester.',
            'waktu_mulai' => now()->subDays(2),
            'waktu_selesai' => now()->setTime(16, 0),
            'durasi_menit' => 90,
            'status_publikasi' => 'terbit',
            'tampilkan_nilai' => true,
            'tampilkan_pembahasan' => true,
        ]);
        HasilEvaluasi::query()->create([
            'evaluasi_id' => $exam->getKey(),
            'siswa_profile_id' => $student->getKey(),
            'waktu_mulai' => now()->subMinutes(10),
            'status' => 'sedang_dikerjakan',
        ]);
        $expiredExamWithoutAttempt = Evaluasi::query()->create([
            'guru_profile_id' => $teacherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'ujian',
            'judul' => 'Ujian terlewat tanpa attempt',
            'deskripsi' => 'Ujian semester.',
            'waktu_mulai' => now()->subDays(2),
            'waktu_selesai' => now()->setTime(16, 0),
            'durasi_menit' => 90,
            'status_publikasi' => 'terbit',
            'tampilkan_nilai' => true,
            'tampilkan_pembahasan' => true,
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.pembelajaran', ['tab' => 'ujian']))
            ->assertOk()
            ->assertSee('Terlambat')
            ->assertSee('Ujian terlewat tanpa attempt')
            ->assertSee('Lihat Hasil')
            ->assertDontSee('Lanjutkan Ujian')
            ->assertDontSee('Kerjakan Sekarang')
            ->assertDontSee('href="'.route('siswa.ujian.kerjakan', $exam).'"', false)
            ->assertDontSee('href="'.route('siswa.ujian.kerjakan', $expiredExamWithoutAttempt).'"', false);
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
