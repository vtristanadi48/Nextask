@extends('layouts.dashboard')

@section('title', $isClassDetail ? 'Detail Kelas - Nextask' : 'Administrasi - Nextask')

@section('content')
    @php
        $selectedStudentIds = collect(old('siswa_profile_ids', []))->map(fn ($id): string => (string) $id)->all();
        $selectedSubjectIds = collect(old(
            'mata_pelajaran_ids',
            $activeAssignments->pluck('mata_pelajaran_id')->all(),
        ))->map(fn ($id): string => (string) $id)->all();
    @endphp

    <section class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Administrasi</p>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex max-w-3xl flex-col gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $isClassDetail ? 'Detail Kelas' : 'Administrasi Kelas' }}</h1>
                    <p class="text-sm leading-relaxed text-slate-600 sm:text-base">
                        @if ($isClassDetail)
                            Lihat dan kelola siswa, wali kelas, serta mata pelajaran untuk kelas {{ $activeKelas->nama_kelas }}.
                        @else
                            Atur penempatan siswa serta mata pelajaran dan guru pengajar pada setiap kelas. Jurusan kelas dikelola melalui Master Data.
                        @endif
                    </p>
                </div>
                @if ($isClassDetail)
                    <a class="inline-flex w-fit items-center gap-2 rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                        href="{{ route('admin.administrasi', $backToListQuery) }}">
                        Kembali ke Daftar Kelas
                    </a>
                @else
                    <a class="inline-flex w-fit items-center gap-2 rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                        href="{{ route('admin.master-data', ['tab' => 'kelas']) }}">
                        Buka Master Data
                    </a>
                @endif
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

        @unless ($isClassDetail)
            <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="class-filter-title">
            <div class="flex flex-col gap-1">
                <h2 class="text-base font-bold text-slate-900" id="class-filter-title">Cari dan pilih kelas</h2>
                <p class="text-sm text-slate-500">Pilih kartu kelas untuk membuka halaman detailnya.</p>
            </div>
            <form class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(12rem,1fr)_12rem_minmax(14rem,1fr)_auto]" method="GET" action="{{ route('admin.administrasi') }}">
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Cari nama kelas
                    <input
                        class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Contoh: X RPL 1"
                    >
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Tingkat
                    <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-800 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="tingkat">
                        <option value="">Semua Tingkat</option>
                        @foreach (['X', 'XI', 'XII'] as $level)
                            <option value="{{ $level }}" @selected($tingkat === $level)>{{ $level }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Jurusan
                    <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-800 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="jurusan_id">
                        <option value="">Semua Jurusan</option>
                        @foreach ($jurusanOptions as $jurusanOption)
                            <option value="{{ $jurusanOption->getKey() }}" @selected((string) $jurusanId === (string) $jurusanOption->getKey())>
                                {{ $jurusanOption->nama_jurusan }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button class="self-end rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" type="submit">
                    Tampilkan
                </button>
            </form>
            </section>

            <section class="flex flex-col gap-4" aria-labelledby="class-list-title">
            <div class="flex items-end justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-lg font-bold text-slate-900" id="class-list-title">Daftar Kelas</h2>
                    <p class="text-sm text-slate-500">Pilih kartu untuk melihat detail kelas.</p>
                </div>
                <span class="text-sm text-slate-500">{{ $kelasCards->count() }} kelas</span>
            </div>
            @if ($kelasCards->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center">
                    <p class="font-semibold text-slate-800">{{ $hasClasses ? 'Kelas tidak ditemukan' : 'Belum ada kelas' }}</p>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $hasClasses ? 'Ubah kata pencarian atau filter jurusan dan tingkat.' : 'Tambahkan data kelas melalui Master Data terlebih dahulu.' }}
                    </p>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($kelasCards as $kelasCard)
                        <a
                            class="flex flex-col gap-4 rounded-2xl border-2 border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:bg-blue-50/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                            href="{{ route('admin.administrasi.kelas.show', ['kelas' => $kelasCard] + array_filter(['search' => $search, 'tingkat' => $tingkat, 'jurusan_id' => $jurusanId], fn ($value): bool => $value !== '')) }}"
                            aria-label="Lihat detail kelas {{ $kelasCard->nama_kelas }}"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex flex-col gap-1">
                                    <span class="text-lg font-bold text-slate-900">{{ $kelasCard->nama_kelas }}</span>
                                    <span class="w-fit rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">Tingkat {{ $kelasCard->tingkat }}</span>
                                </div>
                                <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">Lihat Detail</span>
                            </div>
                            <dl class="grid gap-2 text-sm">
                                <div class="flex justify-between gap-3">
                                    <dt class="text-slate-500">Jurusan</dt>
                                    <dd class="text-right font-medium text-slate-800">{{ $kelasCard->jurusan?->nama_jurusan ?? 'Jurusan belum diatur' }}</dd>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <dt class="text-slate-500">Wali Kelas</dt>
                                    <dd class="text-right font-medium text-slate-800">{{ $kelasCard->waliKelas?->user?->name ?? 'Belum diatur' }}</dd>
                                </div>
                            </dl>
                            <div class="flex gap-2 border-t border-slate-100 pt-3">
                                <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">{{ $kelasCard->siswa_profiles_count }} Siswa</span>
                                <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">{{ $kelasCard->guruKelasMapels->unique('mata_pelajaran_id')->count() }} Mapel</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
            </section>
        @endunless

        @if ($activeKelas)
            <div class="flex flex-col gap-5">
                <section class="flex flex-col gap-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="active-class-title">
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-semibold uppercase tracking-[0.14em] text-blue-700">Detail Kelas</p>
                        <h2 class="text-xl font-bold text-slate-900" id="active-class-title">{{ $activeKelas->nama_kelas }}</h2>
                        <p class="text-sm text-slate-500">
                            Tingkat {{ $activeKelas->tingkat }} · Jurusan: {{ $activeKelas->jurusan?->nama_jurusan ?? 'Belum diatur' }} · Wali kelas:
                            <span class="inline-flex rounded-md bg-blue-50 px-2 py-0.5 font-medium text-blue-700 dark:bg-blue-950 dark:text-blue-200">
                                {{ $activeKelas->waliKelas?->user?->name ?? 'Belum diatur' }}
                            </span>
                        </p>
                    </div>
                </section>
                <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="class-students-title">
                    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <h3 class="font-bold text-slate-900" id="class-students-title">Siswa di Kelas</h3>
                            <p class="text-sm text-slate-500">{{ $activeStudents->total() }} siswa ditempatkan</p>
                        </div>
                        <button
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                            type="button"
                            data-open-student-modal
                            @disabled($unassignedStudents->isEmpty())
                        >
                            <span aria-hidden="true">+</span> Tambah Siswa ke Kelas
                        </button>
                    </header>
                    @if ($activeStudents->isEmpty())
                        <p class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">Belum ada siswa yang ditempatkan di kelas ini.</p>
                    @else
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full min-w-[32rem] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3">Nama Siswa</th>
                                        <th class="px-3 py-3">NISN</th>
                                        <th class="px-3 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($activeStudents as $siswaProfile)
                                        <tr>
                                            <td class="px-3 py-3 font-medium text-slate-800">{{ $siswaProfile->user?->name ?? 'Akun siswa tidak tersedia' }}</td>
                                            <td class="px-3 py-3 text-slate-600">{{ $siswaProfile->nisn }}</td>
                                            <td class="px-3 py-3 text-right">
                                                <form method="POST" action="{{ route('admin.administrasi.siswa.remove', [$activeKelas, $siswaProfile]) }}" onsubmit="return confirm('Keluarkan siswa ini dari kelas? Akun siswa tidak akan dihapus.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50" type="submit">Keluarkan</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-slate-500">Menampilkan {{ $activeStudents->firstItem() }}–{{ $activeStudents->lastItem() }} dari {{ $activeStudents->total() }}</p>
                            {{ $activeStudents->onEachSide(1)->links() }}
                        </div>
                    @endif
                </section>

                <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="class-subjects-title">
                    <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <h3 class="font-bold text-slate-900" id="class-subjects-title">Informasi Pengajaran</h3>
                            <p class="text-sm text-slate-500">{{ $teacherAssignments->total() }} mata pelajaran dan guru ditampilkan</p>
                        </div>
                        <button
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-300"
                            type="button"
                            data-open-subject-modal
                            @disabled($subjectOptions->isEmpty())
                        >
                            <span aria-hidden="true">+</span> Atur Mata Pelajaran & Guru
                        </button>
                    </header>

                    @if ($teacherAssignments->isEmpty())
                        <p class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-slate-500">Belum ada mata pelajaran dan guru yang ditugaskan.</p>
                    @else
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full min-w-[24rem] text-left text-sm">
                                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-3 py-3">Mata Pelajaran</th>
                                        <th class="px-3 py-3">Guru Pengajar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($teacherAssignments as $assignment)
                                        <tr data-assigned-subject="{{ $assignment->mataPelajaran?->nama_mapel }}">
                                            <td class="px-3 py-3 font-medium text-slate-800">{{ $assignment->mataPelajaran?->nama_mapel ?? 'Mata pelajaran tidak tersedia' }}</td>
                                            <td class="px-3 py-3 text-slate-600">{{ $assignment->guruProfile?->user?->name ?? 'Guru belum tersedia' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-slate-500">Menampilkan {{ $teacherAssignments->firstItem() }}–{{ $teacherAssignments->lastItem() }} dari {{ $teacherAssignments->total() }}</p>
                            {{ $teacherAssignments->onEachSide(1)->links() }}
                        </div>
                    @endif
                </section>
            </div>
        @endif
    </section>

    @if ($activeKelas)
        <dialog class="m-auto w-[min(100%-2rem,42rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="assign-students-dialog" aria-labelledby="assign-students-title">
            <form class="flex max-h-[90vh] flex-col" method="POST" action="{{ route('admin.administrasi.siswa.assign', $activeKelas) }}">
                @csrf
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-1">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">{{ $activeKelas->nama_kelas }}</p>
                        <h2 class="text-lg font-bold text-slate-900" id="assign-students-title">Tambah Siswa ke Kelas</h2>
                    </div>
                    <button class="grid size-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100" type="button" data-close-dialog aria-label="Tutup">×</button>
                </header>
                <div class="flex flex-col gap-2 overflow-y-auto px-5 py-5 sm:px-6">
                    <p class="text-sm text-slate-500">Pilih satu atau beberapa siswa yang belum ditempatkan ke kelas.</p>
                    @foreach ($unassignedStudents as $siswaProfile)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm transition hover:border-blue-200 hover:bg-blue-50/50">
                            <input class="size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500" type="checkbox" name="siswa_profile_ids[]" value="{{ $siswaProfile->getKey() }}" @checked(in_array((string) $siswaProfile->getKey(), $selectedStudentIds, true))>
                            <span class="flex min-w-0 flex-col gap-1">
                                <span class="truncate font-semibold text-slate-800">{{ $siswaProfile->user?->name ?? 'Akun siswa tidak tersedia' }}</span>
                                <span class="text-xs text-slate-500">NISN {{ $siswaProfile->nisn }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" type="button" data-close-dialog>Batal</button>
                    <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Tambahkan Siswa</button>
                </footer>
            </form>
        </dialog>

        <dialog class="m-auto w-[min(100%-2rem,48rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="assign-subjects-dialog" aria-labelledby="assign-subjects-title">
            <form class="flex max-h-[90vh] flex-col" method="POST" action="{{ route('admin.administrasi.mapel.sync', $activeKelas) }}">
                @csrf
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-1">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">{{ $activeKelas->nama_kelas }}</p>
                        <h2 class="text-lg font-bold text-slate-900" id="assign-subjects-title">Atur Mata Pelajaran & Guru</h2>
                    </div>
                    <button class="grid size-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100" type="button" data-close-dialog aria-label="Tutup">×</button>
                </header>
                <div class="flex flex-col gap-3 overflow-y-auto px-5 py-5 sm:px-6">
                    <p class="text-sm text-slate-500">Pilih mata pelajaran yang ditugaskan, lalu pilih satu guru pengajarnya. Jika hanya ada satu guru, pilihannya otomatis digunakan.</p>
                    <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                        Cari mata pelajaran
                        <input
                            class="rounded-xl border border-slate-200 px-3.5 py-2.5 font-normal text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                            type="search"
                            placeholder="Contoh: Matematika"
                            autocomplete="off"
                            data-search-subject
                        >
                    </label>
                    <p class="hidden text-sm text-slate-500" data-subject-no-results>Mata pelajaran tidak ditemukan.</p>
                    @foreach ($subjectOptions as $subjectOption)
                        @php
                            $subject = $subjectOption['subject'];
                            $subjectId = (string) $subject->getKey();
                            $subjectIsSelected = in_array($subjectId, $selectedSubjectIds, true);
                            $selectedTeacherId = old('guru_profile_ids.'.$subjectId, $subjectOption['selected_teacher_id']);
                        @endphp
                        <section
                            class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-blue-200"
                            data-subject-row
                            data-subject-name="{{ strtolower($subject->nama_mapel) }}"
                            data-subject-code="{{ strtolower($subject->kode_mapel) }}"
                            aria-labelledby="subject-title-{{ $subject->getKey() }}"
                        >
                            <header class="flex items-start gap-3">
                                <input
                                    class="mt-1 size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500"
                                    type="checkbox"
                                    name="mata_pelajaran_ids[]"
                                    value="{{ $subject->getKey() }}"
                                    data-subject-toggle
                                    aria-label="Tugaskan {{ $subject->nama_mapel }}"
                                    @checked($subjectIsSelected)
                                    @disabled($subjectOption['teachers']->isEmpty())
                                >
                                <div class="flex flex-col gap-1">
                                    <h3 class="font-semibold text-slate-800" id="subject-title-{{ $subject->getKey() }}">{{ $subject->nama_mapel }}</h3>
                                    <p class="text-xs text-slate-500">{{ $subject->kode_mapel }}</p>
                                </div>
                            </header>
                            <div class="flex flex-col gap-2 pl-7" data-subject-teacher-picker @if (! $subjectIsSelected) hidden @endif>
                                <p class="text-sm font-medium text-slate-700" id="teacher-question-{{ $subject->getKey() }}">
                                    Pilih Guru Pengajar <span class="text-rose-600" aria-hidden="true">*</span>
                                </p>
                                <div class="grid gap-2 sm:grid-cols-2" role="radiogroup" aria-labelledby="teacher-question-{{ $subject->getKey() }}">
                                    @foreach ($subjectOption['teachers'] as $teacher)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-3 text-sm text-slate-700 transition hover:border-blue-300 hover:bg-blue-50/60 has-checked:border-blue-500 has-checked:bg-blue-50">
                                            <input
                                                class="size-4 shrink-0 border-slate-300 text-blue-700 focus:ring-blue-500"
                                                type="radio"
                                                name="guru_profile_ids[{{ $subject->getKey() }}]"
                                                value="{{ $teacher->getKey() }}"
                                                data-teacher-choice
                                                @checked((string) $selectedTeacherId === (string) $teacher->getKey())
                                                @required($subjectIsSelected)
                                            >
                                            <span class="font-medium">{{ $teacher->user?->name ?? 'Guru tidak tersedia' }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @if ($subjectOption['fallback'] && $subjectOption['teachers']->isNotEmpty())
                                    <p class="text-xs text-amber-700">Belum ada pengaturan mapel untuk guru; daftar guru umum ditampilkan.</p>
                                @endif
                                @error('guru_profile_ids.'.$subject->getKey())
                                    <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            @if ($subjectOption['teachers']->isEmpty())
                                <p class="pl-7 text-xs text-rose-600">Belum ada akun guru yang tersedia.</p>
                            @endif
                        </section>
                    @endforeach
                    @error('mata_pelajaran_ids')
                        <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                    @error('mata_pelajaran_ids.*')
                        <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50" type="button" data-close-dialog>Batal</button>
                    <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Penugasan</button>
                </footer>
            </form>
        </dialog>
        <div hidden>
            @error('siswa_profile_ids')
                <span data-open-student-dialog-on-error></span>
            @enderror
            @error('siswa_profile_ids.*')
                <span data-open-student-dialog-on-error></span>
            @enderror
            @error('mata_pelajaran_ids')
                <span data-open-subject-dialog-on-error></span>
            @enderror
            @error('mata_pelajaran_ids.*')
                <span data-open-subject-dialog-on-error></span>
            @enderror
            @error('guru_profile_ids.*')
                <span data-open-subject-dialog-on-error></span>
            @enderror
        </div>
    @endif

    <script>
        (() => {
            const studentDialog = document.querySelector('#assign-students-dialog');
            const subjectDialog = document.querySelector('#assign-subjects-dialog');

            document.querySelector('[data-open-student-modal]')?.addEventListener('click', () => studentDialog?.showModal());
            document.querySelector('[data-open-subject-modal]')?.addEventListener('click', () => subjectDialog?.showModal());

            const subjectSearch = document.querySelector('[data-search-subject]');

            subjectSearch?.addEventListener('input', () => {
                const keyword = subjectSearch.value.trim().toLowerCase();
                let visibleCount = 0;

                document.querySelectorAll('[data-subject-row]').forEach((row) => {
                    const name = row.dataset.subjectName ?? '';
                    const code = row.dataset.subjectCode ?? '';
                    const isVisible = keyword === '' || name.includes(keyword) || code.includes(keyword);
                    row.hidden = !isVisible;

                    if (isVisible) {
                        visibleCount++;
                    }
                });

                const noResults = document.querySelector('[data-subject-no-results]');
                if (noResults) {
                    noResults.hidden = keyword === '' || visibleCount > 0;
                }
            });

            document.querySelectorAll('[data-close-dialog]').forEach((button) => {
                button.addEventListener('click', () => button.closest('dialog')?.close());
            });

            document.querySelectorAll('[data-subject-toggle]').forEach((checkbox) => {
                const picker = checkbox.closest('[data-subject-row]')?.querySelector('[data-subject-teacher-picker]');
                const teacherChoices = picker?.querySelectorAll('[data-teacher-choice]') ?? [];
                const updatePicker = () => {
                    if (!picker) {
                        return;
                    }

                    picker.hidden = !checkbox.checked;
                    teacherChoices.forEach((choice) => {
                        choice.required = checkbox.checked;
                    });
                };

                checkbox.addEventListener('change', updatePicker);
                updatePicker();
            });

            document.querySelectorAll('dialog').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });

            if (document.querySelector('[data-open-student-dialog-on-error]')) {
                studentDialog?.showModal();
            }

            if (document.querySelector('[data-open-subject-dialog-on-error]')) {
                subjectDialog?.showModal();
            }
        })();
    </script>
@endsection
