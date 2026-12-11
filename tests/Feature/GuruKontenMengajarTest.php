<?php

namespace Tests\Feature;

use App\Models\Evaluasi;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\MateriAjar;
use App\Models\PengumpulanTugas;
use App\Models\SiswaProfile;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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

        foreach (['tugas', 'tugas-kelompok', 'ujian', 'quiz', 'cek-tugas'] as $tab) {
            $this->get(route('guru.konten-mengajar', ['tab' => $tab]))->assertOk();
        }
    }

    public function test_assigned_teacher_can_render_each_content_tab(): void
    {
        [$teacher, , $kelas] = $this->createAssignedTeacher();

        foreach (['materi', 'tugas', 'tugas-kelompok', 'ujian', 'quiz', 'cek-tugas'] as $tab) {
            $response = $this->actingAs($teacher)
                ->get(route('guru.konten-mengajar', ['tab' => $tab]));

            $response->assertOk();

            if ($tab === 'materi') {
                $response->assertSee($kelas->nama_kelas);
            }
        }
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
            ->assertRedirect(route('guru.konten-mengajar', ['tab' => 'cek-tugas']));

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id' => $submission->getKey(),
            'nilai' => 87,
            'feedback_guru' => 'Argumen sudah jelas.',
            'status' => 'dinilai',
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

    public function test_teacher_can_create_group_tasks_and_quiz_questions_for_an_assigned_subject(): void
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

        $this->post(route('guru.konten-mengajar.evaluasi.store', ['kategori' => 'quiz']), [
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'judul' => 'Quiz Persamaan',
            'waktu_mulai' => now()->addDay()->format('Y-m-d H:i:s'),
            'waktu_selesai' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'durasi_menit' => 20,
        ])->assertRedirect(route('guru.konten-mengajar', [
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'tab' => 'quiz',
        ]));

        $evaluation = Evaluasi::query()->firstOrFail();
        $this->assertSame('terbit', $evaluation->status_publikasi);

        $this->post(route('guru.konten-mengajar.soal.store', $evaluation), [
            'pertanyaan' => 'Berapakah 2 + 2?',
            'opsi_a' => '2',
            'opsi_b' => '3',
            'opsi_c' => '4',
            'opsi_d' => '5',
            'kunci_jawaban' => 'C',
            'bobot_nilai' => 10,
        ])->assertRedirect(route('guru.konten-mengajar', ['tab' => 'quiz']));

        $this->assertDatabaseHas('soal_evaluasis', [
            'evaluasi_id' => $evaluation->getKey(),
            'kunci_jawaban' => 'C',
            'bobot_nilai' => 10,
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
            'kategori' => 'quiz',
            'judul' => 'Quiz aman',
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDays(2),
        ]);
        $evaluation->soalEvaluasis()->create([
            'pertanyaan' => $unsafeText,
            'opsi_a' => 'Satu',
            'opsi_b' => 'Dua',
            'opsi_c' => 'Tiga',
            'opsi_d' => 'Empat',
            'kunci_jawaban' => 'A',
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

        foreach (['materi', 'tugas', 'quiz', 'cek-tugas'] as $tab) {
            $response = $this->actingAs($teacher)
                ->get(route('guru.konten-mengajar', ['tab' => $tab]))
                ->assertOk();

            if (! in_array($tab, ['materi', 'tugas'], true)) {
                $response->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
            }

            $response->assertDontSee($unsafeText, false);
        }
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
