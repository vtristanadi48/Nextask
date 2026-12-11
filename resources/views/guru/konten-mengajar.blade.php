@extends('layouts.dashboard')

@section('title', 'Pusat Konten Mengajar - Nextask')

@section('content')
    @php
        $tabs = [
            'materi' => 'Materi',
            'tugas' => 'Tugas',
            'tugas-kelompok' => 'Tugas Kelompok',
            'ujian' => 'Ujian',
            'quiz' => 'Quiz',
            'cek-tugas' => 'Cek Tugas',
        ];
        $filterQuery = array_filter([
            'kelas_id' => $selectedKelasId,
            'mata_pelajaran_id' => $selectedMataPelajaranId,
            'tugas_id' => $selectedTaskId,
        ], fn ($value): bool => $value !== '');
        $contentFormErrorFields = match ($tab) {
            'materi' => ['kelas_id', 'mata_pelajaran_id', 'judul', 'deskripsi', 'file', 'tautan_video'],
            'tugas', 'tugas-kelompok' => ['kelas_id', 'mata_pelajaran_id', 'judul', 'instruksi', 'file_lampiran', 'tenggat_waktu', 'jumlah_anggota_kelompok'],
            'ujian', 'quiz' => ['kelas_id', 'mata_pelajaran_id', 'judul', 'deskripsi', 'waktu_mulai', 'waktu_selesai', 'durasi_menit', 'status_publikasi'],
            default => [],
        };
        $assignmentLabel = fn ($kelas, $mapel): string => $kelas.' · '.$mapel;
        $renderRichText = static function (string $content): string {
            return str_replace(
                ['<del>', '</del>'],
                ['<u>', '</u>'],
                \Illuminate\Support\Str::markdown($content, [
                    'html_input' => 'strip',
                    'allow_unsafe_links' => false,
                    'renderer' => ['soft_break' => '<br>'],
                ]),
            );
        };
        $oldTaskInstruction = old('instruksi', '');
        $initialTaskInstructionHtml = $renderRichText(is_string($oldTaskInstruction) ? $oldTaskInstruction : '');
        $oldMaterialDescription = old('deskripsi', '');
        $initialMaterialDescriptionHtml = $renderRichText(is_string($oldMaterialDescription) ? $oldMaterialDescription : '');
    @endphp

    <section class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Ruang Guru</p>
            <div class="mt-2 flex flex-col gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pusat Konten Mengajar</h1>
                <p class="max-w-3xl text-sm leading-relaxed text-slate-600 sm:text-base">
                    Kelola materi pembelajaran, tugas, kuis, dan ujian kelas yang Anda ampu.
                </p>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <p class="font-semibold">Periksa kembali data yang dimasukkan.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($guruProfile && $assignments->isEmpty())
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900" role="status">
                <h2 class="font-bold">Belum ada kelas mengajar</h2>
                <p class="mt-1 text-sm leading-relaxed">
                    Admin belum menugaskan kelas dan mata pelajaran kepada akun Anda. Hubungi Admin untuk mengatur penugasan melalui Administrasi Kelas.
                </p>
            </section>
        @elseif (! $guruProfile)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900" role="status">
                <h2 class="font-bold">Profil guru belum tersedia</h2>
                <p class="mt-1 text-sm">Hubungi Admin agar profil guru pada akun Anda dilengkapi.</p>
            </section>
        @endif

        <form class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end" method="GET" action="{{ route('guru.konten-mengajar') }}">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <label class="flex flex-1 flex-col gap-1.5 text-sm font-semibold text-slate-700">
                Kelas
                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="kelas_id">
                    <option value="">Semua kelas ampuan</option>
                    @foreach ($kelasOptions as $kelasOption)
                        <option value="{{ $kelasOption->getKey() }}" @selected((string) $selectedKelasId === (string) $kelasOption->getKey())>{{ $kelasOption->nama_kelas }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-1 flex-col gap-1.5 text-sm font-semibold text-slate-700">
                Mata Pelajaran
                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="mata_pelajaran_id">
                    <option value="">Semua mata pelajaran</option>
                    @foreach ($subjectOptions as $subjectOption)
                        <option value="{{ $subjectOption->getKey() }}" @selected((string) $selectedMataPelajaranId === (string) $subjectOption->getKey())>{{ $subjectOption->nama_mapel }}</option>
                    @endforeach
                </select>
            </label>
            @if ($tab === 'cek-tugas')
                <label class="flex flex-1 flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Tugas
                    <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="tugas_id">
                        <option value="">Semua tugas</option>
                        @foreach ($taskOptions as $taskOption)
                            <option value="{{ $taskOption->getKey() }}" @selected((string) $selectedTaskId === (string) $taskOption->getKey())>
                                {{ $taskOption->judul }} · {{ $taskOption->jenis === 'kelompok' ? 'Kelompok' : 'Individu' }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif
            <div class="flex gap-2">
                <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" type="submit">Terapkan Filter</button>
                <a class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50" href="{{ route('guru.konten-mengajar', ['tab' => $tab]) }}">Reset</a>
            </div>
        </form>

        <nav class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Kategori konten mengajar">
            @foreach ($tabs as $tabKey => $label)
                <a
                    class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === $tabKey ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    href="{{ route('guru.konten-mengajar', ['tab' => $tabKey, ...$filterQuery]) }}"
                    @if ($tab === $tabKey) aria-current="page" @endif
                >{{ $label }}</a>
            @endforeach
        </nav>

        @if ($tab === 'materi')
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-lg font-bold text-slate-900">Materi Pembelajaran</h2>
                        <p class="text-sm text-slate-500">Bagikan bahan belajar dan referensi untuk kelas ampuan.</p>
                    </div>
                    @if ($assignments->isNotEmpty())
                        <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800" type="button" data-open-content>
                            <span aria-hidden="true">＋</span> Tambah Materi
                        </button>
                    @endif
                </header>
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 xl:grid-cols-3">
                    @forelse ($materials as $material)
                        <article class="flex flex-col gap-4 rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-col gap-2">
                                <div class="flex flex-wrap gap-2 text-xs font-semibold text-blue-700">
                                    <span class="rounded-full bg-blue-50 px-2.5 py-1">{{ $material->kelas->nama_kelas }}</span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $material->mataPelajaran->nama_mapel }}</span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900">{{ $material->judul }}</h3>
                                @if ($material->deskripsi)
                                    <div class="text-sm leading-relaxed text-slate-600 [&_h3]:mt-2 [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">
                                        {!! $renderRichText($material->deskripsi) !!}
                                    </div>
                                @endif
                                @if ($material->semester)
                                    <p class="text-xs text-slate-500">{{ $material->semester->tahunAkademik->nama_tahun }} · {{ $material->semester->nama }}</p>
                                @endif
                            </div>
                            <div class="mt-auto flex flex-wrap gap-2">
                                @if ($material->file_path)
                                    <a class="rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50" href="{{ asset('storage/'.$material->file_path) }}" target="_blank" rel="noopener">Lihat / Unduh File</a>
                                @endif
                                @if ($material->tautan_video)
                                    <a class="rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50" href="{{ $material->tautan_video }}" target="_blank" rel="noopener noreferrer">Buka Referensi</a>
                                @endif
                                @if (! $material->file_path && ! $material->tautan_video)
                                    <span class="text-xs text-slate-400">Belum ada file atau tautan.</span>
                                @endif
                            </div>
                            <div class="flex gap-2 border-t border-slate-100 pt-3">
                                <button
                                    class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    type="button"
                                    data-edit-content
                                    data-id="{{ $material->getKey() }}"
                                    data-edit-title="Edit Materi"
                                    data-update-url="{{ route('guru.konten-mengajar.materi.update', ['materiAjar' => '__record__', ...$filterQuery]) }}"
                                    data-kelas="{{ $material->kelas_id }}"
                                    data-mapel="{{ $material->mata_pelajaran_id }}"
                                    data-judul="{{ $material->judul }}"
                                    data-deskripsi="{{ $material->deskripsi }}"
                                    data-rich-text-html="{{ $renderRichText($material->deskripsi ?? '') }}"
                                    data-tautan="{{ $material->tautan_video }}"
                                >Edit</button>
                                <form method="POST" action="{{ route('guru.konten-mengajar.materi.destroy', ['materiAjar' => $material, ...$filterQuery]) }}" onsubmit="return confirm('Hapus materi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50" type="submit">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 sm:col-span-2 xl:col-span-3">Belum ada materi untuk filter kelas dan mata pelajaran ini.</p>
                    @endforelse
                </div>
            </section>

            @if ($assignments->isNotEmpty())
                <dialog class="m-auto w-[min(48rem,calc(100%-2rem))] max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40" data-content-dialog>
                    <form class="flex flex-col gap-4 p-5 sm:p-6" id="content-form" method="POST" enctype="multipart/form-data" action="{{ route('guru.konten-mengajar.materi.store', $filterQuery) }}" data-store-url="{{ route('guru.konten-mengajar.materi.store', $filterQuery) }}">
                        @csrf
                        <input type="hidden" name="_method" value="PUT" data-method-field disabled>
                        <header class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900" data-dialog-title data-create-title="Tambah Materi">Tambah Materi</h2>
                                <p class="mt-1 text-sm text-slate-500">File dapat berupa PDF, PPT, PPTX, atau DOCX, maksimal 20 MB.</p>
                            </div>
                            <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100" type="button" data-close-content aria-label="Tutup">×</button>
                        </header>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">Judul
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="judul" required maxlength="255" value="{{ old('judul') }}">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Kelas
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="kelas_id" required>
                                    <option value="">Pilih kelas</option>
                                    @foreach ($kelasOptions as $kelasOption)
                                        <option value="{{ $kelasOption->getKey() }}" @selected(old('kelas_id') == $kelasOption->getKey())>{{ $kelasOption->nama_kelas }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Mata Pelajaran
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="mata_pelajaran_id" required>
                                    <option value="">Pilih mata pelajaran</option>
                                    @foreach ($assignments as $assignment)
                                        <option value="{{ $assignment->mata_pelajaran_id }}" data-assignment-class="{{ $assignment->kelas_id }}" @selected(old('mata_pelajaran_id') == $assignment->mata_pelajaran_id)>
                                            {{ $assignmentLabel($assignment->kelas->nama_kelas, $assignment->mataPelajaran->nama_mapel) }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">
                                <span>Deskripsi</span>
                                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white transition focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-100">
                                    <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50 p-2" role="toolbar" aria-label="Format deskripsi" data-rich-text-toolbar>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Paragraf" title="Paragraf" data-rich-text-command="formatBlock" data-rich-text-value="P">¶</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Judul 3" title="Judul 3" data-rich-text-command="formatBlock" data-rich-text-value="H3">H3</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Tebal" title="Tebal" data-rich-text-command="bold">B</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs italic text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Miring" title="Miring" data-rich-text-command="italic">I</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs text-slate-600 underline transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Garis bawah" title="Garis bawah" data-rich-text-command="underline">U</button>
                                        <span class="mx-1 h-5 border-l border-slate-200" aria-hidden="true"></span>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Daftar berpoin" title="Daftar berpoin" data-rich-text-command="insertUnorderedList">• Daftar</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Daftar bernomor" title="Daftar bernomor" data-rich-text-command="insertOrderedList">1. Daftar</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Tambahkan tautan" title="Tambahkan tautan" data-rich-text-command="createLink">Link</button>
                                    </div>
                                    <div class="rich-text-editor min-h-32 p-3.5 font-normal leading-relaxed text-slate-700 outline-none [&_h3]:text-base [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:list-disc [&_ul]:pl-5"
                                        contenteditable="true"
                                        role="textbox"
                                        aria-label="Deskripsi materi"
                                        aria-multiline="true"
                                        spellcheck="true"
                                        data-rich-text-editor
                                        data-initial-html="{{ $initialMaterialDescriptionHtml }}"
                                        data-placeholder="Tulis deskripsi materi dengan paragraf, daftar, atau penekanan teks..."
                                    ></div>
                                </div>
                                <textarea class="hidden" name="deskripsi" data-rich-text-input>{{ old('deskripsi') }}</textarea>
                            </div>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Upload File
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="file" name="file" accept=".pdf,.ppt,.pptx,.docx">
                                <span class="text-xs font-normal text-slate-500">Kosongkan saat edit untuk mempertahankan file sebelumnya.</span>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Link Video / Referensi
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="url" name="tautan_video" maxlength="255" value="{{ old('tautan_video') }}" placeholder="https://...">
                            </label>
                        </div>
                        <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700" type="button" data-close-content>Batal</button>
                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Materi</button>
                        </footer>
                    </form>
                </dialog>
            @endif
        @elseif ($tab === 'tugas' || $tab === 'tugas-kelompok')
            @php
                $isGroupTask = $tab === 'tugas-kelompok';
                $currentTasks = $isGroupTask ? $groupTasks : $individualTasks;
                $currentTaskKind = $isGroupTask ? 'kelompok' : 'individu';
                $taskTabLabel = $isGroupTask ? 'Tugas Kelompok' : 'Tugas Individu';
                $taskStoreUrl = route('guru.konten-mengajar.tugas.store', ['jenis' => $currentTaskKind, ...$filterQuery]);
            @endphp
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-lg font-bold text-slate-900">{{ $taskTabLabel }}</h2>
                        <p class="text-sm text-slate-500">Atur instruksi, lampiran, tenggat, dan pantau pengumpulan siswa.</p>
                    </div>
                    @if ($assignments->isNotEmpty())
                        <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800" type="button" data-open-content>
                            <span aria-hidden="true">＋</span> Tambah {{ $isGroupTask ? 'Tugas Kelompok' : 'Tugas' }}
                        </button>
                    @endif
                </header>
                <div class="flex flex-col gap-4 p-5 sm:p-6">
                    @forelse ($currentTasks as $task)
                        @php
                            $taskInstructionHtml = $renderRichText($task->instruksi);
                        @endphp
                        <article class="flex flex-col gap-4 rounded-xl border border-slate-200 p-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex flex-col gap-2">
                                <div class="flex flex-wrap gap-2 text-xs font-semibold text-indigo-700">
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1">{{ $task->kelas->nama_kelas }}</span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $task->mataPelajaran->nama_mapel }}</span>
                                </div>
                                <h3 class="font-bold text-slate-900">{{ $task->judul }}</h3>
                                <div class="task-instruction-content text-sm leading-relaxed text-slate-600 [&_a]:text-blue-700 [&_a]:underline [&_h3]:font-semibold [&_h3]:text-slate-800 [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-2 [&_strong]:font-semibold [&_ul]:list-disc [&_ul]:pl-5">
                                    {!! $taskInstructionHtml !!}
                                </div>
                                <p class="text-sm font-semibold text-slate-700">Tenggat: {{ $task->tenggat_waktu->format('d/m/Y H:i') }}</p>
                                @if ($isGroupTask)
                                    <p class="text-sm text-slate-600">Maksimal {{ $task->jumlah_anggota_kelompok }} anggota per kelompok.</p>
                                @endif
                                <p class="text-sm text-slate-500">{{ $task->jumlah_sudah_mengumpulkan }} siswa mengumpulkan</p>
                                @if ($task->file_lampiran)
                                    <a class="w-fit text-sm font-semibold text-blue-700 hover:underline" href="{{ asset('storage/'.$task->file_lampiran) }}" target="_blank" rel="noopener">Lihat / Unduh Lampiran</a>
                                @endif
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <button
                                    class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    type="button"
                                    data-edit-content
                                    data-id="{{ $task->getKey() }}"
                                    data-edit-title="Edit {{ $isGroupTask ? 'Tugas Kelompok' : 'Tugas Individu' }}"
                                    data-update-url="{{ route('guru.konten-mengajar.tugas.update', ['tugasPelajaran' => '__record__', ...$filterQuery]) }}"
                                    data-kelas="{{ $task->kelas_id }}"
                                    data-mapel="{{ $task->mata_pelajaran_id }}"
                                    data-judul="{{ $task->judul }}"
                                    data-rich-text-html="{{ $taskInstructionHtml }}"
                                    data-tenggat="{{ $task->tenggat_waktu->format('Y-m-d\TH:i') }}"
                                    data-anggota="{{ $task->jumlah_anggota_kelompok }}"
                                >Edit</button>
                                <form method="POST" action="{{ route('guru.konten-mengajar.tugas.destroy', ['tugasPelajaran' => $task, ...$filterQuery]) }}" onsubmit="return confirm('Hapus tugas ini beserta semua pengumpulannya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50" type="submit">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">Belum ada tugas pada kelas dan mata pelajaran ini.</p>
                    @endforelse
                </div>
            </section>

            @if ($assignments->isNotEmpty())
                <dialog class="m-auto w-[min(42rem,calc(100%-2rem))] max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40" data-content-dialog>
                    <form class="flex flex-col gap-4 p-5 sm:p-6" id="content-form" method="POST" enctype="multipart/form-data" action="{{ $taskStoreUrl }}" data-store-url="{{ $taskStoreUrl }}">
                        @csrf
                        <input type="hidden" name="_method" value="PUT" data-method-field disabled>
                        <header class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900" data-dialog-title data-create-title="Tambah {{ $isGroupTask ? 'Tugas Kelompok' : 'Tugas Individu' }}">Tambah {{ $isGroupTask ? 'Tugas Kelompok' : 'Tugas Individu' }}</h2>
                                <p class="mt-1 text-sm text-slate-500">Lampiran dapat berupa PDF, PPT, PPTX, atau DOCX; maksimal 20 MB.</p>
                            </div>
                            <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100" type="button" data-close-content aria-label="Tutup">×</button>
                        </header>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">Judul
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="judul" required maxlength="255" value="{{ old('judul') }}">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Kelas
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="kelas_id" required>
                                    <option value="">Pilih kelas</option>
                                    @foreach ($kelasOptions as $kelasOption)
                                        <option value="{{ $kelasOption->getKey() }}" @selected(old('kelas_id') == $kelasOption->getKey())>{{ $kelasOption->nama_kelas }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Mata Pelajaran
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="mata_pelajaran_id" required>
                                    <option value="">Pilih mata pelajaran</option>
                                    @foreach ($assignments as $assignment)
                                        <option value="{{ $assignment->mata_pelajaran_id }}" data-assignment-class="{{ $assignment->kelas_id }}" @selected(old('mata_pelajaran_id') == $assignment->mata_pelajaran_id)>
                                            {{ $assignmentLabel($assignment->kelas->nama_kelas, $assignment->mataPelajaran->nama_mapel) }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">
                                <span>Instruksi</span>
                                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white transition focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-100">
                                    <div class="flex flex-wrap items-center gap-1 border-b border-slate-200 bg-slate-50 p-2" role="toolbar" aria-label="Format instruksi" data-rich-text-toolbar>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Paragraf" title="Paragraf" data-rich-text-command="formatBlock" data-rich-text-value="P">¶</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Judul 3" title="Judul 3" data-rich-text-command="formatBlock" data-rich-text-value="H3">H3</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Tebal" title="Tebal" data-rich-text-command="bold">B</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs italic text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Miring" title="Miring" data-rich-text-command="italic">I</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs text-slate-600 underline transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Garis bawah" title="Garis bawah" data-rich-text-command="underline">U</button>
                                        <span class="mx-1 h-5 border-l border-slate-200" aria-hidden="true"></span>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Daftar berpoin" title="Daftar berpoin" data-rich-text-command="insertUnorderedList">• Daftar</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Daftar bernomor" title="Daftar bernomor" data-rich-text-command="insertOrderedList">1. Daftar</button>
                                        <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-white hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-blue-600" type="button" aria-label="Tambahkan tautan" title="Tambahkan tautan" data-rich-text-command="createLink">Link</button>
                                    </div>
                                    <div class="rich-text-editor min-h-32 p-3.5 font-normal leading-relaxed text-slate-700 outline-none [&_h3]:text-base [&_h3]:font-semibold [&_ol]:list-decimal [&_ol]:pl-5 [&_ul]:list-disc [&_ul]:pl-5"
                                        contenteditable="true"
                                        role="textbox"
                                        aria-label="Instruksi tugas"
                                        aria-multiline="true"
                                        aria-required="true"
                                        spellcheck="true"
                                        data-rich-text-editor
                                        data-rich-text-required="true"
                                        data-initial-html="{{ $initialTaskInstructionHtml }}"
                                        data-placeholder="Tulis instruksi dengan paragraf, daftar, atau penekanan teks..."
                                    ></div>
                                </div>
                                <textarea class="hidden" name="instruksi" data-rich-text-input>{{ old('instruksi') }}</textarea>
                                <p class="hidden text-xs font-normal text-rose-600" data-rich-text-error>Instruksi wajib diisi.</p>
                            </div>
                            @if ($isGroupTask)
                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">Maksimal Anggota per Kelompok
                                    <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="number" min="2" max="100" name="jumlah_anggota_kelompok" required value="{{ old('jumlah_anggota_kelompok') }}">
                                </label>
                            @else
                                <input type="hidden" name="jumlah_anggota_kelompok" value="">
                            @endif
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Lampiran Soal
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="file" name="file_lampiran" accept=".pdf,.ppt,.pptx,.docx">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Tenggat Waktu
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="datetime-local" name="tenggat_waktu" required value="{{ old('tenggat_waktu') }}">
                            </label>
                        </div>
                        <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700" type="button" data-close-content>Batal</button>
                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Tugas</button>
                        </footer>
                    </form>
                </dialog>
            @endif
        @elseif ($tab === 'ujian' || $tab === 'quiz')
            @php
                $isExam = $tab === 'ujian';
                $evaluationTitle = $isExam ? 'Ujian Resmi' : 'Quiz Singkat';
                $evaluationAction = $isExam ? 'Tambah Ujian' : 'Tambah Quiz';
                $evaluationStoreUrl = route('guru.konten-mengajar.evaluasi.store', ['kategori' => $tab, ...$filterQuery]);
            @endphp
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-lg font-bold text-slate-900">{{ $evaluationTitle }}</h2>
                        <p class="text-sm text-slate-500">Atur jadwal, durasi, publikasi, dan bank soal pilihan ganda.</p>
                    </div>
                    @if ($assignments->isNotEmpty())
                        <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800" type="button" data-open-content>
                            <span aria-hidden="true">{{ $isExam ? '▤' : 'ϟ' }}</span> {{ $evaluationAction }}
                        </button>
                    @endif
                </header>
                <div class="flex flex-col gap-4 p-5 sm:p-6">
                    @forelse ($evaluations as $evaluation)
                        <article class="flex flex-col gap-4 rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex flex-col gap-2">
                                    <div class="flex flex-wrap gap-2 text-xs font-semibold text-rose-700">
                                        <span class="rounded-full bg-rose-50 px-2.5 py-1">{{ $evaluation->kelas->nama_kelas }}</span>
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1">{{ $evaluation->mataPelajaran->nama_mapel }}</span>
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-1">{{ $evaluation->status_publikasi === 'terbit' ? 'Terbit' : 'Draft' }}</span>
                                    </div>
                                    <h3 class="font-bold text-slate-900">{{ $evaluation->judul }}</h3>
                                    @if ($evaluation->deskripsi)
                                        <p class="text-sm text-slate-600">{{ $evaluation->deskripsi }}</p>
                                    @endif
                                    <p class="text-sm text-slate-600">
                                        {{ $evaluation->waktu_mulai->format('d/m/Y H:i') }} – {{ $evaluation->waktu_selesai->format('d/m/Y H:i') }}
                                        <span class="mx-1 text-slate-300">·</span>{{ $evaluation->durasi_menit }} menit
                                        <span class="mx-1 text-slate-300">·</span>{{ $evaluation->soal_evaluasis_count }} soal
                                    </p>
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    <button
                                        class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        type="button"
                                        data-edit-content
                                        data-id="{{ $evaluation->getKey() }}"
                                        data-edit-title="Edit {{ $isExam ? 'Ujian' : 'Quiz' }}"
                                        data-update-url="{{ route('guru.konten-mengajar.evaluasi.update', ['evaluasi' => '__record__', ...$filterQuery]) }}"
                                        data-kelas="{{ $evaluation->kelas_id }}"
                                        data-mapel="{{ $evaluation->mata_pelajaran_id }}"
                                        data-judul="{{ $evaluation->judul }}"
                                        data-deskripsi="{{ $evaluation->deskripsi }}"
                                        data-mulai="{{ $evaluation->waktu_mulai->format('Y-m-d\TH:i') }}"
                                        data-selesai="{{ $evaluation->waktu_selesai->format('Y-m-d\TH:i') }}"
                                        data-durasi="{{ $evaluation->durasi_menit }}"
                                        data-status="{{ $evaluation->status_publikasi }}"
                                    >Edit</button>
                                    <form method="POST" action="{{ route('guru.konten-mengajar.evaluasi.destroy', ['evaluasi' => $evaluation, ...$filterQuery]) }}" onsubmit="return confirm('Hapus {{ strtolower($evaluationTitle) }} dan semua soalnya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </div>
                            <div class="flex flex-col gap-3 border-t border-slate-100 pt-3">
                                <button class="w-fit rounded-lg border border-blue-200 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50" type="button" data-open-question data-id="{{ $evaluation->getKey() }}" data-title="{{ $evaluation->judul }}">Kelola Soal</button>
                                @if ($evaluation->soalEvaluasis->isNotEmpty())
                                    <ol class="flex flex-col gap-3">
                                        @foreach ($evaluation->soalEvaluasis as $question)
                                            <li class="rounded-lg bg-slate-50 p-3 text-sm">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div class="flex flex-col gap-1.5">
                                                        <p class="font-semibold text-slate-800">{{ $loop->iteration }}. {{ $question->pertanyaan }}</p>
                                                        <p class="text-slate-600">A. {{ $question->opsi_a }} · B. {{ $question->opsi_b }}</p>
                                                        <p class="text-slate-600">C. {{ $question->opsi_c }} · D. {{ $question->opsi_d }}</p>
                                                        <p class="text-xs text-slate-500">Kunci {{ $question->kunci_jawaban }} · Bobot {{ $question->bobot_nilai }}</p>
                                                    </div>
                                                    <form method="POST" action="{{ route('guru.konten-mengajar.soal.destroy', ['evaluasi' => $evaluation, 'soalEvaluasi' => $question, ...$filterQuery]) }}" onsubmit="return confirm('Hapus soal ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="text-xs font-semibold text-rose-700 hover:underline" type="submit">Hapus soal</button>
                                                    </form>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                                @else
                                    <p class="text-sm text-slate-500">Belum ada soal. Gunakan Kelola Soal untuk menambah pertanyaan.</p>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">Belum ada {{ strtolower($evaluationTitle) }} pada kelas dan mata pelajaran ini.</p>
                    @endforelse
                </div>
            </section>

            @if ($assignments->isNotEmpty())
                <dialog class="m-auto w-[min(42rem,calc(100%-2rem))] max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40" data-content-dialog>
                    <form class="flex flex-col gap-4 p-5 sm:p-6" id="content-form" method="POST" action="{{ $evaluationStoreUrl }}" data-store-url="{{ $evaluationStoreUrl }}">
                        @csrf
                        <input type="hidden" name="_method" value="PUT" data-method-field disabled>
                        <header class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900" data-dialog-title data-create-title="{{ $evaluationAction }}">{{ $evaluationAction }}</h2>
                                <p class="mt-1 text-sm text-slate-500">Atur kelas, jadwal pelaksanaan, durasi, dan status publikasi.</p>
                            </div>
                            <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100" type="button" data-close-content aria-label="Tutup">×</button>
                        </header>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">Judul
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="judul" required maxlength="255" value="{{ old('judul') }}">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Kelas
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="kelas_id" required>
                                    <option value="">Pilih kelas</option>
                                    @foreach ($kelasOptions as $kelasOption)
                                        <option value="{{ $kelasOption->getKey() }}" @selected(old('kelas_id') == $kelasOption->getKey())>{{ $kelasOption->nama_kelas }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Mata Pelajaran
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="mata_pelajaran_id" required>
                                    <option value="">Pilih mata pelajaran</option>
                                    @foreach ($assignments as $assignment)
                                        <option value="{{ $assignment->mata_pelajaran_id }}" data-assignment-class="{{ $assignment->kelas_id }}" @selected(old('mata_pelajaran_id') == $assignment->mata_pelajaran_id)>
                                            {{ $assignmentLabel($assignment->kelas->nama_kelas, $assignment->mataPelajaran->nama_mapel) }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 sm:col-span-2">Deskripsi
                                <textarea class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="deskripsi" rows="3">{{ old('deskripsi') }}</textarea>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Waktu Mulai
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="datetime-local" name="waktu_mulai" required value="{{ old('waktu_mulai') }}">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Waktu Selesai
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="datetime-local" name="waktu_selesai" required value="{{ old('waktu_selesai') }}">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Durasi (menit)
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="number" name="durasi_menit" min="1" max="1440" required value="{{ old('durasi_menit', 60) }}">
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Status Publikasi
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="status_publikasi">
                                    <option value="terbit" @selected(old('status_publikasi', 'terbit') === 'terbit')>Terbit</option>
                                    <option value="draft" @selected(old('status_publikasi') === 'draft')>Draft</option>
                                </select>
                            </label>
                        </div>
                        <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700" type="button" data-close-content>Batal</button>
                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan</button>
                        </footer>
                    </form>
                </dialog>

                <dialog class="w-[min(48rem,calc(100%-2rem))] max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40" data-question-dialog>
                    <form class="flex flex-col gap-4 p-5 sm:p-6" method="POST" action="#" data-question-form data-store-template="{{ route('guru.konten-mengajar.soal.store', ['evaluasi' => '__evaluation__', ...$filterQuery]) }}">
                        @csrf
                        <header class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Kelola Soal</h2>
                                <p class="mt-1 text-sm text-slate-500" data-question-title></p>
                            </div>
                            <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100" type="button" data-close-question aria-label="Tutup">×</button>
                        </header>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Pertanyaan
                            <textarea class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="pertanyaan" rows="3" required></textarea>
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (['a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D'] as $optionKey => $optionLabel)
                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Opsi {{ $optionLabel }}
                                    <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="opsi_{{ $optionKey }}" required maxlength="255">
                                </label>
                            @endforeach
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Kunci Jawaban
                                <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal" name="kunci_jawaban" required>
                                    <option value="">Pilih kunci</option>
                                    @foreach (['A', 'B', 'C', 'D'] as $key)
                                        <option value="{{ $key }}">{{ $key }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Bobot Nilai
                                <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="number" name="bobot_nilai" min="1" max="1000" required value="10">
                            </label>
                        </div>
                        <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700" type="button" data-close-question>Batal</button>
                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Tambah Soal</button>
                        </footer>
                    </form>
                </dialog>
            @endif
        @elseif ($tab === 'cek-tugas')
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-col gap-2 border-b border-slate-100 p-5 sm:p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Cek &amp; Nilai Tugas</h2>
                            <p class="mt-1 text-sm text-slate-500">Tinjau jawaban siswa dan simpan skor serta umpan balik.</p>
                        </div>
                        <span class="w-fit rounded-xl bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700">Pengumpulan Tugas</span>
                    </div>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[950px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Nama Siswa</th>
                                <th class="px-4 py-3">NISN</th>
                                <th class="px-4 py-3">Tugas / Kelompok</th>
                                <th class="px-4 py-3">Waktu Kumpul</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">File Jawaban</th>
                                <th class="px-5 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($submissions as $submission)
                                <tr>
                                    <td class="px-5 py-4 font-semibold text-slate-800">{{ $submission->siswaProfile->user->name }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $submission->siswaProfile->nisn }}</td>
                                    <td class="px-4 py-4 text-slate-600">
                                        <span class="block font-medium text-slate-800">{{ $submission->tugasPelajaran->judul }}</span>
                                        @if ($submission->tugasPelajaran->jenis === 'kelompok')
                                            <span class="text-xs text-slate-500">{{ $submission->nama_kelompok ?: 'Nama kelompok belum diisi' }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">{{ $submission->waktu_kumpul?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $submission->status === 'dinilai' ? 'bg-emerald-50 text-emerald-700' : ($submission->status === 'dikumpulkan' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ $submission->status === 'dinilai' ? 'Sudah Dinilai' : ($submission->status === 'dikumpulkan' ? 'Sudah Mengumpulkan' : 'Belum Mengumpulkan') }}
                                        </span>
                                        @if ($submission->nilai !== null)
                                            <span class="ml-1 text-xs font-semibold text-slate-600">{{ $submission->nilai }}/100</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($submission->file_jawaban)
                                            <a class="font-semibold text-blue-700 hover:underline" href="{{ asset('storage/'.$submission->file_jawaban) }}" target="_blank" rel="noopener">Lihat Jawaban</a>
                                        @else
                                            <span class="text-slate-400">Tidak ada file</span>
                                        @endif
                                        @if ($submission->catatan_siswa)
                                            <p class="mt-1 max-w-xs text-xs text-slate-500">{{ $submission->catatan_siswa }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($submission->status !== 'belum_mengumpulkan')
                                            <button
                                                class="rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-800"
                                                type="button"
                                                data-open-grade
                                                data-url="{{ route('guru.konten-mengajar.pengumpulan.grade', ['pengumpulanTugas' => $submission, ...$filterQuery]) }}"
                                                data-nilai="{{ $submission->nilai }}"
                                                data-feedback="{{ $submission->feedback_guru }}"
                                            >{{ $submission->status === 'dinilai' ? 'Ubah Nilai' : 'Beri Nilai' }}</button>
                                        @else
                                            <span class="text-xs text-slate-400">Belum ada jawaban</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-5 py-10 text-center text-slate-500" colspan="7">Belum ada pengumpulan untuk filter kelas, mata pelajaran, dan tugas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($submissions)
                    <div class="border-t border-slate-100 p-4">{{ $submissions->links() }}</div>
                @endif
            </section>

            @if ($assignments->isNotEmpty())
                <dialog class="w-[min(34rem,calc(100%-2rem))] rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40" data-grade-dialog>
                    <form class="flex flex-col gap-4 p-5 sm:p-6" method="POST" action="#" data-grade-form>
                        @csrf
                        @method('PATCH')
                        <header class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">Beri Nilai</h2>
                                <p class="mt-1 text-sm text-slate-500">Masukkan skor dari 0 sampai 100 dan umpan balik untuk siswa.</p>
                            </div>
                            <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100" type="button" data-close-grade aria-label="Tutup">×</button>
                        </header>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Nilai (0–100)
                            <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" type="number" name="nilai" min="0" max="100" required>
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">Catatan / Feedback Guru
                            <textarea class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal" name="feedback_guru" rows="4"></textarea>
                        </label>
                        <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                            <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700" type="button" data-close-grade>Batal</button>
                            <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Nilai</button>
                        </footer>
                    </form>
                </dialog>
            @endif
        @endif
    </section>

    @if (in_array($tab, ['materi', 'tugas', 'tugas-kelompok', 'ujian', 'quiz'], true) && $assignments->isNotEmpty())
        <script>
            (() => {
                const contentDialog = document.querySelector('[data-content-dialog]');
                const contentForm = document.querySelector('#content-form');
                const methodField = contentForm?.querySelector('[data-method-field]');
                const titleField = contentDialog?.querySelector('[data-dialog-title]');
                const classField = contentForm?.elements.namedItem('kelas_id');
                const subjectField = contentForm?.elements.namedItem('mata_pelajaran_id');
                const richTextEditor = contentForm?.querySelector('[data-rich-text-editor]');
                const richTextInput = contentForm?.querySelector('[data-rich-text-input]');
                const richTextToolbar = contentForm?.querySelector('[data-rich-text-toolbar]');
                const richTextError = contentForm?.querySelector('[data-rich-text-error]');

                if (richTextEditor && richTextInput && richTextToolbar) {
                    const escapeRichTextText = (text) => text.replace(/([\\`*_{}\[\]()#+\-.!|<>~+])/g, '\\$1');
                    const serializeRichTextNode = (node) => {
                        if (node.nodeType === Node.TEXT_NODE) {
                            return escapeRichTextText(node.nodeValue || '');
                        }
                        if (node.nodeType !== Node.ELEMENT_NODE) {
                            return '';
                        }

                        const children = Array.from(node.childNodes, serializeRichTextNode).join('');
                        switch (node.tagName) {
                            case 'P':
                            case 'DIV':
                                return children.trim() ? `${children.trim()}\n\n` : '';
                            case 'H3':
                                return children.trim() ? `### ${children.trim()}\n\n` : '';
                            case 'STRONG':
                            case 'B':
                                return children ? `**${children}**` : '';
                            case 'EM':
                            case 'I':
                                return children ? `*${children}*` : '';
                            case 'U':
                                return children ? `~~${children}~~` : '';
                            case 'BR':
                                return '  \n';
                            case 'UL':
                            case 'OL': {
                                let itemNumber = 0;
                                const items = Array.from(node.children)
                                    .filter((item) => item.tagName === 'LI')
                                    .map((item) => {
                                        itemNumber += 1;
                                        const prefix = node.tagName === 'UL' ? '- ' : `${itemNumber}. `;
                                        const content = Array.from(item.childNodes, serializeRichTextNode).join('').trim();
                                        return `${prefix}${content}\n`;
                                    });
                                return items.length ? `${items.join('')}\n` : '';
                            }
                            case 'A': {
                                const href = node.getAttribute('href');
                                if (!href) {
                                    return children;
                                }
                                let safeUrl;
                                try {
                                    safeUrl = new URL(href, window.location.origin);
                                } catch {
                                    return children;
                                }
                                if (!['http:', 'https:', 'mailto:'].includes(safeUrl.protocol)) {
                                    return children;
                                }
                                const label = children.trim() || escapeRichTextText(safeUrl.href);
                                const destination = safeUrl.href.replace(/[()\\]/g, '\\$&');
                                return `[${label}](${destination})`;
                            }
                            default:
                                return children;
                        }
                    };
                    const syncRichTextInput = () => {
                        richTextInput.value = serializeRichTextNode(richTextEditor).trim();
                    };

                    richTextEditor.innerHTML = richTextEditor.dataset.initialHtml || '';
                    richTextToolbar.addEventListener('mousedown', (event) => {
                        if (event.target instanceof Element && event.target.closest('button')) {
                            event.preventDefault();
                        }
                    });
                    richTextToolbar.addEventListener('click', (event) => {
                        const button = event.target instanceof Element
                            ? event.target.closest('[data-rich-text-command]')
                            : null;
                        if (!button) {
                            return;
                        }

                        const command = button.dataset.richTextCommand;
                        let value = button.dataset.richTextValue || null;
                        if (command === 'createLink') {
                            value = window.prompt('Masukkan URL tautan:');
                            if (!value) {
                                return;
                            }
                        }

                        document.execCommand(command, false, value);
                        richTextEditor.focus();
                        richTextEditor.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                    richTextEditor.addEventListener('input', () => {
                        richTextEditor.removeAttribute('aria-invalid');
                        richTextError?.classList.add('hidden');
                    });
                    richTextEditor.addEventListener('click', (event) => {
                        const link = event.target instanceof Element ? event.target.closest('a') : null;
                        if (link) {
                            event.preventDefault();
                        }
                    });
                    contentForm.addEventListener('submit', (event) => {
                        syncRichTextInput();
                        if (richTextEditor.dataset.richTextRequired === 'true' && !richTextEditor.textContent.trim()) {
                            event.preventDefault();
                            richTextEditor.setAttribute('aria-invalid', 'true');
                            richTextError?.classList.remove('hidden');
                            richTextEditor.focus();
                        }
                    });
                }

                if (contentDialog && contentForm && methodField && titleField) {
                    const filterSubjectOptions = (clearInvalidSelection) => {
                        Array.from(subjectField.options).forEach((option) => {
                            if (!option.dataset.assignmentClass) {
                                return;
                            }
                            const belongsToSelectedClass = !classField.value || option.dataset.assignmentClass === classField.value;
                            option.disabled = !belongsToSelectedClass;
                            option.hidden = !belongsToSelectedClass;
                        });
                        if (clearInvalidSelection && subjectField.selectedOptions[0]?.disabled) {
                            subjectField.value = '';
                        }
                    };

                    classField.addEventListener('change', () => filterSubjectOptions(true));
                    document.querySelector('[data-open-content]')?.addEventListener('click', () => {
                        contentForm.reset();
                        if (richTextEditor && richTextInput) {
                            richTextEditor.replaceChildren();
                            richTextInput.value = '';
                            richTextError?.classList.add('hidden');
                            richTextEditor.removeAttribute('aria-invalid');
                        }
                        contentForm.action = contentForm.dataset.storeUrl;
                        methodField.disabled = true;
                        titleField.textContent = titleField.dataset.createTitle;
                        filterSubjectOptions(false);
                        contentDialog.showModal();
                    });

                    document.querySelectorAll('[data-edit-content]').forEach((button) => {
                        button.addEventListener('click', () => {
                            contentForm.reset();
                            contentForm.action = button.dataset.updateUrl.replace('__record__', button.dataset.id);
                            methodField.disabled = false;
                            titleField.textContent = button.dataset.editTitle;
                            classField.value = button.dataset.kelas;
                            filterSubjectOptions(false);
                            subjectField.value = button.dataset.mapel;
                            if (richTextEditor && richTextInput) {
                                richTextEditor.innerHTML = button.dataset.richTextHtml || '';
                                richTextInput.value = '';
                                richTextError?.classList.add('hidden');
                                richTextEditor.removeAttribute('aria-invalid');
                            }
                            Object.entries({
                                judul: button.dataset.judul,
                                deskripsi: button.dataset.deskripsi,
                                tautan_video: button.dataset.tautan,
                                instruksi: button.dataset.instruksi,
                                tenggat_waktu: button.dataset.tenggat,
                                jumlah_anggota_kelompok: button.dataset.anggota,
                                waktu_mulai: button.dataset.mulai,
                                waktu_selesai: button.dataset.selesai,
                                durasi_menit: button.dataset.durasi,
                                status_publikasi: button.dataset.status,
                            }).forEach(([name, value]) => {
                                const field = contentForm.elements.namedItem(name);
                                if (field && value !== undefined) {
                                    field.value = value;
                                }
                            });
                            contentDialog.showModal();
                        });
                    });

                    contentDialog.querySelectorAll('[data-close-content]').forEach((button) => {
                        button.addEventListener('click', () => contentDialog.close());
                    });

                    @if ($errors->hasAny($contentFormErrorFields))
                        contentDialog.showModal();
                    @endif
                }

                const questionDialog = document.querySelector('[data-question-dialog]');
                const questionForm = questionDialog?.querySelector('[data-question-form]');
                if (questionDialog && questionForm) {
                    document.querySelectorAll('[data-open-question]').forEach((button) => {
                        button.addEventListener('click', () => {
                            questionForm.reset();
                            questionForm.action = questionForm.dataset.storeTemplate.replace('__evaluation__', button.dataset.id);
                            questionDialog.querySelector('[data-question-title]').textContent = button.dataset.title;
                            questionDialog.showModal();
                        });
                    });
                    questionDialog.querySelectorAll('[data-close-question]').forEach((button) => {
                        button.addEventListener('click', () => questionDialog.close());
                    });
                }

                const gradeDialog = document.querySelector('[data-grade-dialog]');
                const gradeForm = gradeDialog?.querySelector('[data-grade-form]');
                if (gradeDialog && gradeForm) {
                    document.querySelectorAll('[data-open-grade]').forEach((button) => {
                        button.addEventListener('click', () => {
                            gradeForm.action = button.dataset.url;
                            gradeForm.elements.namedItem('nilai').value = button.dataset.nilai || '';
                            gradeForm.elements.namedItem('feedback_guru').value = button.dataset.feedback || '';
                            gradeDialog.showModal();
                        });
                    });
                    gradeDialog.querySelectorAll('[data-close-grade]').forEach((button) => {
                        button.addEventListener('click', () => gradeDialog.close());
                    });
                }
            })();
        </script>
    @endif
@endsection
