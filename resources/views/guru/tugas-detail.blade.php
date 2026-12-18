@extends('layouts.dashboard')

@section('title', 'Detail Tugas - Nextask')

@section('content')
    @php
        $taskTab = $task->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas';
        $backUrl = route('guru.konten-mengajar', [
            'tab' => $taskTab,
            'kelas_id' => $task->kelas_id,
            'mata_pelajaran_id' => $task->mata_pelajaran_id,
        ]);
        $renderRichText = static function (string $content): string {
            return str_replace(
                ['<del>', '</del>'],
                ['<u>', '</u>'],
                \Illuminate\Support\Str::markdown(\App\Support\MarkdownContent::normalizeInlineEmphasis($content), [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                    'renderer' => ['soft_break' => '<br>'],
                ]),
            );
        };
    @endphp

    <div class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="flex flex-col gap-4">
            <a class="w-fit text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ $backUrl }}">← Kembali ke {{ $task->jenis === 'kelompok' ? 'Tugas Kelompok' : 'Tugas Individu' }}</a>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-blue-600 dark:text-blue-300">Ruang Guru</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Detail Tugas</h1>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Informasi tugas dan pengumpulan siswa.</p>
            </div>
        </header>

        <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-6">
            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200">{{ $task->jenis === 'kelompok' ? 'Tugas Kelompok' : 'Tugas Individu' }}</span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $task->kelas->nama_kelas }}</span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $task->mataPelajaran->nama_mapel }}</span>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex min-w-0 flex-col gap-3">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">{{ $task->judul }}</h2>
                    <div class="task-instruction-content text-sm leading-relaxed text-slate-600 dark:text-slate-300 [&_a]:text-blue-700 [&_a]:underline [&_h3]:font-semibold [&_h3]:text-slate-800 [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-2 [&_strong]:font-semibold [&_ul]:list-disc [&_ul]:pl-5 dark:[&_a]:text-blue-300 dark:[&_h3]:text-slate-100">
                        {!! $renderRichText($task->instruksi) !!}
                    </div>
                </div>
                <div class="flex shrink-0 flex-col gap-2 rounded-xl bg-slate-50 p-4 text-sm dark:bg-slate-800">
                    <p class="font-semibold text-slate-800 dark:text-slate-100">Tenggat</p>
                    <p class="text-slate-600 dark:text-slate-300">{{ $task->deadlineInLocalTimezone()->format('d/m/Y H:i') }}</p>
                    @if ($task->jenis === 'kelompok')
                        <p class="mt-2 font-semibold text-slate-800 dark:text-slate-100">Anggota maksimal</p>
                        <p class="text-slate-600 dark:text-slate-300">{{ $task->jumlah_anggota_kelompok }} orang per kelompok</p>
                    @endif
                </div>
            </div>

            @if ($task->file_lampiran)
                <a class="w-fit rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-blue-950" href="{{ asset('storage/'.$task->file_lampiran) }}" target="_blank" rel="noopener">Lihat / Unduh Lampiran Tugas</a>
            @endif
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <header class="flex flex-col gap-1 border-b border-slate-200 p-5 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Pengumpulan Siswa</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Tinjau jawaban dan berikan nilai atau umpan balik.</p>
                </div>
                <span class="w-fit rounded-full bg-blue-50 px-3 py-1.5 text-sm font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-200">{{ $submissions->total() }} pengumpulan</span>
            </header>

            @if ($submissions->isEmpty())
                <p class="p-6 text-sm text-slate-500 dark:text-slate-400">Belum ada data pengumpulan untuk tugas ini.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Nama Siswa / Kelompok</th>
                                <th class="px-4 py-3">Waktu Kumpul</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">File Jawaban</th>
                                <th class="px-5 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($submissions as $submission)
                                @php
                                    $oldReviewSubmissionId = old('pengumpulan_tugas_id');
                                    $hasReviewInput = is_scalar($oldReviewSubmissionId)
                                        && (int) $oldReviewSubmissionId === (int) $submission->getKey();
                                    $isLateSubmission = $submission->waktu_kumpul !== null
                                        && $submission->waktu_kumpul->greaterThan($task->tenggat_waktu);
                                    $oldReviewFeedback = old('feedback_guru');
                                    $oldReviewScore = old('nilai');
                                    $oldReviewFeedbackText = $hasReviewInput && is_scalar($oldReviewFeedback)
                                        ? (string) $oldReviewFeedback
                                        : '';
                                    $oldReviewScoreValue = $hasReviewInput && is_scalar($oldReviewScore)
                                        ? (string) $oldReviewScore
                                        : '';
                                @endphp
                                <tr>
                                    <td class="px-5 py-4 font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $submission->nama_kelompok ?: ($submission->siswaProfile?->user?->name ?? 'Siswa') }}
                                        @if ($task->jenis === 'kelompok')
                                            <span class="mt-1 block text-xs font-normal text-slate-500 dark:text-slate-400">
                                                Anggota: {{ $submission->anggota->map(fn ($member) => $member->siswaProfile?->user?->name)->filter()->join(', ') ?: ($submission->siswaProfile?->user?->name ?? 'Siswa') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ $submission->waktu_kumpul?->copy()->setTimezone(config('app.local_timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-4">
                                        @if ($submission->status === 'dinilai')
                                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-200">Sudah Dinilai</span>
                                        @elseif ($submission->status === 'revisi')
                                            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-200">Perlu Revisi</span>
                                        @elseif (in_array($submission->status, ['dikumpulkan', 'menunggu'], true))
                                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-200">Menunggu Penilaian</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Belum Mengumpulkan</span>
                                        @endif
                                        @if ($isLateSubmission)
                                            <span class="mt-1 inline-block rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800 dark:bg-rose-950 dark:text-rose-200">Terlambat Mengumpulkan</span>
                                        @endif
                                        @if ($submission->nilai !== null)
                                            <span class="ml-1 text-xs font-semibold text-slate-600 dark:text-slate-300">{{ $submission->nilai }}/100</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($submission->file_jawaban)
                                            <a class="font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ asset('storage/'.$submission->file_jawaban) }}" target="_blank" rel="noopener">Lihat Jawaban</a>
                                        @else
                                            <span class="text-slate-400">Tidak ada file</span>
                                        @endif
                                        @if ($submission->catatan_siswa)
                                            <p class="mt-1 max-w-xs text-xs text-slate-500 dark:text-slate-400">{{ $submission->catatan_siswa }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($submission->status !== 'belum_mengumpulkan')
                                            <button
                                                class="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-800"
                                                type="button"
                                                data-open-review="submission-review-{{ $submission->getKey() }}"
                                            >Lihat Tugas</button>
                                        @else
                                            <span class="text-xs text-slate-400">Belum ada jawaban</span>
                                        @endif
                                        @if ($submission->status !== 'belum_mengumpulkan')
                                            <dialog
                                                class="m-auto max-h-[90vh] w-[min(56rem,calc(100%-2rem))] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/50 dark:border-slate-700 dark:bg-slate-900"
                                                id="submission-review-{{ $submission->getKey() }}"
                                                data-submission-review
                                                @if ($hasReviewInput && $errors->any()) data-open-for-errors @endif
                                            >
                                                <div class="flex flex-col gap-5 p-5 sm:p-6">
                                                    <header class="flex items-start justify-between gap-4">
                                                        <div>
                                                            <h3 class="text-xl font-bold text-slate-900 dark:text-slate-100">Tinjau Jawaban Siswa</h3>
                                                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $submission->nama_kelompok ?: ($submission->siswaProfile?->user?->name ?? 'Siswa') }} · Dikumpulkan {{ $submission->waktu_kumpul?->copy()->setTimezone(config('app.local_timezone'))->format('d/m/Y H:i') ?? '—' }}</p>
                                                            @if ($task->jenis === 'kelompok')
                                                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Anggota: {{ $submission->anggota->map(fn ($member) => $member->siswaProfile?->user?->name)->filter()->join(', ') ?: ($submission->siswaProfile?->user?->name ?? 'Siswa') }}</p>
                                                            @endif
                                                        </div>
                                                        <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" type="button" data-close-review aria-label="Tutup">×</button>
                                                    </header>

                                                    <section class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                                                        <h4 class="font-semibold text-slate-900 dark:text-slate-100">Catatan / Teks Jawaban</h4>
                                                        @if ($submission->catatan_siswa)
                                                            <p class="whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $submission->catatan_siswa }}</p>
                                                        @else
                                                            <p class="text-sm text-slate-500 dark:text-slate-400">Siswa tidak menulis catatan atau teks jawaban.</p>
                                                        @endif
                                                    </section>

                                                    <section class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                                                        <h4 class="font-semibold text-slate-900 dark:text-slate-100">Dokumen Jawaban</h4>
                                                        @if ($submission->file_jawaban)
                                                            @php $answerExtension = strtolower(pathinfo($submission->file_jawaban, PATHINFO_EXTENSION)); @endphp
                                                            @if ($answerExtension === 'pdf')
                                                                <iframe class="h-96 w-full rounded-lg border border-slate-200 dark:border-slate-700" src="{{ asset('storage/'.$submission->file_jawaban) }}" title="Pratinjau PDF jawaban siswa"></iframe>
                                                            @elseif (in_array($answerExtension, ['jpg', 'jpeg', 'png', 'webp'], true))
                                                                <img class="max-h-96 w-fit rounded-lg border border-slate-200 object-contain dark:border-slate-700" src="{{ asset('storage/'.$submission->file_jawaban) }}" alt="Pratinjau file jawaban siswa">
                                                            @endif
                                                            <div class="flex flex-wrap gap-2">
                                                                <a class="rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-blue-950" href="{{ asset('storage/'.$submission->file_jawaban) }}" target="_blank" rel="noopener">Lihat Jawaban</a>
                                                                <a class="rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800" href="{{ asset('storage/'.$submission->file_jawaban) }}" download>Unduh Jawaban</a>
                                                            </div>
                                                        @else
                                                            <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada file yang diunggah.</p>
                                                        @endif
                                                    </section>

                                                    @if ($errors->any() && $hasReviewInput)
                                                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200" role="alert">
                                                            <p class="font-semibold">Periksa kembali data penilaian atau catatan revisi.</p>
                                                            @foreach ($errors->all() as $error)
                                                                <p>{{ $error }}</p>
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    <div class="grid gap-4 md:grid-cols-2">
                                                        @if ($submission->status !== 'dinilai')
                                                            <details class="rounded-xl border border-amber-200 dark:border-amber-900" @if ($hasReviewInput && old('review_action') === 'revisi') open @endif>
                                                                <summary class="cursor-pointer rounded-xl px-4 py-3 text-sm font-semibold text-amber-800 hover:bg-amber-50 dark:text-amber-200 dark:hover:bg-amber-950">Minta Revisi</summary>
                                                                <form class="flex flex-col gap-3 border-t border-amber-100 p-4 dark:border-amber-900" method="POST" action="{{ route('guru.konten-mengajar.pengumpulan.revision', ['pengumpulanTugas' => $submission]) }}">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <input type="hidden" name="pengumpulan_tugas_id" value="{{ $submission->getKey() }}">
                                                                    <input type="hidden" name="review_action" value="revisi">
                                                                    <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                                        Catatan Revisi
                                                                        <textarea class="min-h-28 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="feedback_guru" maxlength="10000" required>{{ $hasReviewInput && old('review_action') === 'revisi' ? $oldReviewFeedbackText : '' }}</textarea>
                                                                    </label>
                                                                    <button class="w-fit rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700" type="submit">Kirim Permintaan Revisi</button>
                                                                </form>
                                                            </details>
                                                        @endif

                                                        <details class="rounded-xl border border-blue-200 dark:border-blue-900" @if ($hasReviewInput && old('review_action') === 'nilai') open @endif>
                                                            <summary class="cursor-pointer rounded-xl px-4 py-3 text-sm font-semibold text-blue-800 hover:bg-blue-50 dark:text-blue-200 dark:hover:bg-blue-950">{{ $submission->status === 'dinilai' ? 'Ubah Nilai' : 'Beri Nilai' }}</summary>
                                                            <form class="flex flex-col gap-3 border-t border-blue-100 p-4 dark:border-blue-900" method="POST" action="{{ route('guru.konten-mengajar.pengumpulan.grade', ['pengumpulanTugas' => $submission]) }}">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="pengumpulan_tugas_id" value="{{ $submission->getKey() }}">
                                                                <input type="hidden" name="review_action" value="nilai">
                                                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                                    Nilai (0–100)
                                                                    <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" type="number" name="nilai" min="0" max="100" required value="{{ $hasReviewInput && old('review_action') === 'nilai' ? $oldReviewScoreValue : ($submission->status === 'dinilai' ? $submission->nilai : '') }}">
                                                                </label>
                                                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                                    Feedback Guru (opsional)
                                                                    <textarea class="min-h-24 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="feedback_guru" maxlength="10000">{{ $hasReviewInput && old('review_action') === 'nilai' ? $oldReviewFeedbackText : ($submission->status === 'dinilai' ? $submission->feedback_guru : '') }}</textarea>
                                                                </label>
                                                                <button class="w-fit rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Nilai</button>
                                                            </form>
                                                        </details>
                                                    </div>
                                                </div>
                                            </dialog>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 p-4 dark:border-slate-700">{{ $submissions->links() }}</div>
            @endif
        </section>

    </div>

    <script>
        (() => {
            document.querySelectorAll('[data-open-review]').forEach((button) => {
                button.addEventListener('click', () => {
                    document.getElementById(button.dataset.openReview)?.showModal();
                });
            });

            document.querySelectorAll('[data-submission-review]').forEach((dialog) => {
                dialog.querySelectorAll('[data-close-review]').forEach((button) => {
                    button.addEventListener('click', () => dialog.close());
                });

                if (dialog.hasAttribute('data-open-for-errors')) {
                    dialog.showModal();
                }
            });
        })();
    </script>
@endsection
