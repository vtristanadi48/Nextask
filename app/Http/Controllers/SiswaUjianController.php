<?php

namespace App\Http\Controllers;

use App\Models\Evaluasi;
use App\Models\HasilEvaluasi;
use App\Models\JawabanEvaluasi;
use App\Models\SiswaProfile;
use App\Models\SoalEvaluasi;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SiswaUjianController extends Controller
{
    public function show(Request $request, Evaluasi $evaluasi): View|RedirectResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->assertAccessibleExam($evaluasi, $studentProfile);
        $evaluasi->load('soalEvaluasis');

        abort_if($evaluasi->soalEvaluasis->isEmpty(), 409, 'Ujian belum memiliki soal. Hubungi guru.');

        $attempt = $this->attemptFor($evaluasi, $studentProfile);
        if ($attempt !== null && $attempt->status !== 'sedang_dikerjakan') {
            return redirect()->route('siswa.ujian.hasil', $evaluasi);
        }

        if ($attempt === null) {
            abort_unless(
                now()->betweenIncluded($evaluasi->waktu_mulai, $evaluasi->waktu_selesai),
                404,
            );
            $attempt = $this->startAttempt($evaluasi, $studentProfile);
        }

        $deadline = $this->deadline($evaluasi, $attempt);
        if (now()->greaterThanOrEqualTo($deadline)) {
            $this->finalizeAttempt($evaluasi, $attempt, $this->storedAnswers($attempt, $evaluasi->soalEvaluasis));

            return redirect()->route('siswa.ujian.hasil', $evaluasi);
        }

        $savedAnswers = $attempt->jawabanEvaluasis()
            ->get()
            ->keyBy('soal_evaluasi_id');
        $questions = $evaluasi->soalEvaluasis
            ->map(function (SoalEvaluasi $question) use ($evaluasi, $attempt, $savedAnswers): array {
                $options = $question->opsi_jawaban ?? [];
                if ($evaluasi->acak_opsi) {
                    $options = collect($options)
                        ->sortBy(fn (array $option): string => $this->shuffleKey($attempt, $question, $option['kode']))
                        ->values()
                        ->all();
                }

                $savedAnswer = $savedAnswers->get($question->getKey())?->jawaban_siswa;

                return [
                    'id' => $question->getKey(),
                    'urutan' => $question->urutan,
                    'tipe_soal' => $question->tipe_soal,
                    'pertanyaan' => $question->pertanyaan,
                    'gambar_url' => $question->gambar_soal !== null
                        ? asset('storage/'.$question->gambar_soal)
                        : null,
                    'opsi_jawaban' => $options,
                    'bobot_nilai' => $question->bobot_nilai,
                    'wajib_diisi' => $question->wajib_diisi,
                    'jawaban' => is_array($savedAnswer) ? $savedAnswer : [],
                ];
            });

        if ($evaluasi->acak_soal) {
            $questions = $questions
                ->sortBy(fn (array $question): string => $this->shuffleKey($attempt, $question['id']))
                ->values();
        }

        return view('siswa.ujian-kerjakan', [
            'evaluasi' => $evaluasi,
            'attempt' => $attempt,
            'questions' => $questions,
            'deadlineTimestamp' => $deadline->timestamp,
            'autoSubmit' => $evaluasi->batas_pindah_tab !== null
                && $attempt->jumlah_pindah_tab > $evaluasi->batas_pindah_tab,
        ]);
    }

    public function autosave(Request $request, Evaluasi $evaluasi): JsonResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->assertAccessibleExam($evaluasi, $studentProfile);
        $validated = $request->validate([
            'jawaban' => ['nullable', 'array'],
        ]);
        $attempt = $this->activeAttempt($evaluasi, $studentProfile);

        $questions = $evaluasi->soalEvaluasis()->get();
        $answers = $this->normalizeAnswers($questions, $validated['jawaban'] ?? [], false);

        DB::transaction(function () use ($evaluasi, $attempt, $questions, $answers): void {
            $lockedAttempt = HasilEvaluasi::query()
                ->whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($lockedAttempt->status !== 'sedang_dikerjakan', 409, 'Ujian ini sudah dikumpulkan.');
            abort_if(
                now()->greaterThanOrEqualTo($this->deadline($evaluasi, $lockedAttempt)),
                422,
                'Waktu ujian sudah berakhir.',
            );

            foreach ($questions as $question) {
                JawabanEvaluasi::query()->updateOrCreate(
                    [
                        'hasil_evaluasi_id' => $lockedAttempt->getKey(),
                        'soal_evaluasi_id' => $question->getKey(),
                    ],
                    [
                        'jawaban_siswa' => $answers[$question->getKey()] ?? [],
                        'is_benar' => null,
                        'skor_diperoleh' => null,
                    ],
                );
            }
        });

        return response()->json(['saved' => true]);
    }

    public function tabSwitch(Request $request, Evaluasi $evaluasi): JsonResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->assertAccessibleExam($evaluasi, $studentProfile);
        $attempt = $this->activeAttempt($evaluasi, $studentProfile);

        $attempt = DB::transaction(function () use ($attempt): HasilEvaluasi {
            $lockedAttempt = HasilEvaluasi::query()
                ->whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_if($lockedAttempt->status !== 'sedang_dikerjakan', 409, 'Ujian ini sudah dikumpulkan.');

            $lockedAttempt->increment('jumlah_pindah_tab');

            return $lockedAttempt->refresh();
        });

        return response()->json([
            'jumlah_pindah_tab' => $attempt->jumlah_pindah_tab,
            'auto_submit' => $evaluasi->batas_pindah_tab !== null
                && $attempt->jumlah_pindah_tab > $evaluasi->batas_pindah_tab,
        ]);
    }

    public function submit(Request $request, Evaluasi $evaluasi): RedirectResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->assertAccessibleExam($evaluasi, $studentProfile);
        $validated = $request->validate([
            'jawaban' => ['nullable', 'array'],
        ]);
        $attempt = $this->activeAttempt($evaluasi, $studentProfile);

        if ($attempt->status !== 'sedang_dikerjakan') {
            return redirect()->route('siswa.ujian.hasil', $evaluasi);
        }

        $questions = $evaluasi->soalEvaluasis()->get();
        $deadlineReached = now()->greaterThanOrEqualTo($this->deadline($evaluasi, $attempt));
        if ($deadlineReached) {
            $answers = $this->storedAnswers($attempt, $questions);
        } else {
            $answersInput = array_key_exists('jawaban', $request->all())
                ? ($validated['jawaban'] ?? [])
                : $this->storedAnswerInput($attempt, $questions);
            $answers = $this->normalizeAnswers($questions, $answersInput, true);
        }

        $this->finalizeAttempt($evaluasi, $attempt, $answers);

        return redirect()->route('siswa.ujian.hasil', $evaluasi)
            ->with('status', 'Jawaban ujian berhasil dikumpulkan.');
    }

    public function result(Request $request, Evaluasi $evaluasi): View|RedirectResponse
    {
        $studentProfile = $this->studentProfile($request);
        $this->assertAccessibleExam($evaluasi, $studentProfile);
        $evaluasi->load('soalEvaluasis');
        $attempt = $this->attemptFor($evaluasi, $studentProfile);
        abort_if($attempt === null, 404);

        if ($attempt->status === 'sedang_dikerjakan') {
            if (now()->greaterThanOrEqualTo($this->deadline($evaluasi, $attempt))) {
                $this->finalizeAttempt($evaluasi, $attempt, $this->storedAnswers($attempt, $evaluasi->soalEvaluasis));
                $attempt->refresh();
            } else {
                return redirect()->route('siswa.ujian.kerjakan', $evaluasi);
            }
        }

        $attempt->load('jawabanEvaluasis.soalEvaluasi');

        return view('siswa.ujian-hasil', [
            'evaluasi' => $evaluasi,
            'attempt' => $attempt,
            'showScore' => $evaluasi->tampilkan_nilai,
            'showReview' => $evaluasi->tampilkan_nilai && $evaluasi->tampilkan_pembahasan,
        ]);
    }

    private function studentProfile(Request $request): SiswaProfile
    {
        $studentProfile = $request->user()->siswaProfile;
        abort_if($studentProfile === null, 403, 'Profil siswa belum tersedia.');

        return $studentProfile;
    }

    private function assertAccessibleExam(Evaluasi $evaluasi, SiswaProfile $studentProfile): void
    {
        abort_unless(
            $studentProfile->kelas_id !== null
                && $evaluasi->kategori === 'ujian'
                && $evaluasi->status_publikasi === 'terbit'
                && (int) $evaluasi->kelas_id === (int) $studentProfile->kelas_id,
            404,
        );
    }

    private function startAttempt(Evaluasi $evaluasi, SiswaProfile $studentProfile): HasilEvaluasi
    {
        return DB::transaction(function () use ($evaluasi, $studentProfile): HasilEvaluasi {
            $lockedEvaluation = Evaluasi::query()
                ->whereKey($evaluasi->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(
                now()->betweenIncluded($lockedEvaluation->waktu_mulai, $lockedEvaluation->waktu_selesai),
                404,
            );

            $attempt = HasilEvaluasi::query()
                ->where('evaluasi_id', $lockedEvaluation->getKey())
                ->where('siswa_profile_id', $studentProfile->getKey())
                ->lockForUpdate()
                ->first();

            if ($attempt !== null) {
                return $attempt;
            }

            return HasilEvaluasi::query()->create([
                'evaluasi_id' => $lockedEvaluation->getKey(),
                'siswa_profile_id' => $studentProfile->getKey(),
                'waktu_mulai' => now(),
                'status' => 'sedang_dikerjakan',
            ]);
        });
    }

    private function activeAttempt(Evaluasi $evaluasi, SiswaProfile $studentProfile): HasilEvaluasi
    {
        $attempt = $this->attemptFor($evaluasi, $studentProfile);
        abort_if($attempt === null, 404);
        abort_if($attempt->status !== 'sedang_dikerjakan', 409, 'Ujian ini sudah dikumpulkan.');

        return $attempt;
    }

    private function attemptFor(Evaluasi $evaluasi, SiswaProfile $studentProfile): ?HasilEvaluasi
    {
        return HasilEvaluasi::query()
            ->where('evaluasi_id', $evaluasi->getKey())
            ->where('siswa_profile_id', $studentProfile->getKey())
            ->first();
    }

    private function deadline(Evaluasi $evaluasi, HasilEvaluasi $attempt): Carbon
    {
        $durationDeadline = $attempt->waktu_mulai->copy()->addMinutes($evaluasi->durasi_menit);

        return $evaluasi->waktu_selesai->lessThan($durationDeadline)
            ? $evaluasi->waktu_selesai->copy()
            : $durationDeadline;
    }

    /**
     * @param  EloquentCollection<int, SoalEvaluasi>  $questions
     * @return array<int, array<int, string>>
     */
    private function normalizeAnswers(EloquentCollection $questions, array $rawAnswers, bool $requireRequired): array
    {
        $questionIds = $questions->modelKeys();
        $allowedQuestionIds = array_fill_keys(array_map('strval', $questionIds), true);
        foreach (array_keys($rawAnswers) as $questionId) {
            if (! isset($allowedQuestionIds[(string) $questionId])) {
                throw ValidationException::withMessages([
                    'jawaban' => 'Jawaban berisi nomor soal yang tidak termasuk dalam ujian ini.',
                ]);
            }
        }

        $answers = [];

        foreach ($questions as $question) {
            $rawAnswer = $rawAnswers[$question->getKey()] ?? null;
            $options = is_array($question->opsi_jawaban) ? $question->opsi_jawaban : [];
            $validOptionCodes = array_column($options, 'kode');

            if ($question->tipe_soal === SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS) {
                if ($rawAnswer !== null && ! is_array($rawAnswer)) {
                    throw ValidationException::withMessages([
                        "jawaban.{$question->getKey()}" => 'Pilih jawaban yang tersedia untuk soal ini.',
                    ]);
                }

                $rawChoices = $rawAnswer ?? [];
                foreach ($rawChoices as $choice) {
                    if (! is_string($choice)) {
                        throw ValidationException::withMessages([
                            "jawaban.{$question->getKey()}" => 'Format pilihan jawaban tidak valid.',
                        ]);
                    }
                }

                $nonEmptyChoices = array_filter($rawChoices, fn (string $code): bool => $code !== '');
                $answer = array_values(array_unique(array_filter(
                    $rawChoices,
                    fn (string $code): bool => $code !== '' && in_array($code, $validOptionCodes, true),
                )));
                if (count($answer) !== count($nonEmptyChoices)) {
                    throw ValidationException::withMessages([
                        "jawaban.{$question->getKey()}" => 'Pilihan jawaban tidak valid.',
                    ]);
                }
            } elseif (in_array($question->tipe_soal, [SoalEvaluasi::TIPE_PILIHAN_GANDA, SoalEvaluasi::TIPE_ISIAN_SINGKAT, SoalEvaluasi::TIPE_ESAI], true)) {
                if ($rawAnswer !== null && ! is_string($rawAnswer)) {
                    throw ValidationException::withMessages([
                        "jawaban.{$question->getKey()}" => 'Format jawaban tidak valid.',
                    ]);
                }

                $textAnswer = trim((string) $rawAnswer);
                if (mb_strlen($textAnswer) > 10000) {
                    throw ValidationException::withMessages([
                        "jawaban.{$question->getKey()}" => 'Jawaban maksimal 10.000 karakter.',
                    ]);
                }

                if ($question->tipe_soal === SoalEvaluasi::TIPE_PILIHAN_GANDA && $textAnswer !== '') {
                    if (! in_array($textAnswer, $validOptionCodes, true)) {
                        throw ValidationException::withMessages([
                            "jawaban.{$question->getKey()}" => 'Pilihan jawaban tidak valid.',
                        ]);
                    }
                    $answer = [$textAnswer];
                } else {
                    $answer = $textAnswer === '' ? [] : [$textAnswer];
                }
            } else {
                throw ValidationException::withMessages([
                    'jawaban' => 'Ujian memiliki tipe soal yang belum didukung.',
                ]);
            }

            if ($requireRequired && $question->wajib_diisi && $answer === []) {
                throw ValidationException::withMessages([
                    "jawaban.{$question->getKey()}" => 'Soal ini wajib dijawab sebelum ujian dikumpulkan.',
                ]);
            }

            $answers[$question->getKey()] = $answer;
        }

        return $answers;
    }

    /**
     * @param  EloquentCollection<int, SoalEvaluasi>  $questions
     * @return array<int, array<int, string>>
     */
    private function storedAnswers(HasilEvaluasi $attempt, EloquentCollection $questions): array
    {
        $storedAnswers = $attempt->jawabanEvaluasis()
            ->get()
            ->keyBy('soal_evaluasi_id');

        return $questions->mapWithKeys(function (SoalEvaluasi $question) use ($storedAnswers): array {
            $answer = $storedAnswers->get($question->getKey())?->jawaban_siswa;
            if (! is_array($answer) || $answer === []) {
                return [$question->getKey() => []];
            }

            if ($question->tipe_soal === SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS) {
                return [$question->getKey() => $answer];
            }

            return [$question->getKey() => (string) ($answer[0] ?? '') === ''
                ? []
                : [(string) $answer[0]]];
        })->all();
    }

    /**
     * @param  EloquentCollection<int, SoalEvaluasi>  $questions
     * @return array<int, string|array<int, string>>
     */
    private function storedAnswerInput(HasilEvaluasi $attempt, EloquentCollection $questions): array
    {
        $storedAnswers = $this->storedAnswers($attempt, $questions);

        return $questions->mapWithKeys(function (SoalEvaluasi $question) use ($storedAnswers): array {
            $answer = $storedAnswers[$question->getKey()] ?? [];

            return [$question->getKey() => $question->tipe_soal === SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS
                ? $answer
                : ($answer[0] ?? '')];
        })->all();
    }

    /**
     * @param  array<int, array<int, string>>  $answers
     */
    private function finalizeAttempt(Evaluasi $evaluasi, HasilEvaluasi $attempt, array $answers): void
    {
        DB::transaction(function () use ($evaluasi, $attempt, $answers): void {
            $lockedAttempt = HasilEvaluasi::query()
                ->whereKey($attempt->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            if ($lockedAttempt->status !== 'sedang_dikerjakan') {
                return;
            }

            $questions = $evaluasi->soalEvaluasis()->get();
            if (now()->greaterThanOrEqualTo($this->deadline($evaluasi, $lockedAttempt))) {
                $answers = $this->storedAnswers($lockedAttempt, $questions);
            }

            $automaticScore = 0;
            $hasEssay = false;

            foreach ($questions as $question) {
                $answer = $answers[$question->getKey()] ?? [];
                [$isCorrect, $score] = $this->gradeAnswer($question, $answer);
                $hasEssay = $hasEssay || $question->tipe_soal === SoalEvaluasi::TIPE_ESAI;
                $automaticScore += $score ?? 0;

                JawabanEvaluasi::query()->updateOrCreate(
                    [
                        'hasil_evaluasi_id' => $lockedAttempt->getKey(),
                        'soal_evaluasi_id' => $question->getKey(),
                    ],
                    [
                        'jawaban_siswa' => $answer,
                        'is_benar' => $isCorrect,
                        'skor_diperoleh' => $score,
                    ],
                );
            }

            $lockedAttempt->update([
                'waktu_selesai' => now(),
                'skor_otomatis' => $automaticScore,
                'skor_esai' => 0,
                'total_skor' => $automaticScore,
                'status' => $hasEssay ? 'perlu_koreksi' : 'selesai',
            ]);
        });
    }

    /**
     * @param  array<int, string>  $answer
     * @return array{?bool, ?int}
     */
    private function gradeAnswer(SoalEvaluasi $question, array $answer): array
    {
        if ($question->tipe_soal === SoalEvaluasi::TIPE_ESAI) {
            return [null, null];
        }

        $keys = is_array($question->kunci_jawaban) ? $question->kunci_jawaban : [];
        if (in_array($question->tipe_soal, [SoalEvaluasi::TIPE_PILIHAN_GANDA, SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS], true)) {
            $expected = array_values(array_unique(array_map('strval', $keys)));
            $actual = array_values(array_unique(array_map('strval', $answer)));
            sort($expected);
            sort($actual);
            $isCorrect = $expected !== [] && $expected === $actual;
        } else {
            $submittedAnswer = mb_strtolower(trim((string) ($answer[0] ?? '')));
            $isCorrect = $submittedAnswer !== '' && in_array(
                $submittedAnswer,
                array_map(fn ($key): string => mb_strtolower(trim((string) $key)), $keys),
                true,
            );
        }

        return [$isCorrect, $isCorrect ? $question->bobot_nilai : 0];
    }

    private function shuffleKey(HasilEvaluasi $attempt, SoalEvaluasi|int $question, ?string $optionCode = null): string
    {
        $questionId = $question instanceof SoalEvaluasi ? $question->getKey() : $question;

        return hash_hmac(
            'sha256',
            $attempt->getKey().':'.$questionId.':'.($optionCode ?? ''),
            (string) config('app.key'),
        );
    }
}
