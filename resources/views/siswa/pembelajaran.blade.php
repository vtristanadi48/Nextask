@extends('layouts.dashboard')

@section('title', 'Materi & Tugas - Nextask')

@section('content')
    @php
        $tabs = [
            ['key' => 'materi', 'label' => 'Materi'],
            ['key' => 'tugas', 'label' => 'Tugas Individu'],
            ['key' => 'tugas-kelompok', 'label' => 'Tugas Kelompok'],
            ['key' => 'ujian', 'label' => 'Ujian'],
            ['key' => 'nilai', 'label' => 'Rekap Nilai & Riwayat'],
        ];
    @endphp

    <div class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="flex flex-col gap-4 rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm dark:border-blue-900 dark:from-blue-950/60 dark:to-slate-900 sm:p-8">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700 dark:text-blue-300">Ruang belajar siswa</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100 sm:text-3xl">Materi &amp; Tugas</h1>
                <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">Akses materi, kumpulkan tugas, ikuti ujian, dan lihat hasil belajar khusus untuk kelas Anda.</p>
            </div>

            @if ($kelas)
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-xl border border-blue-100 bg-white/80 p-4 dark:border-slate-700 dark:bg-slate-900/80">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas &amp; Jurusan</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">{{ $kelas->nama_kelas }}</p>
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ $kelas->jurusan?->nama_jurusan ?? 'Jurusan belum diatur' }}</p>
                    </article>
                    <article class="rounded-xl border border-blue-100 bg-white/80 p-4 dark:border-slate-700 dark:bg-slate-900/80">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wali Kelas</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">{{ $kelas->waliKelas?->user?->name ?? 'Belum diatur' }}</p>
                    </article>
                    <article class="rounded-xl border border-blue-100 bg-white/80 p-4 dark:border-slate-700 dark:bg-slate-900/80">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun Akademik</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">{{ $activeSemester?->tahunAkademik?->nama_tahun ?? 'Belum aktif' }}</p>
                    </article>
                    <article class="rounded-xl border border-blue-100 bg-white/80 p-4 dark:border-slate-700 dark:bg-slate-900/80">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Semester Aktif</p>
                        <p class="mt-1 font-bold text-slate-900 dark:text-slate-100">{{ $activeSemester?->nama ?? 'Belum aktif' }}</p>
                        @if ($activeSemester)
                            <p class="text-sm text-slate-500 dark:text-slate-400">{{ $activeSemester->tanggal_mulai->format('d/m/Y') }} – {{ $activeSemester->tanggal_selesai->format('d/m/Y') }}</p>
                        @endif
                    </article>
                </div>
            @endif
        </header>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200" role="alert">
                <p class="font-semibold">Periksa kembali data yang dikirim.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($studentProfile === null)
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Profil siswa belum tersedia</h2>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Hubungi administrator sekolah agar profil siswa Anda dibuat.</p>
            </section>
        @elseif ($kelas === null)
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Kelas belum ditetapkan</h2>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Hubungi administrator sekolah untuk mengatur kelas Anda. Materi dan tugas akan tampil setelah kelas ditetapkan.</p>
            </section>
        @else
            <form class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between" method="GET" action="{{ route('siswa.pembelajaran') }}">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label class="flex w-full max-w-sm flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    Filter Mata Pelajaran
                    <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-normal text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100" name="mata_pelajaran_id" onchange="this.form.submit()">
                        <option value="">Semua Mata Pelajaran</option>
                        @foreach ($subjectOptions as $subject)
                            <option value="{{ $subject->getKey() }}" @selected($selectedSubjectId === $subject->getKey())>{{ $subject->nama_mapel }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript>
                    <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Terapkan Filter</button>
                </noscript>
            </form>

            <nav class="flex gap-2 overflow-x-auto border-b border-slate-200 pb-2 dark:border-slate-700" aria-label="Navigasi aktivitas belajar">
                @foreach ($tabs as $item)
                    <a
                        class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === $item['key'] ? 'bg-blue-700 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-blue-50 hover:text-blue-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-200' }}"
                        href="{{ route('siswa.pembelajaran', array_filter(['tab' => $item['key'], 'mata_pelajaran_id' => $selectedSubjectId])) }}"
                        @if ($tab === $item['key']) aria-current="page" @endif
                    >{{ $item['label'] }}</a>
                @endforeach
            </nav>

            @if ($tab === 'materi')
                <section class="grid gap-4 lg:grid-cols-2" aria-label="Materi pembelajaran">
                    @forelse ($materials as $material)
                        <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-200">{{ $material->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }}</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $material->created_at?->copy()->setTimezone(config('app.local_timezone'))->format('d/m/Y H:i') }}</span>
                                </div>
                                <h2 class="mt-3 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $material->judul }}</h2>
                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Guru: {{ $material->guruProfile?->user?->name ?? 'Tidak diketahui' }}</p>
                            </div>
                            @if ($material->deskripsi)
                                <div class="max-w-none text-sm leading-relaxed text-slate-600 dark:text-slate-300 [&_a]:text-blue-700 [&_a]:underline [&_h1]:my-3 [&_h1]:text-lg [&_h1]:font-bold [&_h2]:my-3 [&_h2]:text-base [&_h2]:font-bold [&_h3]:my-3 [&_h3]:text-base [&_h3]:font-semibold [&_li]:my-1 [&_ol]:my-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:my-2 [&_strong]:font-bold [&_ul]:my-3 [&_ul]:list-disc [&_ul]:pl-5 dark:[&_a]:text-blue-300">
                                    {!! \Illuminate\Support\Str::markdown(\App\Support\MarkdownContent::normalizeInlineEmphasis($material->deskripsi), ['html_input' => 'strip', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => '<br>']]) !!}
                                </div>
                            @endif
                            <div class="mt-auto flex flex-wrap gap-2 border-t border-slate-100 pt-4 dark:border-slate-700">
                                @if ($material->file_path)
                                    <a class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" href="{{ route('siswa.pembelajaran.materi.download', $material) }}">Unduh / Lihat Materi</a>
                                @endif
                                @if ($material->tautan_video)
                                    <a class="inline-flex items-center justify-center rounded-xl border border-blue-200 px-4 py-2.5 text-sm font-semibold text-blue-800 transition hover:bg-blue-50 dark:border-blue-800 dark:text-blue-200 dark:hover:bg-slate-800" href="{{ $material->tautan_video }}" target="_blank" rel="noopener noreferrer">Buka Tautan Video</a>
                                @endif
                                @if (! $material->file_path && ! $material->tautan_video)
                                    <span class="text-sm text-slate-400">Tidak ada file atau tautan lampiran.</span>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 lg:col-span-2">Belum ada materi untuk kelas dan mata pelajaran ini.</p>
                    @endforelse
                </section>
            @elseif ($tab === 'tugas' || $tab === 'tugas-kelompok')
                @php
                    $visibleTasks = $tab === 'tugas' ? $individualTasks : $groupTasks;
                @endphp
                <section class="grid gap-4 lg:grid-cols-2" aria-label="{{ $tab === 'tugas' ? 'Tugas individu' : 'Tugas kelompok' }}">
                    @forelse ($visibleTasks as $task)
                        @php
                            $submission = $taskSubmissions->get($task->getKey());
                            $isSubmitted = in_array($submission?->status, ['dikumpulkan', 'menunggu', 'revisi', 'dinilai'], true);
                            $isGraded = $submission?->status === 'dinilai';
                            $isRevision = $submission?->status === 'revisi';
                            $isLate = ! $isSubmitted && now()->greaterThan($task->tenggat_waktu);
                            $isLateSubmission = $submission?->waktu_kumpul !== null
                                && $submission->waktu_kumpul->greaterThan($task->tenggat_waktu);
                            $isPinned = $pinnedTaskIds->contains($task->getKey());
                            $isLeader = (int) $submission?->siswa_profile_id === (int) $studentProfile->getKey();
                            $canSubmit = ! $isGraded && ($submission === null || $isLeader);
                            $canEditSubmission = $isSubmitted && ! $isGraded && ($task->jenis !== 'kelompok' || $isLeader);
                            $selectedMembers = $submission?->anggota
                                ->pluck('siswa_profile_id')
                                ->map(fn ($id): int => (int) $id)
                                ->reject(fn (int $id): bool => $id === $studentProfile->getKey())
                                ->values()
                                ->all() ?? [];
                            $takenMemberIds = array_map('intval', $groupMemberIdsByTask->get($task->getKey(), []));
                            $oldTaskId = old('tugas_id');
                            $isOldSubmission = is_scalar($oldTaskId) && (int) $oldTaskId === (int) $task->getKey();
                            $oldMemberIds = old('anggota_ids');
                            $oldSelectedMembers = is_array($oldMemberIds)
                                ? array_map('intval', array_filter($oldMemberIds, 'is_scalar'))
                                : [];
                            $editSelectedMembers = $isOldSubmission && is_array($oldMemberIds)
                                ? $oldSelectedMembers
                                : $selectedMembers;
                            $oldGroupName = old('nama_kelompok');
                            $oldStudentNote = old('catatan_siswa');
                            $editGroupName = $isOldSubmission && is_scalar($oldGroupName)
                                ? (string) $oldGroupName
                                : ($submission?->nama_kelompok ?? '');
                            $editStudentNote = $isOldSubmission && is_scalar($oldStudentNote)
                                ? (string) $oldStudentNote
                                : ($submission?->catatan_siswa ?? '');
                        @endphp
                        <article id="tugas-{{ $task->getKey() }}" class="relative flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <div class="relative flex flex-col gap-3">
                                <div class="min-w-0 pr-28">
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-200">{{ $task->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }}</span>
                                    <h2 class="mt-3 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $task->judul }}</h2>
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Guru: {{ $task->guruProfile?->user?->name ?? 'Tidak diketahui' }}</p>
                                </div>
                                <form class="absolute right-0 top-0" method="POST" action="{{ route($isPinned ? 'siswa.pembelajaran.tugas.pin.destroy' : 'siswa.pembelajaran.tugas.pin.store', $task) }}">
                                    @csrf
                                    @if ($isPinned)
                                        @method('DELETE')
                                    @else
                                        @method('PUT')
                                    @endif
                                    <button
                                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $isPinned ? 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200 dark:hover:bg-blue-900' : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800' }} {{ ! $isPinned && $pinnedTaskCount >= $maxPinnedTasks ? 'cursor-not-allowed opacity-60' : '' }}"
                                        type="submit"
                                        @disabled(! $isPinned && $pinnedTaskCount >= $maxPinnedTasks)
                                        aria-label="{{ $isPinned ? 'Lepas pin dari dashboard' : ($pinnedTaskCount >= $maxPinnedTasks ? 'Batas maksimal pin tercapai' : 'Sematkan ke dashboard') }}"
                                        title="{{ $isPinned ? 'Lepas pin dari dashboard' : ($pinnedTaskCount >= $maxPinnedTasks ? 'Batas maksimal pin tercapai' : 'Sematkan ke dashboard') }}"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m16 3 5 5-4 1-3 3-1 5-4-4-5 5m5-5 5-5" />
                                        </svg>
                                        {{ $isPinned ? 'Disematkan' : ($pinnedTaskCount >= $maxPinnedTasks ? 'Maks. '.$maxPinnedTasks.' pin' : 'Sematkan') }}
                                    </button>
                                </form>
                                <div class="flex flex-wrap gap-2">
                                    @if ($isGraded)
                                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Sudah Dinilai</span>
                                    @elseif ($isRevision)
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-200">Perlu Revisi</span>
                                    @elseif ($isSubmitted)
                                        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-200">Menunggu Penilaian</span>
                                    @elseif ($isLate)
                                        <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800 dark:bg-rose-950 dark:text-rose-200">Terlambat</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-200">Belum Dikerjakan</span>
                                    @endif
                                    @if ($isLateSubmission)
                                        <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800 dark:bg-rose-950 dark:text-rose-200">Terlambat Mengumpulkan</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500 dark:text-slate-400">
                                <span>Tenggat: {{ $task->deadlineInLocalTimezone()->format('d/m/Y H:i') }}</span>
                                @if (! $isSubmitted && ! $isLate)
                                    <span>{{ $task->deadlineInLocalTimezone()->diffForHumans() }}</span>
                                @endif
                                @if ($task->jenis === 'kelompok')
                                    <span>Maks. {{ $task->jumlah_anggota_kelompok }} anggota, termasuk koordinator</span>
                                @endif
                            </div>

                            <details class="rounded-xl border border-slate-200 dark:border-slate-700" @if ((int) request()->query('tugas_id') === (int) $task->getKey() || $isOldSubmission) open @endif>
                                <summary class="cursor-pointer rounded-xl px-4 py-3 text-sm font-semibold text-blue-800 hover:bg-blue-50 dark:text-blue-200 dark:hover:bg-slate-800">
                                    {{ $isSubmitted ? 'Lihat Jawaban' : ($canSubmit ? 'Kerjakan / Kumpulkan Tugas' : 'Lihat Detail Tugas') }}
                                </summary>
                                <div class="flex flex-col gap-4 border-t border-slate-100 p-4 dark:border-slate-700">
                                    <div class="max-w-none text-sm leading-relaxed text-slate-700 dark:text-slate-300 [&_a]:text-blue-700 [&_a]:underline [&_h1]:my-3 [&_h1]:text-lg [&_h1]:font-bold [&_h2]:my-3 [&_h2]:text-base [&_h2]:font-bold [&_h3]:my-3 [&_h3]:text-base [&_h3]:font-semibold [&_li]:my-1 [&_ol]:my-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:my-2 [&_strong]:font-bold [&_ul]:my-3 [&_ul]:list-disc [&_ul]:pl-5 dark:[&_a]:text-blue-300">
                                        {!! \Illuminate\Support\Str::markdown(\App\Support\MarkdownContent::normalizeInlineEmphasis($task->instruksi), ['html_input' => 'strip', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => '<br>']]) !!}
                                    </div>
                                    @if ($task->file_lampiran)
                                        <a class="w-fit text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ route('siswa.pembelajaran.tugas.attachment', $task) }}">Unduh lampiran soal dari guru</a>
                                    @endif

                                    @if ($submission)
                                        @if ($task->jenis === 'kelompok')
                                            <div class="rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-800">
                                                <p class="font-semibold text-slate-800 dark:text-slate-100">Kelompok: {{ $submission->nama_kelompok }}</p>
                                                <p class="mt-1 text-slate-600 dark:text-slate-300">
                                                    Anggota:
                                                    {{ $submission->anggota->map(fn ($member) => $member->siswaProfile?->user?->name)->filter()->join(', ') ?: $submission->siswaProfile?->user?->name }}
                                                </p>
                                            </div>
                                        @endif
                                        @if ($submission->file_jawaban)
                                            <a class="w-fit rounded-lg border border-blue-200 px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-slate-800" href="{{ asset('storage/'.$submission->file_jawaban) }}" target="_blank" rel="noopener">Lihat / Unduh Jawaban: {{ basename($submission->file_jawaban) }}</a>
                                        @endif
                                        @if ($submission->catatan_siswa)
                                            <p class="whitespace-pre-line rounded-xl bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $submission->catatan_siswa }}</p>
                                        @endif
                                        @if ($isRevision && $submission->feedback_guru)
                                            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100" role="alert">
                                                <p class="font-bold">Catatan revisi dari guru</p>
                                                <p class="mt-1 whitespace-pre-line text-sm">{{ $submission->feedback_guru }}</p>
                                            </div>
                                        @endif
                                        @if ($isGraded)
                                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-900 dark:bg-emerald-950">
                                                <p class="font-bold text-emerald-900 dark:text-emerald-200">Nilai: {{ $submission->nilai }}/100</p>
                                                @if ($submission->feedback_guru)
                                                    <p class="mt-1 whitespace-pre-line text-sm text-emerald-800 dark:text-emerald-300">Feedback guru: {{ $submission->feedback_guru }}</p>
                                                @endif
                                            </div>
                                        @elseif ($isSubmitted && ! $isRevision)
                                            <p class="rounded-xl bg-blue-50 p-3 text-sm text-blue-800 dark:bg-blue-950 dark:text-blue-200">Pengumpulan menunggu penilaian guru.</p>
                                        @endif
                                    @endif

                                    @if ($canSubmit && ! $isSubmitted)
                                        <form class="flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-slate-700" method="POST" action="{{ route('siswa.pembelajaran.tugas.submit', $task) }}" enctype="multipart/form-data">
                                            @csrf
                                            <input type="hidden" name="tugas_id" value="{{ $task->getKey() }}">
                                            @if ($isLate)
                                                <p class="rounded-xl bg-rose-50 p-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-200" role="status">Tenggat sudah lewat. Anda masih dapat mengumpulkan tugas, tetapi pengumpulan akan ditandai terlambat.</p>
                                            @endif
                                            @if ($task->jenis === 'kelompok')
                                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                    Nama Kelompok
                                                    <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" type="text" name="nama_kelompok" value="{{ $editGroupName }}" maxlength="255" required>
                                                </label>
                                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                    Anggota Kelompok
                                                    <select class="min-h-32 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="anggota_ids[]" multiple required>
                                                        @foreach ($classmates as $classmate)
                                                            @php
                                                                $alreadyInOtherGroup = in_array($classmate->getKey(), $takenMemberIds, true)
                                                                    && ! in_array($classmate->getKey(), $selectedMembers, true);
                                                            @endphp
                                                            <option value="{{ $classmate->getKey() }}" @selected(in_array($classmate->getKey(), $editSelectedMembers, true)) @disabled($alreadyInOtherGroup)>{{ $classmate->user?->name ?? 'Siswa' }}{{ $alreadyInOtherGroup ? ' · sudah di kelompok lain' : '' }}</option>
                                                        @endforeach
                                                    </select>
                                                    <span class="text-xs font-normal text-slate-500">Anda otomatis terdaftar sebagai koordinator. Pilih hingga {{ max(1, (int) $task->jumlah_anggota_kelompok - 1) }} teman.</span>
                                                </label>
                                            @endif
                                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                File Jawaban (PDF, DOCX, ZIP, atau gambar)
                                                <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal dark:border-slate-700 dark:bg-slate-950" type="file" name="file_jawaban" accept=".pdf,.docx,.zip,.jpg,.jpeg,.png,.webp">
                                            </label>
                                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                Catatan / Teks Jawaban
                                                <textarea class="min-h-24 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="catatan_siswa" maxlength="10000" placeholder="Tulis jawaban atau catatan untuk guru...">{{ $editStudentNote }}</textarea>
                                            </label>
                                            <p class="text-xs text-slate-500">Jawaban yang belum dinilai masih dapat diperbarui. Pengumpulan setelah tenggat akan ditandai terlambat.</p>
                                            <button class="w-fit rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" type="submit">{{ $isSubmitted ? 'Simpan Perubahan' : 'Kumpulkan Tugas' }}</button>
                                        </form>
                                    @elseif ($submission && $task->jenis === 'kelompok' && ! $isLeader && ! $isGraded)
                                        <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">Hanya koordinator kelompok yang dapat mengubah pengumpulan.</p>
                                    @endif
                                </div>
                            </details>
                            @if ($canEditSubmission)
                                <button class="w-fit rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-700" type="button" data-open-edit-dialog>Edit Jawaban</button>
                                <dialog class="m-auto max-h-[90vh] w-[min(42rem,calc(100%-2rem))] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/50 dark:border-slate-700 dark:bg-slate-900" data-edit-dialog @if ($isOldSubmission && $errors->hasAny(['file_jawaban', 'catatan_siswa', 'nama_kelompok', 'anggota_ids'])) data-open-for-errors @endif>
                                    <div class="flex flex-col gap-4 p-5 sm:p-6" data-edit-step="confirm">
                                        <div>
                                            <h3 class="text-lg font-bold text-slate-900 dark:text-slate-100">Konfirmasi Edit Jawaban</h3>
                                            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Apakah Anda yakin ingin mengubah jawaban tugas ini?</p>
                                        </div>
                                        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-700">
                                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" type="button" data-cancel-edit>Batal</button>
                                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="button" data-confirm-edit>Ya, Ubah</button>
                                        </div>
                                    </div>
                                    <form class="flex flex-col gap-4 p-5 sm:p-6" method="POST" action="{{ route('siswa.pembelajaran.tugas.submit', $task) }}" enctype="multipart/form-data" data-edit-step="form" hidden>
                                        @csrf
                                        <input type="hidden" name="tugas_id" value="{{ $task->getKey() }}">
                                        @if ($task->jenis === 'kelompok')
                                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                Nama Kelompok
                                                <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" type="text" name="nama_kelompok" value="{{ $editGroupName }}" maxlength="255" required>
                                            </label>
                                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                                Anggota Kelompok
                                                <select class="min-h-32 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="anggota_ids[]" multiple required>
                                                    @foreach ($classmates as $classmate)
                                                        @php
                                                            $alreadyInOtherGroup = in_array($classmate->getKey(), $takenMemberIds, true)
                                                                && ! in_array($classmate->getKey(), $selectedMembers, true);
                                                            $isSelectedMember = in_array(
                                                                $classmate->getKey(),
                                                                $editSelectedMembers,
                                                                true,
                                                            );
                                                        @endphp
                                                        <option value="{{ $classmate->getKey() }}" @selected($isSelectedMember) @disabled($alreadyInOtherGroup)>{{ $classmate->user?->name ?? 'Siswa' }}{{ $alreadyInOtherGroup ? ' · sudah di kelompok lain' : '' }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                        @endif
                                        @if ($submission->file_jawaban)
                                            <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600 dark:bg-slate-800 dark:text-slate-300">File saat ini tetap tersimpan. Pilih file baru jika ingin menggantinya.</p>
                                        @endif
                                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                            Unggah File Jawaban Baru (PDF, DOCX, ZIP, atau gambar)
                                            <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal dark:border-slate-700 dark:bg-slate-950" type="file" name="file_jawaban" accept=".pdf,.docx,.zip,.jpg,.jpeg,.png,.webp">
                                        </label>
                                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                            Catatan / Teks Jawaban
                                            <textarea class="min-h-24 rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950" name="catatan_siswa" maxlength="10000" placeholder="Tulis jawaban atau catatan untuk guru...">{{ $editStudentNote }}</textarea>
                                        </label>
                                        <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-700">
                                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" type="button" data-cancel-edit>Batal</button>
                                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Perubahan</button>
                                        </footer>
                                    </form>
                                </dialog>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 lg:col-span-2">Belum ada tugas untuk kelas dan mata pelajaran ini.</p>
                    @endforelse
                </section>
            @elseif ($tab === 'ujian')
                <section class="grid gap-4 lg:grid-cols-2" aria-label="Ujian resmi">
                    @forelse ($evaluations as $evaluation)
                        @php
                            $attempt = $evaluation->hasilEvaluasis->first();
                            $isAttemptComplete = $attempt && $attempt->status !== 'sedang_dikerjakan';
                            $isNotStarted = now()->lessThan($evaluation->waktu_mulai);
                            $isScheduleEnded = now()->greaterThanOrEqualTo($evaluation->waktu_selesai);
                            $attemptDurationDeadline = $attempt?->status === 'sedang_dikerjakan'
                                ? $attempt->waktu_mulai->copy()->addMinutes($evaluation->durasi_menit)
                                : null;
                            $isAttemptExpired = $attemptDurationDeadline !== null
                                && ($isScheduleEnded || now()->greaterThanOrEqualTo($attemptDurationDeadline));
                            $isOverdue = ! $isAttemptComplete && ($isScheduleEnded || $isAttemptExpired);
                            $canStart = ! $isNotStarted && ! $isOverdue;
                            $localStart = $evaluation->waktu_mulai->copy()->setTimezone(config('app.local_timezone'));
                            $localEnd = $evaluation->waktu_selesai->copy()->setTimezone(config('app.local_timezone'));
                        @endphp
                        <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-200">{{ $evaluation->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }}</span>
                                    <h2 class="mt-3 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $evaluation->judul }}</h2>
                                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Guru: {{ $evaluation->guruProfile?->user?->name ?? 'Tidak diketahui' }}</p>
                                </div>
                                @if ($isAttemptComplete)
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">Selesai</span>
                                @elseif ($isOverdue)
                                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800 dark:bg-rose-950 dark:text-rose-200">Terlambat</span>
                                @elseif ($isNotStarted)
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-200">Belum Mulai</span>
                                @else
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Sedang Berlangsung</span>
                                @endif
                            </div>
                            <p class="text-sm text-slate-600 dark:text-slate-300">Jadwal: {{ $localStart->format('d/m/Y H:i') }} – {{ $localEnd->format('d/m/Y H:i') }} · Durasi {{ $evaluation->durasi_menit }} menit</p>
                            @if ($isAttemptComplete || $isAttemptExpired)
                                <a class="w-fit rounded-xl border border-blue-200 px-4 py-2.5 text-sm font-semibold text-blue-800 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-200 dark:hover:bg-slate-800" href="{{ route('siswa.ujian.hasil', $evaluation) }}">Lihat Hasil</a>
                            @elseif ($canStart)
                                <a class="w-fit rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" href="{{ route('siswa.ujian.kerjakan', $evaluation) }}">{{ $attempt ? 'Lanjutkan Ujian' : 'Kerjakan Sekarang' }}</a>
                            @elseif ($isOverdue)
                                <p class="text-sm text-rose-700 dark:text-rose-300">Waktu ujian telah berakhir dan tidak dapat dikerjakan lagi.</p>
                            @else
                                <p class="text-sm text-slate-500 dark:text-slate-400">Ujian belum dapat dikerjakan.</p>
                            @endif
                        </article>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 lg:col-span-2">Belum ada ujian resmi untuk kelas dan mata pelajaran ini.</p>
                    @endforelse
                </section>
            @elseif ($tab === 'nilai')
                <section class="flex flex-col gap-4" aria-label="Rekap nilai tugas">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Nilai Tugas</h2>
                    @php
                        $hasTaskGrades = $allTasks->contains(fn ($task) => in_array(
                            $taskSubmissions->get($task->getKey())?->status,
                            ['dikumpulkan', 'menunggu', 'revisi', 'dinilai'],
                            true,
                        ));
                    @endphp
                    @if ($hasTaskGrades)
                        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                            <table class="w-full min-w-[700px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:bg-slate-800">
                                    <tr>
                                        <th class="px-5 py-3">Tugas</th>
                                        <th class="px-4 py-3">Mata Pelajaran</th>
                                        <th class="px-4 py-3">Jenis</th>
                                        <th class="px-4 py-3">Nilai</th>
                                        <th class="px-5 py-3">Status / Feedback</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($allTasks as $task)
                                        @php $submission = $taskSubmissions->get($task->getKey()); @endphp
                                        @continue(! $submission || ! in_array($submission->status, ['dikumpulkan', 'menunggu', 'revisi', 'dinilai'], true))
                                        <tr>
                                            <td class="px-5 py-4 font-semibold text-slate-900 dark:text-slate-100">{{ $task->judul }}</td>
                                            <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ $task->mataPelajaran?->nama_mapel }}</td>
                                            <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ $task->jenis === 'kelompok' ? 'Kelompok' : 'Individu' }}</td>
                                            <td class="px-4 py-4 font-semibold text-slate-700 dark:text-slate-200">{{ $submission->nilai !== null ? $submission->nilai.'/100' : ($submission->status === 'revisi' ? 'Perlu Revisi' : 'Menunggu penilaian') }}</td>
                                            <td class="whitespace-pre-line px-5 py-4 text-slate-600 dark:text-slate-300">{{ $submission->status === 'dinilai' ? ($submission->feedback_guru ?: 'Sudah dinilai') : ($submission->status === 'revisi' ? ($submission->feedback_guru ?: 'Menunggu jawaban revisi') : 'Menunggu penilaian guru') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">Belum ada tugas yang dikumpulkan.</p>
                    @endif
                </section>

                <section class="mt-2 flex flex-col gap-4" aria-label="Rekap nilai ujian">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Riwayat Ujian</h2>
                    @php
                        $completedExams = $evaluations->filter(fn ($evaluation) => ($evaluation->hasilEvaluasis->first()?->status ?? null) !== null
                            && $evaluation->hasilEvaluasis->first()->status !== 'sedang_dikerjakan');
                    @endphp
                    @forelse ($completedExams as $evaluation)
                        @php $attempt = $evaluation->hasilEvaluasis->first(); @endphp
                        <article class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between dark:border-slate-700 dark:bg-slate-900">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-slate-100">{{ $evaluation->judul }}</p>
                                <p class="text-sm text-slate-500 dark:text-slate-400">{{ $evaluation->mataPelajaran?->nama_mapel }} · {{ $attempt->waktu_selesai?->copy()->setTimezone(config('app.local_timezone'))->format('d/m/Y H:i') }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if ($evaluation->tampilkan_nilai)
                                    <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-sm font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                                        {{ $attempt->status === 'perlu_koreksi' ? 'Skor sementara' : 'Nilai' }}: {{ $attempt->total_skor }}
                                    </span>
                                @else
                                    <span class="text-sm text-slate-500 dark:text-slate-400">Nilai disembunyikan guru</span>
                                @endif
                                <a class="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ route('siswa.ujian.hasil', $evaluation) }}">Detail</a>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">Belum ada riwayat ujian yang selesai.</p>
                    @endforelse
                </section>
            @endif
        @endif
    </div>
    <script>
        (() => {
            document.querySelectorAll('[data-open-edit-dialog]').forEach((button) => {
                const article = button.closest('article');
                const dialog = article?.querySelector('[data-edit-dialog]');
                const confirmation = dialog?.querySelector('[data-edit-step="confirm"]');
                const form = dialog?.querySelector('[data-edit-step="form"]');

                if (!dialog || !confirmation || !form) {
                    return;
                }

                button.addEventListener('click', () => dialog.showModal());
                dialog.querySelector('[data-confirm-edit]')?.addEventListener('click', () => {
                    confirmation.hidden = true;
                    form.hidden = false;
                    form.querySelector('input:not([type="hidden"]), textarea, select')?.focus();
                });
                dialog.querySelectorAll('[data-cancel-edit]').forEach((cancelButton) => {
                    cancelButton.addEventListener('click', () => dialog.close());
                });
                dialog.addEventListener('close', () => {
                    confirmation.hidden = false;
                    form.hidden = true;
                });

                if (dialog.hasAttribute('data-open-for-errors')) {
                    confirmation.hidden = true;
                    form.hidden = false;
                    dialog.showModal();
                }
            });
        })();
    </script>
@endsection
