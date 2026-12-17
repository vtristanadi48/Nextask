@extends('layouts.dashboard')

@section('title', 'Mengerjakan Ujian - Nextask')

@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-5">
        <header class="flex flex-col gap-4 rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5 shadow-sm dark:border-blue-900 dark:from-blue-950/60 dark:to-slate-900 sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div>
                <a class="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ route('siswa.pembelajaran', ['tab' => 'ujian']) }}">← Kembali ke daftar ujian</a>
                <p class="mt-4 text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">{{ $evaluasi->mataPelajaran?->nama_mapel }}</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $evaluasi->judul }}</h1>
                @if ($evaluasi->deskripsi)
                    <p class="mt-2 max-w-3xl whitespace-pre-line text-sm text-slate-600 dark:text-slate-300">{{ $evaluasi->deskripsi }}</p>
                @endif
            </div>
            <div class="rounded-xl border border-blue-100 bg-white px-5 py-3 text-center dark:border-slate-700 dark:bg-slate-900">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Sisa Waktu</p>
                <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-blue-800 dark:text-blue-200" data-exam-timer aria-live="polite">--:--</p>
            </div>
        </header>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200" role="alert">
                <p class="font-semibold">Periksa kembali jawaban Anda.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200" role="status" data-exam-tab-warning>Perpindahan tab tercatat. Ujian akan dikirim otomatis jika batas terlampaui.</p>

        <form
            class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_260px]"
            method="POST"
            action="{{ route('siswa.ujian.submit', $evaluasi) }}"
            data-exam-form
            data-deadline="{{ $deadlineTimestamp }}"
            data-autosave-url="{{ route('siswa.ujian.autosave', $evaluasi) }}"
            data-tab-switch-url="{{ route('siswa.ujian.tab-switch', $evaluasi) }}"
        >
            @csrf

            <div class="flex flex-col gap-4">
                @foreach ($questions as $question)
                    <article id="soal-{{ $question['id'] }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-6" data-question-panel="{{ $question['id'] }}" @if (! $loop->first) hidden @endif>
                        @php
                            $oldAnswer = old('jawaban.'.$question['id'], $question['jawaban']);
                            $answerValues = is_array($oldAnswer)
                                ? array_values(array_filter($oldAnswer, fn ($answer): bool => is_string($answer)))
                                : (is_string($oldAnswer) ? [$oldAnswer] : []);
                            $answerText = $answerValues[0] ?? '';
                        @endphp
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Soal {{ $loop->iteration }}</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ \App\Models\SoalEvaluasi::TIPE_LABELS[$question['tipe_soal']] ?? 'Soal' }} · {{ $question['bobot_nilai'] }} poin</span>
                        </div>
                        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-800 dark:text-slate-200">{{ $question['pertanyaan'] }}</p>
                        @if ($question['gambar_url'])
                            <img class="mt-4 max-h-80 max-w-full rounded-xl border border-slate-200 object-contain dark:border-slate-700" src="{{ $question['gambar_url'] }}" alt="Gambar soal {{ $loop->iteration }}">
                        @endif

                        <div class="mt-5 flex flex-col gap-3">
                            @if ($question['tipe_soal'] === \App\Models\SoalEvaluasi::TIPE_PILIHAN_GANDA)
                                <input type="hidden" name="jawaban[{{ $question['id'] }}]" value="">
                                @foreach ($question['opsi_jawaban'] as $option)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <input class="mt-0.5 size-4 accent-blue-700" type="radio" name="jawaban[{{ $question['id'] }}]" value="{{ $option['kode'] }}" @checked($answerText === $option['kode']) data-exam-answer="{{ $question['id'] }}">
                                        <span><strong class="mr-1">{{ $option['kode'] }}.</strong>{{ $option['teks'] }}</span>
                                    </label>
                                @endforeach
                            @elseif ($question['tipe_soal'] === \App\Models\SoalEvaluasi::TIPE_PILIHAN_GANDA_KOMPLEKS)
                                <p class="text-xs text-slate-500 dark:text-slate-400">Pilih semua jawaban yang benar.</p>
                                @foreach ($question['opsi_jawaban'] as $option)
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 transition hover:border-blue-300 hover:bg-blue-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <input class="mt-0.5 size-4 accent-blue-700" type="checkbox" name="jawaban[{{ $question['id'] }}][]" value="{{ $option['kode'] }}" @checked(in_array($option['kode'], $answerValues, true)) data-exam-answer="{{ $question['id'] }}">
                                        <span><strong class="mr-1">{{ $option['kode'] }}.</strong>{{ $option['teks'] }}</span>
                                    </label>
                                @endforeach
                                <input type="hidden" name="jawaban[{{ $question['id'] }}][]" value="">
                            @elseif ($question['tipe_soal'] === \App\Models\SoalEvaluasi::TIPE_ISIAN_SINGKAT)
                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                    Jawaban singkat
                                    <input class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" type="text" name="jawaban[{{ $question['id'] }}]" value="{{ $answerText }}" maxlength="10000" data-exam-answer="{{ $question['id'] }}">
                                </label>
                            @else
                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                    Jawaban esai
                                    <textarea class="min-h-36 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="jawaban[{{ $question['id'] }}]" maxlength="10000" data-exam-answer="{{ $question['id'] }}">{{ $answerText }}</textarea>
                                </label>
                            @endif
                        </div>
                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-700">
                            <input type="hidden" name="ragu_ragu[{{ $question['id'] }}]" value="{{ $question['ragu_ragu'] ? '1' : '0' }}" data-exam-uncertain-value="{{ $question['id'] }}">
                            <button class="rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-800 transition hover:bg-amber-50 dark:border-amber-800 dark:text-amber-200 dark:hover:bg-amber-950" type="button" data-exam-uncertain="{{ $question['id'] }}" aria-pressed="{{ $question['ragu_ragu'] ? 'true' : 'false' }}">
                                {{ $question['ragu_ragu'] ? 'Ragu-ragu ✓' : 'Tandai ragu-ragu' }}
                            </button>
                            <span class="text-sm text-slate-500 dark:text-slate-400">Soal {{ $loop->iteration }} dari {{ $loop->count }}</span>
                        </div>
                        <div class="mt-4 flex justify-between gap-3">
                            <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-600 dark:text-slate-200" type="button" data-question-previous @if ($loop->first) disabled @endif>Sebelumnya</button>
                            <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-40" type="button" data-question-next @if ($loop->last) disabled @endif>Berikutnya</button>
                        </div>
                    </article>
                @endforeach

                <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col gap-1">
                        <p class="text-sm text-slate-500 dark:text-slate-400">Jawaban tersimpan otomatis saat Anda mengubah jawaban.</p>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400" role="status" data-exam-save-status>Belum ada perubahan.</p>
                    </div>
                    <button class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-800" type="submit">Kumpulkan Ujian</button>
                </div>
            </div>

            <aside class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:sticky xl:top-24 dark:border-slate-700 dark:bg-slate-900">
                <div>
                    <h2 class="font-bold text-slate-900 dark:text-slate-100">Navigasi Soal</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tandai soal yang sudah dijawab.</p>
                </div>
                <div class="grid grid-cols-5 gap-2 sm:grid-cols-8 xl:grid-cols-4" aria-label="Pilih soal">
                    @foreach ($questions as $question)
                        <button
                            class="grid size-10 place-items-center rounded-lg border border-slate-200 bg-white text-sm font-bold text-slate-600 transition hover:border-blue-400 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300"
                            type="button"
                            data-question-number="{{ $question['id'] }}"
                            aria-label="Buka soal {{ $loop->iteration }}"
                            aria-current="{{ $loop->first ? 'step' : 'false' }}"
                        >{{ $loop->iteration }}</button>
                    @endforeach
                </div>
                <div class="flex flex-col gap-2 border-t border-slate-100 pt-4 text-xs text-slate-500 dark:border-slate-700 dark:text-slate-400">
                    <span><i class="mr-1 inline-block size-2 rounded-full bg-blue-600"></i>Sudah dijawab</span>
                    <span><i class="mr-1 inline-block size-2 rounded-full bg-amber-500"></i>Ragu-ragu</span>
                    <span><i class="mr-1 inline-block size-2 rounded-full bg-slate-300 dark:bg-slate-600"></i>Belum dijawab</span>
                </div>
                <p class="rounded-xl bg-amber-50 p-3 text-xs leading-relaxed text-amber-800 dark:bg-amber-950 dark:text-amber-200">Jangan tutup halaman sebelum jawaban terkirim. Ujian akan dikumpulkan otomatis saat waktu habis.</p>
            </aside>
        </form>
    </div>
@endsection
