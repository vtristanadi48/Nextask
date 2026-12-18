<?php

namespace Tests\Feature;

use App\Models\Evaluasi;
use App\Models\GuruProfile;
use App\Models\HasilEvaluasi;
use App\Models\JawabanEvaluasi;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\SiswaProfile;
use App\Models\SoalEvaluasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaUjianTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_student_can_submit_answers_and_receive_an_automatic_score(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$student, $kelas, $teacherProfile, $subject] = $this->createExamContext();
        $exam = $this->createExam($kelas, $teacherProfile, $subject);
        $question = $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA, ['A'], 10);
        $secondQuestion = $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA, ['B'], 10);
        $secondQuestion->update(['wajib_diisi' => false]);

        $response = $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertOk();

        $response
            ->assertSee($exam->judul)
            ->assertSee('Navigasi Soal')
            ->assertSee('data-question-panel="'.$question->getKey().'"', false)
            ->assertSee('data-exam-uncertain="'.$question->getKey().'"', false)
            ->assertSee('data-question-panel="'.$secondQuestion->getKey().'"', false)
            ->assertSee('aria-label="Buka soal 2"', false);
        $this->assertMatchesRegularExpression(
            sprintf('/<article[^>]*data-question-panel="%d"[^>]*\bhidden\b[^>]*>/', $secondQuestion->getKey()),
            $response->getContent(),
        );

        $this->post(route('siswa.ujian.submit', $exam), [
            'jawaban' => [$question->getKey() => 'A'],
        ])->assertRedirect(route('siswa.ujian.hasil', $exam));

        $attempt = HasilEvaluasi::query()->sole();
        $this->assertSame('selesai', $attempt->status);
        $this->assertSame(10, $attempt->total_skor);
        $this->assertDatabaseHas('jawaban_evaluasis', [
            'hasil_evaluasi_id' => $attempt->getKey(),
            'soal_evaluasi_id' => $question->getKey(),
            'is_benar' => true,
            'skor_diperoleh' => 10,
        ]);

        $this->get(route('siswa.ujian.hasil', $exam))
            ->assertOk()
            ->assertSee('Nilai Akhir')
            ->assertSee('10');
    }

    public function test_essay_answers_wait_for_teacher_review_while_objective_score_is_saved(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$student, $kelas, $teacherProfile, $subject] = $this->createExamContext();
        $exam = $this->createExam($kelas, $teacherProfile, $subject);
        $objectiveQuestion = $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA, ['A'], 10);
        $essayQuestion = $this->createQuestion($exam, SoalEvaluasi::TIPE_ESAI, [], 5);

        $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertOk();

        $this->post(route('siswa.ujian.submit', $exam), [
            'jawaban' => [
                $objectiveQuestion->getKey() => 'A',
                $essayQuestion->getKey() => 'Penjelasan siswa',
            ],
        ])->assertRedirect(route('siswa.ujian.hasil', $exam));

        $attempt = HasilEvaluasi::query()->sole();
        $this->assertSame('perlu_koreksi', $attempt->status);
        $this->assertSame(10, $attempt->skor_otomatis);
        $this->assertSame(10, $attempt->total_skor);
        $this->assertDatabaseHas('jawaban_evaluasis', [
            'hasil_evaluasi_id' => $attempt->getKey(),
            'soal_evaluasi_id' => $essayQuestion->getKey(),
            'jawaban_siswa' => json_encode(['Penjelasan siswa']),
            'is_benar' => null,
            'skor_diperoleh' => null,
        ]);

        $this->get(route('siswa.ujian.hasil', $exam))
            ->assertOk()
            ->assertSee('menunggu koreksi guru');
    }

    public function test_student_cannot_open_an_exam_for_another_class(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$student, , $teacherProfile, $subject] = $this->createExamContext();
        $otherClass = $this->createClass('XI RPL 2');
        $exam = $this->createExam($otherClass, $teacherProfile, $subject);

        $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertNotFound();
    }

    public function test_expired_active_attempt_is_finalized_instead_of_resumed(): void
    {
        $this->travelTo(now()->setTime(16, 17));
        [$student, $kelas, $teacherProfile, $subject] = $this->createExamContext();
        $exam = $this->createExam($kelas, $teacherProfile, $subject);
        $exam->update([
            'waktu_mulai' => now()->subDays(2),
            'waktu_selesai' => now()->setTime(16, 0),
        ]);
        $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA, ['A'], 10);
        $attempt = HasilEvaluasi::query()->create([
            'evaluasi_id' => $exam->getKey(),
            'siswa_profile_id' => $student->getKey(),
            'waktu_mulai' => now()->subMinutes(10),
            'status' => 'sedang_dikerjakan',
        ]);

        $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertRedirect(route('siswa.ujian.hasil', $exam));

        $this->assertSame('selesai', $attempt->refresh()->status);
    }

    public function test_invalid_nested_multi_choice_answers_are_rejected_without_submitting(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$student, $kelas, $teacherProfile, $subject] = $this->createExamContext();
        $exam = $this->createExam($kelas, $teacherProfile, $subject);
        $question = $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS, ['A'], 10);

        $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertOk();

        $this->from(route('siswa.ujian.kerjakan', $exam))
            ->followingRedirects()
            ->post(route('siswa.ujian.submit', $exam), [
                'jawaban' => [$question->getKey() => [['A']]],
            ])
            ->assertOk()
            ->assertSee('Format pilihan jawaban tidak valid.');

        $attempt = HasilEvaluasi::query()->sole();
        $this->assertSame('sedang_dikerjakan', $attempt->status);
        $this->assertSame(0, JawabanEvaluasi::query()->count());
    }

    public function test_exceeding_the_tab_switch_limit_submits_saved_answers_without_required_answer_validation(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$student, $kelas, $teacherProfile, $subject] = $this->createExamContext();
        $exam = $this->createExam($kelas, $teacherProfile, $subject);
        $exam->update(['batas_pindah_tab' => 1]);
        $question = $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA, ['A'], 10);

        $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertOk();
        $this->patch(route('siswa.ujian.autosave', $exam), [
            'ragu_ragu' => [$question->getKey() => '1'],
        ])->assertOk();
        $this->get(route('siswa.ujian.kerjakan', $exam))
            ->assertOk()
            ->assertSee('aria-pressed="true"', false);

        $this->post(route('siswa.ujian.tab-switch', $exam))
            ->assertOk()
            ->assertJsonPath('auto_submit', false);
        $this->post(route('siswa.ujian.tab-switch', $exam))
            ->assertOk()
            ->assertJsonPath('jumlah_pindah_tab', 2)
            ->assertJsonPath('auto_submit', true)
            ->assertJsonPath('result_url', route('siswa.ujian.hasil', $exam));

        $attempt = HasilEvaluasi::query()->sole();
        $savedAnswer = JawabanEvaluasi::query()->sole();

        $this->assertSame('selesai', $attempt->status);
        $this->assertTrue($attempt->dikirim_karena_pindah_tab);
        $this->assertSame([], $savedAnswer->jawaban_siswa);
        $this->assertTrue($savedAnswer->ragu_ragu);

        $this->get(route('siswa.ujian.hasil', $exam))
            ->assertOk()
            ->assertSee('batas perpindahan tab terlampaui');
    }

    public function test_submission_after_the_deadline_uses_only_the_last_saved_answers(): void
    {
        $this->travelTo(now()->setTime(10, 0));
        [$student, $kelas, $teacherProfile, $subject] = $this->createExamContext();
        $exam = $this->createExam($kelas, $teacherProfile, $subject);
        $question = $this->createQuestion($exam, SoalEvaluasi::TIPE_PILIHAN_GANDA, ['A'], 10);

        $this->actingAs($student->user)
            ->get(route('siswa.ujian.kerjakan', $exam))
            ->assertOk();
        $this->patch(route('siswa.ujian.autosave', $exam), [
            'jawaban' => [$question->getKey() => 'A'],
        ])->assertOk();

        $this->travelTo(now()->addMinutes(31));
        $this->post(route('siswa.ujian.submit', $exam), [
            'jawaban' => [$question->getKey() => 'B'],
        ])->assertRedirect(route('siswa.ujian.hasil', $exam));

        $attempt = HasilEvaluasi::query()->sole();
        $savedAnswer = JawabanEvaluasi::query()->sole();
        $this->assertSame('selesai', $attempt->status);
        $this->assertSame(10, $attempt->total_skor);
        $this->assertSame(['A'], $savedAnswer->jawaban_siswa);
    }

    private function createClass(string $name = 'X RPL 1'): Kelas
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
     * @return array{SiswaProfile, Kelas, GuruProfile, MataPelajaran}
     */
    private function createExamContext(): array
    {
        $kelas = $this->createClass();
        $student = User::factory()->withRole('siswa')->create();
        $studentProfile = SiswaProfile::query()->create([
            'user_id' => $student->getKey(),
            'nisn' => '1234567890',
            'kelas_id' => $kelas->getKey(),
        ])->load('user');
        $teacher = User::factory()->withRole('guru')->create();
        $teacherProfile = GuruProfile::query()->create([
            'user_id' => $teacher->getKey(),
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT'.random_int(100, 999),
            'nama_mapel' => 'Matematika',
        ]);

        return [$studentProfile, $kelas, $teacherProfile, $subject];
    }

    private function createExam(Kelas $kelas, GuruProfile $teacherProfile, MataPelajaran $subject): Evaluasi
    {
        return Evaluasi::query()->create([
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
    }

    /**
     * @param  array<int, string>  $answerKey
     */
    private function createQuestion(Evaluasi $exam, string $type, array $answerKey, int $points): SoalEvaluasi
    {
        return $exam->soalEvaluasis()->create([
            'urutan' => (int) $exam->soalEvaluasis()->max('urutan') + 1,
            'tipe_soal' => $type,
            'pertanyaan' => 'Pertanyaan '.$type,
            'opsi_jawaban' => $type === SoalEvaluasi::TIPE_ESAI
                ? []
                : [
                    ['kode' => 'A', 'teks' => 'Jawaban A'],
                    ['kode' => 'B', 'teks' => 'Jawaban B'],
                ],
            'kunci_jawaban' => $answerKey,
            'bobot_nilai' => $points,
            'wajib_diisi' => true,
        ]);
    }
}
