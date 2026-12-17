<?php

namespace Tests\Feature;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\HasilEvaluasi;
use App\Models\JawabanEvaluasi;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\SiswaProfile;
use App\Models\SoalEvaluasi;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuruKontenMengajarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guru_can_open_all_content_tabs_and_sees_assignment_guidance_when_unassigned(): void
    {
        $teacher = User::factory()->withRole('guru')->create();
        $teacher->guruProfile()->create(['nip' => '198501012010011001']);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', ['tab' => 'materi']))
            ->assertOk()
            ->assertSee('Pusat Konten Mengajar')
            ->assertSee('Belum ada kelas mengajar')
            ->assertSee('Admin belum menugaskan kelas dan mata pelajaran')
            ->assertSee('href="'.route('guru.konten-mengajar').'"', false)
            ->assertSee('class="dashboard-sidebar-link is-active"', false);

        foreach (['tugas', 'tugas-kelompok', 'ujian'] as $tab) {
            $this->get(route('guru.konten-mengajar', ['tab' => $tab]))->assertOk();
        }
        $this->get(route('guru.konten-mengajar', ['tab' => 'cek-tugas']))
            ->assertRedirect(route('guru.konten-mengajar', ['tab' => 'tugas']));
    }

    public function test_assigned_teacher_can_render_each_content_tab(): void
    {
        [$teacher, , $kelas] = $this->createAssignedTeacher();

        foreach (['materi', 'tugas', 'tugas-kelompok', 'ujian'] as $tab) {
            $response = $this->actingAs($teacher)
                ->get(route('guru.konten-mengajar', ['tab' => $tab]));

            $response->assertOk();

            if ($tab === 'materi') {
                $response->assertSee($kelas->nama_kelas);
            }
        }
    }

    public function test_group_task_detail_page_shows_its_submission_list(): void
    {
        Storage::fake('public');
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'kelompok',
            'judul' => 'Proyek Kelompok',
            'instruksi' => 'Kerjakan bersama.',
            'tenggat_waktu' => now()->addDay(),
            'jumlah_anggota_kelompok' => 4,
        ]);
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        Storage::disk('public')->put('jawaban-tugas/proyek.pdf', '%PDF-1.4');
        PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'nama_kelompok' => 'Kelompok Rajin',
            'file_jawaban' => 'jawaban-tugas/proyek.pdf',
            'catatan_siswa' => 'Kami sudah mengerjakan proyek.',
            'waktu_kumpul' => now(),
            'status' => 'dikumpulkan',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', [
                'tab' => 'cek-tugas',
                'tugas_id' => $task->getKey(),
            ]))
            ->assertRedirect(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]));

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', [
                'tab' => 'tugas-kelompok',
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Detail Tugas')
            ->assertSee(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]))
            ->assertDontSee('Pengumpulan Siswa');

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]))
            ->assertOk()
            ->assertSee('Detail Tugas')
            ->assertSee('Proyek Kelompok')
            ->assertSee('Kerjakan bersama.')
            ->assertSee($kelas->nama_kelas)
            ->assertSee($subject->nama_mapel)
            ->assertSee('Pengumpulan Siswa')
            ->assertSee('Kelompok Rajin')
            ->assertSee($student->name)
            ->assertSee('Lihat Tugas')
            ->assertSee('Tinjau Jawaban Siswa')
            ->assertSee('Kami sudah mengerjakan proyek.')
            ->assertSee('Pratinjau PDF jawaban siswa')
            ->assertSee('Unduh Jawaban')
            ->assertSee('Minta Revisi')
            ->assertSee('Catatan Revisi')
            ->assertSee('Beri Nilai')
            ->assertSee('Simpan Nilai')
            ->assertSee('← Kembali ke Tugas Kelompok');
    }

    public function test_quiz_routes_are_unavailable(): void
    {
        [$teacher] = $this->createAssignedTeacher();

        $this->actingAs($teacher)
            ->getJson(route('guru.konten-mengajar', ['tab' => 'quiz']))
            ->assertUnprocessable();

        $this->actingAs($teacher)
            ->postJson(route('guru.konten-mengajar.evaluasi.store', ['kategori' => 'quiz']))
            ->assertNotFound();
    }

    public function test_quiz_migration_deletes_quiz_data_and_preserves_exam_data(): void
    {
        [, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        Storage::fake('public');

        Schema::table('evaluasis', function (Blueprint $table): void {
            $table->enum('kategori', ['ujian', 'quiz'])->change();
        });

        $quiz = Evaluasi::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'quiz',
            'judul' => 'Quiz lama',
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(2),
        ]);
        $exam = Evaluasi::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'ujian',
            'judul' => 'Ujian tetap ada',
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(2),
        ]);
        $quizImage = 'soal-evaluasi/quiz.png';
        $examImage = 'soal-evaluasi/ujian.png';
        Storage::disk('public')->put($quizImage, 'quiz-image');
        Storage::disk('public')->put($examImage, 'exam-image');

        $quizQuestion = $quiz->soalEvaluasis()->create([
            'gambar_soal' => $quizImage,
            'pertanyaan' => 'Soal Quiz',
        ]);
        $examQuestion = $exam->soalEvaluasis()->create([
            'gambar_soal' => $examImage,
            'pertanyaan' => 'Soal Ujian',
        ]);
        $quizAttempt = HasilEvaluasi::query()->create([
            'evaluasi_id' => $quiz->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
        ]);
        $examAttempt = HasilEvaluasi::query()->create([
            'evaluasi_id' => $exam->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
        ]);
        $quizAnswer = JawabanEvaluasi::query()->create([
            'hasil_evaluasi_id' => $quizAttempt->getKey(),
            'soal_evaluasi_id' => $quizQuestion->getKey(),
        ]);
        $examAnswer = JawabanEvaluasi::query()->create([
            'hasil_evaluasi_id' => $examAttempt->getKey(),
            'soal_evaluasi_id' => $examQuestion->getKey(),
        ]);

        $migration = require database_path('migrations/2026_12_11_150000_remove_quiz_category_from_evaluasis.php');
        $migration->up();

        $this->assertDatabaseMissing('evaluasis', ['id' => $quiz->getKey()]);
        $this->assertDatabaseMissing('soal_evaluasis', ['id' => $quizQuestion->getKey()]);
        $this->assertDatabaseMissing('hasil_evaluasis', ['id' => $quizAttempt->getKey()]);
        $this->assertDatabaseMissing('jawaban_evaluasis', ['id' => $quizAnswer->getKey()]);
        $this->assertDatabaseHas('evaluasis', ['id' => $exam->getKey(), 'kategori' => 'ujian']);
        $this->assertDatabaseHas('soal_evaluasis', ['id' => $examQuestion->getKey()]);
        $this->assertDatabaseHas('hasil_evaluasis', ['id' => $examAttempt->getKey()]);
        $this->assertDatabaseHas('jawaban_evaluasis', ['id' => $examAnswer->getKey()]);
        Storage::disk('public')->assertMissing($quizImage);
        Storage::disk('public')->assertExists($examImage);
    }

    public function test_unauthenticated_request_redirects_to_login(): void
    {
        $this->get(route('guru.konten-mengajar'))
            ->assertRedirect(route('login'));
    }

    #[DataProvider('nonGuruRoles')]
    public function test_non_guru_roles_are_forbidden(string $roleName): void
    {
        $user = User::factory()->withRole($roleName)->create();

        $this->actingAs($user)
            ->get(route('guru.konten-mengajar'))
            ->assertForbidden();
    }

    public static function nonGuruRoles(): array
    {
        return [
            'admin' => ['admin'],
            'siswa' => ['siswa'],
        ];
    }

    public function test_guru_can_upload_material_only_for_an_assigned_class_and_subject(): void
    {
        Storage::fake('public');
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $otherClass = Kelas::query()->create([
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 'XI',
        ]);
        $otherSubject = MataPelajaran::query()->create([
            'kode_mapel' => 'BIO',
            'nama_mapel' => 'Biologi',
        ]);
        $file = UploadedFile::fake()->create('modul.pdf', 128, 'application/pdf');

        $this->actingAs($teacher)
            ->post(route('guru.konten-mengajar.materi.store'), [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'judul' => 'Modul Persamaan',
                'deskripsi' => 'Bahan belajar bab pertama.',
                'file' => $file,
                'tautan_video' => 'https://youtu.be/example',
                'guru_profile_id' => $profile->getKey() + 100,
            ])
            ->assertRedirect(route('guru.konten-mengajar', [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'tab' => 'materi',
            ]));

        $material = MateriAjar::query()->firstOrFail();
        $this->assertSame($profile->getKey(), $material->guru_profile_id);
        $this->assertSame('Modul Persamaan', $material->judul);
        Storage::disk('public')->assertExists($material->file_path);

        $this->from(route('guru.konten-mengajar', ['tab' => 'materi']))
            ->post(route('guru.konten-mengajar.materi.store'), [
                'kelas_id' => $otherClass->getKey(),
                'mata_pelajaran_id' => $otherSubject->getKey(),
                'judul' => 'Materi di luar penugasan',
            ])
            ->assertRedirect(route('guru.konten-mengajar', ['tab' => 'materi']))
            ->assertSessionHasErrors('kelas_id');

        $this->assertDatabaseCount('materi_ajars', 1);
    }

    public function test_guru_cannot_change_another_teachers_material(): void
    {
        [$teacher, , $kelas, $subject] = $this->createAssignedTeacher();
        $otherTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Lain']);
        $otherProfile = GuruProfile::query()->create([
            'user_id' => $otherTeacher->getKey(),
            'nip' => '198501012010011002',
        ]);
        $material = MateriAjar::query()->create([
            'guru_profile_id' => $otherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Materi Pribadi',
        ]);

        $this->actingAs($teacher)
            ->delete(route('guru.konten-mengajar.materi.destroy', $material))
            ->assertNotFound();

        $this->assertDatabaseHas('materi_ajars', [
            'id' => $material->getKey(),
            'judul' => 'Materi Pribadi',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', ['tab' => 'materi']))
            ->assertOk()
            ->assertDontSee('Materi Pribadi');
    }

    public function test_teacher_cannot_view_another_teachers_task_details(): void
    {
        [$teacher, , $kelas, $subject] = $this->createAssignedTeacher();
        $otherTeacher = User::factory()->withRole('guru')->create();
        $otherProfile = GuruProfile::query()->create([
            'user_id' => $otherTeacher->getKey(),
            'nip' => '198501012010011003',
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $otherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Privat',
            'instruksi' => 'Tidak boleh dibuka guru lain.',
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]))
            ->assertNotFound();
    }

    public function test_guru_can_grade_only_submissions_for_their_own_tasks(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Latihan Bab 1',
            'instruksi' => 'Kerjakan soal latihan.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        $submission = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'status' => 'dikumpulkan',
        ]);

        $this->actingAs($teacher)
            ->patch(route('guru.konten-mengajar.pengumpulan.grade', $submission), [
                'nilai' => 87,
                'feedback_guru' => 'Argumen sudah jelas.',
            ])
            ->assertRedirect(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]));

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]))
            ->assertOk()
            ->assertSee('Pengumpulan Siswa')
            ->assertSee($student->name)
            ->assertSee('>Lihat Tugas</button>', false)
            ->assertSee('Simpan Nilai')
            ->assertSee('Ubah Nilai');

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $submission->getKey(),
            'nilai' => 87,
            'feedback_guru' => 'Argumen sudah jelas.',
            'status' => 'dinilai',
        ]);

        $this->patch(route('guru.konten-mengajar.pengumpulan.revision', $submission), [
            'feedback_guru' => 'Tidak perlu revisi setelah dinilai.',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $submission->getKey(),
            'status' => 'dinilai',
            'feedback_guru' => 'Argumen sudah jelas.',
        ]);

        $otherTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Lain']);
        $otherProfile = GuruProfile::query()->create([
            'user_id' => $otherTeacher->getKey(),
            'nip' => '198501012010011002',
        ]);
        $otherTask = TugasPelajaran::query()->create([
            'guru_profile_id' => $otherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Guru Lain',
            'instruksi' => 'Kerjakan soal.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $otherSubmission = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $otherTask->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'status' => 'dikumpulkan',
        ]);

        $this->patch(route('guru.konten-mengajar.pengumpulan.grade', $otherSubmission), [
            'nilai' => 99,
        ])->assertNotFound();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $otherSubmission->getKey(),
            'nilai' => null,
            'status' => 'dikumpulkan',
        ]);

        $this->patch(route('guru.konten-mengajar.pengumpulan.revision', $otherSubmission), [
            'feedback_guru' => 'Perbaiki kembali jawaban.',
        ])->assertNotFound();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $otherSubmission->getKey(),
            'feedback_guru' => null,
            'status' => 'dikumpulkan',
        ]);

        $unsubmitted = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'status' => 'belum_mengumpulkan',
        ]);

        $this->patch(route('guru.konten-mengajar.pengumpulan.grade', $unsubmitted), [
            'nilai' => 80,
        ])->assertStatus(422);

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $unsubmitted->getKey(),
            'nilai' => null,
            'status' => 'belum_mengumpulkan',
        ]);
    }

    public function test_teacher_can_request_revision_with_a_required_note(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Perlu Revisi',
            'instruksi' => 'Periksa kembali solusi Anda.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $submission = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'catatan_siswa' => 'Jawaban yang dikumpulkan.',
            'waktu_kumpul' => now(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($teacher)
            ->from(route('guru.konten-mengajar.tugas.show', $task))
            ->patch(route('guru.konten-mengajar.pengumpulan.revision', $submission), [
                'feedback_guru' => '',
            ])
            ->assertSessionHasErrors('feedback_guru');

        $this->actingAs($teacher)
            ->patch(route('guru.konten-mengajar.pengumpulan.revision', $submission), [
                'feedback_guru' => 'Tambahkan sumber dan lengkapi kesimpulan.',
            ])
            ->assertRedirect(route('guru.konten-mengajar.tugas.show', $task));

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $submission->getKey(),
            'status' => 'revisi',
            'feedback_guru' => 'Tambahkan sumber dan lengkapi kesimpulan.',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('Tambahkan sumber dan lengkapi kesimpulan.')
            ->assertSee('Lihat Jawaban')
            ->assertSee('Edit Jawaban')
            ->assertSee('Apakah Anda yakin ingin mengubah jawaban tugas ini?')
            ->assertSee('data-edit-step="form" hidden', false);
    }

    public function test_task_review_renders_after_revision_validation_receives_an_array_note(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas revisi validasi',
            'instruksi' => 'Periksa kembali solusi Anda.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $submission = PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'catatan_siswa' => 'Jawaban yang dikumpulkan.',
            'waktu_kumpul' => now(),
            'status' => 'menunggu',
        ]);
        $reviewUrl = route('guru.konten-mengajar.tugas.show', $task);

        $this->actingAs($teacher)
            ->from($reviewUrl)
            ->patch(route('guru.konten-mengajar.pengumpulan.revision', $submission), [
                'pengumpulan_tugas_id' => $submission->getKey(),
                'review_action' => 'revisi',
                'feedback_guru' => ['invalid'],
            ])
            ->assertSessionHasErrors('feedback_guru');

        $this->get($reviewUrl)
            ->assertOk()
            ->assertSee('data-open-for-errors', false);
    }

    public function test_teacher_can_create_group_tasks_for_an_assigned_subject(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();

        $this->actingAs($teacher)
            ->post(route('guru.konten-mengajar.tugas.store', ['jenis' => 'kelompok']), [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'judul' => 'Proyek Kelompok',
                'instruksi' => 'Buat presentasi bersama.',
                'tenggat_waktu' => now()->addDays(3)->format('Y-m-d H:i:s'),
                'jumlah_anggota_kelompok' => 4,
            ])
            ->assertRedirect(route('guru.konten-mengajar', [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'tab' => 'tugas-kelompok',
            ]));

        $this->assertDatabaseHas('tugas_pelajarans', [
            'guru_profile_id' => $profile->getKey(),
            'jenis' => 'kelompok',
            'jumlah_anggota_kelompok' => 4,
        ]);

    }

    public function test_local_task_deadline_is_enforced_immediately_and_late_work_is_marked_for_the_teacher(): void
    {
        $this->travelTo('2026-12-17 09:31:00');
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);

        $this->actingAs($teacher)
            ->post(route('guru.konten-mengajar.tugas.store', ['jenis' => 'individu']), [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'judul' => 'Tenggat lokal',
                'instruksi' => 'Kumpulkan jawaban.',
                'tenggat_waktu' => '2026-12-17T16:00',
                'jumlah_anggota_kelompok' => '',
            ])
            ->assertRedirect();

        $task = TugasPelajaran::query()->sole();
        $this->assertDatabaseHas('tugas_pelajarans', [
            'id' => $task->getKey(),
            'tenggat_waktu' => '2026-12-17 09:00:00',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.pembelajaran', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('Terlambat')
            ->assertSee('Tenggat: 17/12/2026 16:00')
            ->assertSee('Pengumpulan setelah tenggat akan ditandai terlambat');

        $this->post(route('siswa.pembelajaran.tugas.submit', $task), [
            'catatan_siswa' => 'Jawaban yang dikumpulkan terlambat.',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => SiswaProfile::query()->where('user_id', $student->getKey())->value('id'),
            'status' => 'menunggu',
            'waktu_kumpul' => '2026-12-17 09:31:00',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.tugas.show', $task))
            ->assertOk()
            ->assertSee('Terlambat Mengumpulkan')
            ->assertSee('Menunggu Penilaian');
    }

    public function test_teacher_can_update_task_instruction_and_other_task_fields(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas Sebelum Diedit',
            'instruksi' => 'Instruksi lama.',
            'tenggat_waktu' => now()->addDay(),
        ]);
        $updatedInstruction = "**Instruksi diperbarui**\n\n- Langkah pertama\n- Langkah kedua";

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('data-instruksi="Instruksi lama."', false);

        $this->actingAs($teacher)
            ->put(route('guru.konten-mengajar.tugas.update', $task), [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'judul' => 'Tugas Setelah Diedit',
                'instruksi' => $updatedInstruction,
                'tenggat_waktu' => '2026-12-17T17:00',
                'jumlah_anggota_kelompok' => '',
            ])
            ->assertRedirect(route('guru.konten-mengajar', [
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'tab' => 'tugas',
            ]));

        $this->assertDatabaseHas('tugas_pelajarans', [
            'id' => $task->getKey(),
            'judul' => 'Tugas Setelah Diedit',
            'instruksi' => $updatedInstruction,
            'tenggat_waktu' => '2026-12-17 10:00:00',
        ]);
    }

    public function test_teacher_content_text_is_safely_rendered(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        $unsafeText = '<script>alert(1)</script>';
        MateriAjar::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Materi aman',
            'deskripsi' => $unsafeText,
        ]);
        $task = TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas aman',
            'instruksi' => $unsafeText,
            'tenggat_waktu' => now()->addDay(),
        ]);
        $evaluation = Evaluasi::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'ujian',
            'judul' => 'Ujian aman',
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(2),
        ]);
        $evaluation->soalEvaluasis()->create([
            'urutan' => 1,
            'tipe_soal' => SoalEvaluasi::TIPE_PILIHAN_GANDA,
            'pertanyaan' => $unsafeText,
            'opsi_jawaban' => [
                ['kode' => 'A', 'teks' => 'Satu'],
                ['kode' => 'B', 'teks' => 'Dua'],
                ['kode' => 'C', 'teks' => 'Tiga'],
                ['kode' => 'D', 'teks' => 'Empat'],
            ],
            'kunci_jawaban' => ['A'],
        ]);
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);
        PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'catatan_siswa' => $unsafeText,
            'status' => 'dikumpulkan',
        ]);

        foreach (['materi', 'tugas', 'ujian'] as $tab) {
            $response = $this->actingAs($teacher)
                ->get(route('guru.konten-mengajar', ['tab' => $tab]))
                ->assertOk();

            if ($tab === 'ujian') {
                $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
            }

            $response->assertDontSee($unsafeText, false);
        }

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee($unsafeText, false);
    }

    public function test_material_description_rich_text_is_formatted_and_unsafe_markup_is_removed(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        MateriAjar::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Materi dengan format',
            'deskripsi' => "### Judul deskripsi\n\n**Materi tebal**\n\nbaris pertama\nbaris kedua\n\n- Langkah satu\n- Langkah dua\n\n[tautan aman](https://example.com) [tautan berbahaya](javascript:alert(1))\n\n<script>alert(1)</script>",
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', ['tab' => 'materi']))
            ->assertOk()
            ->assertSee('data-rich-text-editor', false)
            ->assertSee('data-rich-text-input', false)
            ->assertSee('aria-label="Format deskripsi"', false)
            ->assertSee('<h3>Judul deskripsi</h3>', false)
            ->assertSee('<strong>Materi tebal</strong>', false)
            ->assertSee('<p>baris pertama<br>baris kedua</p>', false)
            ->assertSee('<ul>', false)
            ->assertSee('<a href="https://example.com">tautan aman</a>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('href="javascript:', false);
    }

    public function test_task_instruction_markdown_is_formatted_and_unsafe_markup_is_removed(): void
    {
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();
        TugasPelajaran::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => 'Tugas format',
            'instruksi' => "**Instruksi tebal** _miring_ ~~garis bawah~~\n\nbaris pertama\nbaris kedua\n\n- Langkah satu\n- Langkah dua\n\n[tautan aman](https://example.com) [tautan berbahaya](javascript:alert(1))\n\n<script>alert(1)</script>",
            'tenggat_waktu' => now()->addDay(),
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', ['tab' => 'tugas']))
            ->assertOk()
            ->assertSee('data-rich-text-editor', false)
            ->assertSee('aria-label="Format instruksi"', false)
            ->assertSee('<strong>Instruksi tebal</strong>', false)
            ->assertSee('<em>miring</em>', false)
            ->assertSee('<u>garis bawah</u>', false)
            ->assertSee('<p>baris pertama<br>baris kedua</p>', false)
            ->assertSee('<ul>', false)
            ->assertSee('<a href="https://example.com">tautan aman</a>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('href="javascript:', false);
    }

    public function test_teacher_can_open_google_forms_builder_and_store_multi_type_exam_with_images(): void
    {
        Storage::fake('public');
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.evaluasi.create', ['kategori' => 'ujian']))
            ->assertOk()
            ->assertSee('Total Poin:')
            ->assertSee('Pertanyaan')
            ->assertSee('Pengaturan')
            ->assertSee('Terbitkan Ujian');

        $image = UploadedFile::fake()->createWithContent(
            'diagram.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7Z0WQAAAAASUVORK5CYII='),
        );

        $response = $this->actingAs($teacher)->post(
            route('guru.konten-mengajar.evaluasi.store', ['kategori' => 'ujian']),
            [
                'from_builder' => '1',
                'judul' => 'UTS Pemrograman Web',
                'deskripsi' => 'Kerjakan dengan jujur.',
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'waktu_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'durasi_menit' => 90,
                'acak_soal' => '1',
                'acak_opsi' => '1',
                'anti_curang' => '1',
                'batas_pindah_tab' => 3,
                'tampilkan_nilai' => '1',
                'tampilkan_pembahasan' => '1',
                'status_publikasi' => 'terbit',
                'soals' => [
                    [
                        'tipe_soal' => SoalEvaluasi::TIPE_PILIHAN_GANDA,
                        'pertanyaan' => 'Protokol standar web adalah?',
                        'gambar_soal' => $image,
                        'opsi_jawaban' => [
                            ['kode' => 'A', 'teks' => 'FTP'],
                            ['kode' => 'B', 'teks' => 'HTTP'],
                            ['kode' => 'C', 'teks' => 'SMTP'],
                            ['kode' => 'D', 'teks' => 'SSH'],
                        ],
                        'kunci_jawaban' => ['B'],
                        'pembahasan' => 'HTTP digunakan untuk transfer hypertext.',
                        'bobot_nilai' => 20,
                        'wajib_diisi' => '1',
                    ],
                    [
                        'tipe_soal' => SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS,
                        'pertanyaan' => 'Pilih bahasa pemrograman sisi server:',
                        'opsi_jawaban' => [
                            ['kode' => 'A', 'teks' => 'PHP'],
                            ['kode' => 'B', 'teks' => 'CSS'],
                            ['kode' => 'C', 'teks' => 'Python'],
                            ['kode' => 'D', 'teks' => 'HTML'],
                        ],
                        'kunci_jawaban' => ['A', 'C'],
                        'bobot_nilai' => 25,
                        'wajib_diisi' => '1',
                    ],
                    [
                        'tipe_soal' => SoalEvaluasi::TIPE_ISIAN_SINGKAT,
                        'pertanyaan' => 'Kepanjangan HTML adalah?',
                        'kunci_jawaban' => ['HyperText Markup Language', 'Hypertext Markup Language'],
                        'bobot_nilai' => 15,
                        'wajib_diisi' => '1',
                    ],
                    [
                        'tipe_soal' => SoalEvaluasi::TIPE_ESAI,
                        'pertanyaan' => 'Jelaskan konsep MVC di Laravel!',
                        'kunci_jawaban' => ['Model mengelola data, View tampilan, Controller alur logika.'],
                        'bobot_nilai' => 40,
                        'wajib_diisi' => '0',
                    ],
                ],
            ],
        );

        $response->assertRedirect(route('guru.konten-mengajar', [
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'tab' => 'ujian',
        ]));

        $evaluasi = Evaluasi::query()->with('soalEvaluasis')->firstOrFail();
        $this->assertSame($profile->getKey(), $evaluasi->guru_profile_id);
        $this->assertTrue($evaluasi->acak_soal);
        $this->assertTrue($evaluasi->acak_opsi);
        $this->assertSame(3, $evaluasi->batas_pindah_tab);
        $this->assertTrue($evaluasi->tampilkan_nilai);
        $this->assertTrue($evaluasi->tampilkan_pembahasan);
        $this->assertCount(4, $evaluasi->soalEvaluasis);

        $firstQuestion = $evaluasi->soalEvaluasis[0];
        $this->assertNotNull($firstQuestion->gambar_soal);
        $this->assertStringStartsWith('soal-evaluasi/', $firstQuestion->gambar_soal);
        Storage::disk('public')->assertExists($firstQuestion->gambar_soal);
        $this->assertSame(['B'], $firstQuestion->kunci_jawaban);

        $complexQuestion = $evaluasi->soalEvaluasis[1];
        $this->assertSame(['A', 'C'], $complexQuestion->kunci_jawaban);

        $shortAnswerQuestion = $evaluasi->soalEvaluasis[2];
        $this->assertSame(['HyperText Markup Language', 'Hypertext Markup Language'], $shortAnswerQuestion->kunci_jawaban);

        $essayQuestion = $evaluasi->soalEvaluasis[3];
        $this->assertFalse($essayQuestion->wajib_diisi);
        $this->assertSame(40, $essayQuestion->bobot_nilai);

        // Verify list page shows badges and builder links
        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar', ['tab' => 'ujian']))
            ->assertOk()
            ->assertSee('4 Soal')
            ->assertSee('Total 100 Poin')
            ->assertSee('Anti-Curang · Maks 3x tab')
            ->assertSee('Edit Soal')
            ->assertSee('Hasil &amp; Koreksi', false)
            ->assertSee(route('guru.konten-mengajar.evaluasi.create', ['kategori' => 'ujian']), false);
    }

    public function test_exam_schedule_is_saved_in_utc_and_shown_in_local_time(): void
    {
        $this->travelTo('2026-12-16 04:50:00');
        [$teacher, , $kelas, $subject] = $this->createAssignedTeacher();

        $this->actingAs($teacher)
            ->post(route('guru.konten-mengajar.evaluasi.store', ['kategori' => 'ujian']), [
                'from_builder' => '1',
                'judul' => 'Jadwal Zona Waktu',
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'waktu_mulai' => '2026-12-16T11:45',
                'waktu_selesai' => '2026-12-16T17:00',
                'durasi_menit' => 60,
                'status_publikasi' => 'terbit',
                'soals' => [
                    [
                        'tipe_soal' => SoalEvaluasi::TIPE_PILIHAN_GANDA,
                        'pertanyaan' => 'Pertanyaan jadwal',
                        'opsi_jawaban' => [
                            ['kode' => 'A', 'teks' => 'Jawaban benar'],
                            ['kode' => 'B', 'teks' => 'Jawaban salah'],
                        ],
                        'kunci_jawaban' => ['A'],
                        'bobot_nilai' => 10,
                        'wajib_diisi' => '1',
                    ],
                ],
            ])
            ->assertRedirect();

        $evaluasi = Evaluasi::query()->where('judul', 'Jadwal Zona Waktu')->firstOrFail();

        $this->assertDatabaseHas('evaluasis', [
            'id' => $evaluasi->getKey(),
            'waktu_mulai' => '2026-12-16 04:45:00',
            'waktu_selesai' => '2026-12-16 10:00:00',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.evaluasi.edit', $evaluasi))
            ->assertOk()
            ->assertSee('2026-12-16T11:45');

        $student = User::factory()->withRole('siswa')->create();
        SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ]);

        $this->actingAs($student)
            ->get(route('siswa.pembelajaran', ['tab' => 'ujian']))
            ->assertOk()
            ->assertSee('Sedang Berlangsung')
            ->assertSee('11:45')
            ->assertSee('17:00');

        $this->get(route('siswa.ujian.kerjakan', $evaluasi))
            ->assertOk()
            ->assertSee('Jadwal Zona Waktu');
    }

    public function test_teacher_can_save_draft_update_questions_and_grade_essay_answers(): void
    {
        Storage::fake('public');
        [$teacher, $profile, $kelas, $subject] = $this->createAssignedTeacher();

        $draftResponse = $this->actingAs($teacher)->post(
            route('guru.konten-mengajar.evaluasi.store', ['kategori' => 'ujian']),
            [
                'from_builder' => '1',
                'stay_on_builder' => '1',
                'judul' => 'Ujian Draft',
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'waktu_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'durasi_menit' => 15,
                'status_publikasi' => 'draft',
                'soals' => [
                    [
                        'tipe_soal' => SoalEvaluasi::TIPE_ESAI,
                        'pertanyaan' => 'Jelaskan pengertian algoritma.',
                        'kunci_jawaban' => ['Urutan langkah logis'],
                        'bobot_nilai' => 50,
                        'wajib_diisi' => '1',
                    ],
                ],
            ],
        );

        $evaluasi = Evaluasi::query()->firstOrFail();
        $draftResponse->assertRedirect(route('guru.konten-mengajar.evaluasi.edit', [
            'evaluasi' => $evaluasi,
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]));
        $this->assertSame('draft', $evaluasi->status_publikasi);
        $this->assertNull($evaluasi->batas_pindah_tab);

        $essayQuestion = $evaluasi->soalEvaluasis()->firstOrFail();

        // Update evaluation & publish
        $this->actingAs($teacher)->put(
            route('guru.konten-mengajar.evaluasi.update', $evaluasi),
            [
                'from_builder' => '1',
                'judul' => 'Ujian Terbit',
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'waktu_mulai' => now()->addHour()->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'durasi_menit' => 25,
                'status_publikasi' => 'terbit',
                'soals' => [
                    [
                        'id' => $essayQuestion->getKey(),
                        'tipe_soal' => SoalEvaluasi::TIPE_ESAI,
                        'pertanyaan' => 'Jelaskan pengertian algoritma secara singkat.',
                        'kunci_jawaban' => ['Langkah sistematis menyelesaikan masalah'],
                        'bobot_nilai' => 50,
                        'wajib_diisi' => '1',
                    ],
                ],
            ],
        )->assertRedirect(route('guru.konten-mengajar', [
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'tab' => 'ujian',
        ]));

        $evaluasi->refresh();
        $this->assertSame('terbit', $evaluasi->status_publikasi);
        $this->assertSame('Ujian Terbit', $evaluasi->judul);

        // Simulate student submission with essay requiring manual grading
        $student = User::factory()->withRole('siswa')->create(['name' => 'Siswa Rajin']);
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '9876543210',
            'kelas_id' => $kelas->getKey(),
        ]);
        $attempt = HasilEvaluasi::query()->create([
            'evaluasi_id' => $evaluasi->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'waktu_mulai' => now()->subMinutes(15),
            'waktu_selesai' => now(),
            'skor_otomatis' => 40,
            'skor_esai' => 0,
            'total_skor' => 40,
            'status' => 'perlu_koreksi',
        ]);
        $jawaban = JawabanEvaluasi::query()->create([
            'hasil_evaluasi_id' => $attempt->getKey(),
            'soal_evaluasi_id' => $essayQuestion->getKey(),
            'jawaban_siswa' => ['Algoritma adalah langkah terstruktur untuk menyelesaikan persoalan.'],
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.evaluasi.edit', ['evaluasi' => $evaluasi, 'tab' => 'jawaban']))
            ->assertOk()
            ->assertSee('Siswa Rajin')
            ->assertSee('Perlu Koreksi Esai');

        $this->actingAs($teacher)
            ->patch(route('guru.konten-mengajar.evaluasi.koreksi', ['evaluasi' => $evaluasi, 'hasilEvaluasi' => $attempt]), [
                'scores' => [
                    $jawaban->getKey() => [
                        'skor_diperoleh' => 45,
                        'catatan_koreksi' => 'Penjelasan tepat dan jelas.',
                    ],
                ],
                'catatan_guru' => 'Pertahankan!',
            ])
            ->assertRedirect(route('guru.konten-mengajar.evaluasi.edit', [
                'evaluasi' => $evaluasi,
                'tab' => 'jawaban',
            ]));

        $attempt->refresh();
        $this->assertSame(45, $attempt->skor_esai);
        $this->assertSame(85, $attempt->total_skor);
        $this->assertSame('dinilai', $attempt->status);
    }

    public function test_teacher_cannot_edit_another_teachers_evaluation(): void
    {
        [$teacher, , $kelas, $subject] = $this->createAssignedTeacher();
        $otherTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Lain']);
        $otherProfile = GuruProfile::query()->create([
            'user_id' => $otherTeacher->getKey(),
            'nip' => '198501012010011099',
        ]);
        $otherEvaluation = Evaluasi::query()->create([
            'guru_profile_id' => $otherProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'kategori' => 'ujian',
            'judul' => 'Ujian Rahasia',
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(2),
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.konten-mengajar.evaluasi.edit', $otherEvaluation))
            ->assertNotFound();

        $this->actingAs($teacher)
            ->put(route('guru.konten-mengajar.evaluasi.update', $otherEvaluation), [
                'judul' => 'Diubah',
                'kelas_id' => $kelas->getKey(),
                'mata_pelajaran_id' => $subject->getKey(),
                'waktu_mulai' => now()->addDay()->format('Y-m-d\TH:i'),
                'waktu_selesai' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'durasi_menit' => 60,
            ])
            ->assertNotFound();
    }

    private function createAssignedTeacher(
        string $name = 'Guru Konten',
        string $nip = '198501012010011001',
    ): array {
        $teacher = User::factory()->withRole('guru')->create(['name' => $name]);
        $profile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => $nip,
        ]);
        $kelas = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika',
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);

        return [$teacher, $profile, $kelas, $subject];
    }
}
