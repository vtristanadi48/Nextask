@extends('layouts.dashboard')

@section('title', 'Hasil Ujian - Nextask')

@section('content')
    <div class="mx-auto flex max-w-4xl flex-col gap-5">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm dark:border-blue-900 dark:from-blue-950/60 dark:to-slate-900 sm:p-8">
            <a class="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ route('siswa.pembelajaran', ['tab' => 'nilai']) }}">← Kembali ke rekap nilai</a>
            <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">{{ $evaluasi->mataPelajaran?->nama_mapel }}</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $evaluasi->judul }}</h1>
            @if ($attempt->status === 'perlu_koreksi')
                <p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-200">Jawaban esai sedang menunggu koreksi guru.</p>
            @elseif ($attempt->status === 'dinilai')
                <p class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Ujian sudah dinilai oleh guru.</p>
            @else
                <p class="mt-3 rounded-xl bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-200">Jawaban ujian berhasil dikumpulkan.</p>
            @endif
            @if ($autoSubmittedForTabSwitch)
                <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200" role="status">Ujian dikumpulkan otomatis karena batas perpindahan tab terlampaui. Jawaban yang belum tersimpan dihitung sebagai tidak dijawab.</p>
            @endif
            @if ($showScore)
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <article class="rounded-xl border border-blue-100 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Skor Otomatis</p>
                        <p class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">{{ $attempt->skor_otomatis }}</p>
                    </article>
                    <article class="rounded-xl border border-blue-100 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Skor Esai</p>
                        <p class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">{{ $attempt->status === 'perlu_koreksi' ? 'Menunggu koreksi' : $attempt->skor_esai }}</p>
                    </article>
                    <article class="rounded-xl border border-blue-100 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $attempt->status === 'perlu_koreksi' ? 'Skor Sementara' : 'Nilai Akhir' }}</p>
                        <p class="mt-1 text-xl font-bold text-blue-800 dark:text-blue-200">{{ $attempt->total_skor }}</p>
                    </article>
                </div>
            @else
                <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">Guru menyembunyikan nilai ujian ini. Hasil akan tersedia sesuai pengaturan guru.</p>
            @endif
            @if ($attempt->catatan_guru)
                <p class="mt-4 whitespace-pre-line rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">Catatan guru: {{ $attempt->catatan_guru }}</p>
            @endif
        </header>

        @if ($showReview)
            <section class="flex flex-col gap-4" aria-label="Pembahasan jawaban">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Pembahasan</h2>
                @foreach ($evaluasi->soalEvaluasis as $question)
                    @php
                        $answer = $attempt->jawabanEvaluasis->firstWhere('soal_evaluasi_id', $question->getKey());
                        $answerValues = is_array($answer?->jawaban_siswa) ? $answer->jawaban_siswa : [];
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                        <h3 class="font-bold text-slate-900 dark:text-slate-100">{{ $loop->iteration }}. {{ $question->pertanyaan }}</h3>
                        <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Jawaban Anda: {{ $answerValues !== [] ? implode(', ', $answerValues) : 'Tidak dijawab' }}</p>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Kunci jawaban: {{ is_array($question->kunci_jawaban) ? implode(', ', $question->kunci_jawaban) : '—' }}</p>
                        @if ($question->pembahasan)
                            <p class="mt-3 whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $question->pembahasan }}</p>
                        @endif
                        @if ($answer?->catatan_koreksi)
                            <p class="mt-3 whitespace-pre-line rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Catatan koreksi: {{ $answer->catatan_koreksi }}</p>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
