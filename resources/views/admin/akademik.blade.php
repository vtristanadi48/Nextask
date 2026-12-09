@extends('layouts.dashboard')

@section('title', 'Manajemen Akademik - Nextask')

@section('content')
    @php
        $addFields = [
            'nama_tahun',
            'semester_1_tanggal_mulai',
            'semester_1_tanggal_selesai',
            'semester_2_tanggal_mulai',
            'semester_2_tanggal_selesai',
        ];
        $addFormHasErrors = $errors->hasAny($addFields);
        $dateFormHasErrors = $errors->hasAny(['tanggal_mulai', 'tanggal_selesai']);
        $semesterDateUrl = route('admin.akademik.semester.dates', ['semester' => '__SEMESTER__']);
    @endphp

    <section class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Akademik</p>
            <div class="mt-2 flex flex-col gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Manajemen Akademik</h1>
                <p class="max-w-3xl text-sm leading-relaxed text-slate-600 sm:text-base">
                    Kelola tahun pelajaran dan kalender semester agar periode akademik sekolah tetap teratur.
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

        <section class="overflow-hidden rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-700 to-blue-900 p-5 text-white shadow-sm sm:p-6" aria-labelledby="active-academic-period">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-col gap-2">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-100">Status akademik saat ini</p>
                    @if ($activeTahunAkademik && $activeSemester)
                        <h2 class="text-xl font-bold sm:text-2xl" id="active-academic-period">
                            Tahun Ajaran Aktif: {{ $activeTahunAkademik->nama_tahun }}
                            <span class="text-blue-200">•</span>
                            Semester {{ $activeSemester->nama === 'Ganjil' ? '1' : '2' }} ({{ $activeSemester->nama }})
                        </h2>
                        <p class="text-sm text-blue-100">
                            {{ $activeSemester->tanggal_mulai->format('d/m/Y') }} – {{ $activeSemester->tanggal_selesai->format('d/m/Y') }}
                        </p>
                    @elseif ($activeTahunAkademik)
                        <h2 class="text-xl font-bold sm:text-2xl" id="active-academic-period">
                            Tahun Ajaran Aktif: {{ $activeTahunAkademik->nama_tahun }}
                        </h2>
                        <p class="text-sm text-blue-100">Belum ada semester aktif pada tahun ajaran ini.</p>
                    @else
                        <h2 class="text-xl font-bold sm:text-2xl" id="active-academic-period">Belum ada periode akademik aktif</h2>
                        <p class="text-sm text-blue-100">Tahun akademik pertama akan aktif otomatis saat dibuat.</p>
                    @endif
                </div>

                @if ($activeSemester)
                    <div class="flex shrink-0 flex-col gap-1 rounded-xl border border-white/20 bg-white/10 px-4 py-3">
                        <span class="text-xs font-medium text-blue-100">Sisa menuju akhir semester</span>
                        <span class="text-2xl font-bold">{{ $activeSemester->sisa_hari }} hari</span>
                    </div>
                @endif
            </div>
        </section>

        <nav class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Menu akademik">
            <a
                class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === 'tahun-akademik' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                href="{{ route('admin.akademik', ['tab' => 'tahun-akademik']) }}"
                @if ($tab === 'tahun-akademik') aria-current="page" @endif
            >
                Tahun Akademik
            </a>
            <a
                class="inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === 'jadwal-pelajaran' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                href="{{ route('admin.akademik', ['tab' => 'jadwal-pelajaran']) }}"
                @if ($tab === 'jadwal-pelajaran') aria-current="page" @endif
            >
                Jadwal Pelajaran
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Segera</span>
            </a>
        </nav>

        @if ($tab === 'jadwal-pelajaran')
            <section class="flex min-h-64 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm">
                <span class="grid size-12 place-items-center rounded-2xl bg-blue-50 text-blue-700" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3.5" y="5" width="17" height="15.5" rx="2"/>
                        <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3M8 16h3M14 13h2.5"/>
                    </svg>
                </span>
                <h2 class="text-lg font-bold text-slate-900">Jadwal Pelajaran Segera Hadir</h2>
                <p class="max-w-xl text-sm leading-relaxed text-slate-600">
                    Modul penyusunan jadwal pelajaran per kelas dan hari sedang disiapkan.
                </p>
            </section>
        @else
            <section class="flex flex-col gap-4" aria-labelledby="academic-years-heading">
                <header class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-lg font-bold text-slate-900" id="academic-years-heading">Daftar Tahun Ajaran</h2>
                        <p class="text-sm text-slate-500">Atur kalender dan status aktif untuk setiap semester.</p>
                    </div>
                    <button
                        class="inline-flex w-fit items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                        type="button"
                        data-open-add-academic
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        Tambah Tahun Akademik
                    </button>
                </header>

                @forelse ($tahunAkademiks as $tahunAkademik)
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <header class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="flex flex-wrap items-center gap-3">
                                <h3 class="text-lg font-bold text-slate-900">Tahun Pelajaran {{ $tahunAkademik->nama_tahun }}</h3>
                                @if ($tahunAkademik->is_active)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">Aktif</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:bg-slate-700 dark:text-slate-200">Nonaktif / Menunggu</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('admin.akademik.destroy', $tahunAkademik) }}" data-confirm="Yakin ingin menghapus tahun akademik {{ $tahunAkademik->nama_tahun }}?">
                                @csrf
                                @method('DELETE')
                                <button class="inline-flex items-center gap-2 rounded-xl border border-rose-200 px-3.5 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600" type="submit">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 13h11l1-13M9 7V4h6v3"/>
                                    </svg>
                                    Hapus
                                </button>
                            </form>
                        </header>

                        <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5 lg:p-6">
                            @foreach ($tahunAkademik->semesters->sortBy('tanggal_mulai') as $semester)
                                @php
                                    $semesterNumber = $semester->nama === 'Ganjil' ? '1' : '2';
                                    $needsActivationConfirmation = $activeSemester && ! $semester->is_active;
                                @endphp
                                <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5" aria-labelledby="semester-{{ $semester->getKey() }}-title">
                                    <header class="flex items-start justify-between gap-3">
                                        <div class="flex flex-col gap-1">
                                            <h4 class="font-bold text-slate-900" id="semester-{{ $semester->getKey() }}-title">
                                                Semester {{ $semesterNumber }} <span class="font-medium text-slate-500">({{ $semester->nama }})</span>
                                            </h4>
                                            <p class="text-xs text-slate-500">Tahun {{ $tahunAkademik->nama_tahun }}</p>
                                        </div>
                                        @if ($semester->is_active)
                                            <span class="shrink-0 rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold text-blue-800 dark:bg-blue-950 dark:text-blue-200">Aktif</span>
                                        @else
                                            <span class="shrink-0 rounded-full bg-slate-200 px-2.5 py-1 text-[11px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-200">Tidak Aktif</span>
                                        @endif
                                    </header>

                                    <div class="flex flex-col gap-1.5">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Periode</p>
                                        <p class="text-sm font-semibold text-slate-800">
                                            {{ $semester->tanggal_mulai->format('d/m/Y') }} – {{ $semester->tanggal_selesai->format('d/m/Y') }}
                                        </p>
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <div class="flex items-center justify-between gap-3 text-xs">
                                            <span class="font-semibold text-slate-600">Progress durasi</span>
                                            <span class="font-bold text-blue-700">{{ $semester->persentase_progress }}%</span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Progress Semester {{ $semesterNumber }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $semester->persentase_progress }}">
                                            <div class="h-full rounded-full bg-blue-600 transition-all" style="width: {{ $semester->persentase_progress }}%"></div>
                                        </div>
                                        <div class="flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs text-slate-500">
                                            <span>Berjalan {{ $semester->hari_berjalan }} dari {{ $semester->total_hari }} hari</span>
                                            <span>Sisa {{ $semester->sisa_hari }} hari</span>
                                        </div>
                                    </div>

                                    <p class="rounded-lg bg-white px-3 py-2 text-xs font-semibold text-slate-600">
                                        {{ $semester->status_waktu }}
                                    </p>

                                    <footer class="mt-auto flex flex-col gap-2 border-t border-slate-200 pt-4 sm:flex-row">
                                        <button
                                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                            type="button"
                                            data-edit-semester
                                            data-semester-id="{{ $semester->getKey() }}"
                                            data-semester-name="Semester {{ $semesterNumber }} ({{ $semester->nama }})"
                                            data-start-date="{{ $semester->tanggal_mulai->format('Y-m-d') }}"
                                            data-end-date="{{ $semester->tanggal_selesai->format('Y-m-d') }}"
                                        >
                                            Atur Tanggal
                                        </button>
                                        @unless ($semester->is_active)
                                            <form class="flex-1" method="POST" action="{{ route('admin.akademik.semester.activate', $semester) }}" @if ($needsActivationConfirmation) data-confirm="Semester aktif saat ini akan diganti. Lanjutkan aktivasi semester ini?" @endif>
                                                @csrf
                                                <button class="inline-flex w-full items-center justify-center rounded-xl bg-blue-700 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" type="submit">
                                                    Aktifkan Semester Ini
                                                </button>
                                            </form>
                                        @endunless
                                    </footer>
                                </section>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                        <h3 class="font-semibold text-slate-800">Belum ada tahun akademik</h3>
                        <p class="mt-1 text-sm text-slate-500">Tambahkan tahun akademik untuk mulai mengatur kalender semester.</p>
                    </div>
                @endforelse
            </section>
        @endif
    </section>

    <dialog class="m-auto w-[min(100%-2rem,42rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="add-academic-dialog" aria-labelledby="add-academic-title">
        <form class="flex max-h-[90vh] flex-col" method="POST" action="{{ route('admin.akademik.store') }}">
            @csrf
            <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-1">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Tahun Akademik</p>
                    <h2 class="text-lg font-bold text-slate-900" id="add-academic-title">Tambah Tahun Akademik</h2>
                </div>
                <button class="grid size-9 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" type="button" data-close-academic-dialog aria-label="Tutup">×</button>
            </header>

            <div class="flex flex-col gap-4 overflow-y-auto px-5 py-5 sm:px-6">
                @if ($activeTahunAkademik)
                    <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-800">
                        Tahun {{ $activeTahunAkademik->nama_tahun }} masih aktif. Tahun akademik baru beserta kedua semesternya akan dibuat nonaktif dan dapat diaktifkan secara manual nanti.
                    </p>
                @else
                    <p class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm leading-relaxed text-blue-800">
                        Belum ada tahun akademik aktif. Tahun ini dan Semester 1 (Ganjil) akan otomatis diaktifkan setelah dibuat.
                    </p>
                @endif

                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Nama Tahun Akademik
                    <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="text" name="nama_tahun" value="{{ old('nama_tahun') }}" placeholder="2027/2028" maxlength="9" required>
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <fieldset class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4">
                        <legend class="px-1 text-sm font-bold text-slate-800">Semester 1 · Ganjil</legend>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-slate-600">
                            Tanggal Mulai
                            <input class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="date" name="semester_1_tanggal_mulai" value="{{ old('semester_1_tanggal_mulai') }}" required>
                        </label>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-slate-600">
                            Tanggal Selesai
                            <input class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="date" name="semester_1_tanggal_selesai" value="{{ old('semester_1_tanggal_selesai') }}" required>
                        </label>
                    </fieldset>
                    <fieldset class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4">
                        <legend class="px-1 text-sm font-bold text-slate-800">Semester 2 · Genap</legend>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-slate-600">
                            Tanggal Mulai
                            <input class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="date" name="semester_2_tanggal_mulai" value="{{ old('semester_2_tanggal_mulai') }}" required>
                        </label>
                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-slate-600">
                            Tanggal Selesai
                            <input class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="date" name="semester_2_tanggal_selesai" value="{{ old('semester_2_tanggal_selesai') }}" required>
                        </label>
                    </fieldset>
                </div>
            </div>

            <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" type="button" data-close-academic-dialog>Batal</button>
                <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" type="submit">Simpan Tahun Akademik</button>
            </footer>
        </form>
    </dialog>

    <dialog class="m-auto w-[min(100%-2rem,34rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="semester-date-dialog" aria-labelledby="semester-date-title">
        <form class="flex max-h-[90vh] flex-col" method="POST" action="{{ $semesterDateUrl }}" data-semester-date-form data-update-url="{{ $semesterDateUrl }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="semester_id" value="{{ old('semester_id') }}" data-semester-id-input>
            <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-1">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Kalender Semester</p>
                    <h2 class="text-lg font-bold text-slate-900" id="semester-date-title">Atur Tanggal Semester</h2>
                </div>
                <button class="grid size-9 place-items-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" type="button" data-close-academic-dialog aria-label="Tutup">×</button>
            </header>

            <div class="flex flex-col gap-4 px-5 py-5 sm:px-6">
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Tanggal Mulai
                    <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required data-semester-start-input>
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                    Tanggal Selesai
                    <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai') }}" required data-semester-end-input>
                </label>
            </div>

            <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" type="button" data-close-academic-dialog>Batal</button>
                <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" type="submit">Simpan Tanggal</button>
            </footer>
        </form>
    </dialog>

    <script>
        (() => {
            const addDialog = document.querySelector('#add-academic-dialog');
            const dateDialog = document.querySelector('#semester-date-dialog');
            const dateForm = document.querySelector('[data-semester-date-form]');
            const startDateInput = document.querySelector('[data-semester-start-input]');
            const endDateInput = document.querySelector('[data-semester-end-input]');
            const semesterIdInput = document.querySelector('[data-semester-id-input]');
            const dateFormUpdateUrl = dateForm?.dataset.updateUrl ?? '';

            document.querySelector('[data-open-add-academic]')?.addEventListener('click', () => addDialog?.showModal());

            document.querySelectorAll('[data-edit-semester]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!dateForm || !dateDialog || !startDateInput || !endDateInput || !semesterIdInput) {
                        return;
                    }

                    const semesterId = button.dataset.semesterId ?? '';
                    dateForm.action = dateFormUpdateUrl.replace('__SEMESTER__', semesterId);
                    semesterIdInput.value = semesterId;
                    startDateInput.value = button.dataset.startDate ?? '';
                    endDateInput.value = button.dataset.endDate ?? '';
                    dateDialog.querySelector('#semester-date-title').textContent = `Atur Tanggal ${button.dataset.semesterName ?? 'Semester'}`;
                    dateDialog.showModal();
                });
            });

            document.querySelectorAll('[data-close-academic-dialog]').forEach((button) => {
                button.addEventListener('click', () => button.closest('dialog')?.close());
            });

            document.querySelectorAll('dialog').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });

            document.querySelectorAll('form[data-confirm]').forEach((form) => {
                form.addEventListener('submit', (event) => {
                    const message = form.dataset.confirm;

                    if (message && !window.confirm(message)) {
                        event.preventDefault();
                    }
                });
            });

            if ({{ Js::from($addFormHasErrors) }}) {
                addDialog?.showModal();
            }

            if ({{ Js::from($dateFormHasErrors) }}) {
                const failedSemesterId = {{ Js::from((string) old('semester_id', '')) }};
                const failedButton = [...document.querySelectorAll('[data-edit-semester]')]
                    .find((button) => button.dataset.semesterId === failedSemesterId);

                if (failedButton) {
                    failedButton.click();
                    startDateInput.value = {{ Js::from(old('tanggal_mulai', '')) }};
                    endDateInput.value = {{ Js::from(old('tanggal_selesai', '')) }};
                }
            }
        })();
    </script>
@endsection
