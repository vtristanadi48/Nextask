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
        $scheduleSettingsHasErrors = $errors->hasAny([
            'jam_mulai',
            'durasi_menit',
            'durasi_per_sesi',
            'jumlah_sesi',
            'sesi_terakhir_per_hari',
            'hari_aktif',
            'apply_to_all',
        ]) || collect($errors->keys())->contains(fn (string $key): bool => str_starts_with($key, 'durasi_per_sesi.')
            || str_starts_with($key, 'sesi_terakhir_per_hari.'));
        $semesterDateUrl = route('admin.akademik.semester.dates', ['semester' => '__SEMESTER__']);
        $paletteColors = [
            'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-700 dark:bg-blue-950 dark:text-blue-200',
            'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200',
            'border-violet-200 bg-violet-50 text-violet-800 dark:border-violet-700 dark:bg-violet-950 dark:text-violet-200',
            'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200',
            'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-700 dark:bg-rose-950 dark:text-rose-200',
            'border-teal-200 bg-teal-50 text-teal-800 dark:border-teal-700 dark:bg-teal-950 dark:text-teal-200',
        ];
        $selectedScheduleDays = old('hari_aktif', $scheduleSettings->hari_aktif);
        $selectedMaximumSessions = (int) old('jumlah_sesi', $scheduleSettings->jumlah_sesi);
        $daySessionLimits = collect($scheduleSettings->hari_aktif)
            ->mapWithKeys(fn (string $hari): array => [$hari => $scheduleSettings->sesiTerakhirUntukHari($hari)])
            ->all();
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
            </a>
        </nav>

        @if ($tab === 'jadwal-pelajaran')
            <section class="flex flex-col gap-5">
                @if ($selectedKelas)
                    <section class="flex flex-col gap-4 rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5">
                        <nav class="flex min-w-0 items-center gap-2" aria-label="Navigasi kelas" data-class-tab-navigation>
                            @if ($kelasOptions->count() > 1)
                                <button class="grid size-9 shrink-0 place-items-center rounded-lg border border-blue-200 bg-white text-lg font-bold text-blue-700 transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-40" type="button" aria-label="Gulir tab kelas ke kiri" data-class-tab-scroll="-1">‹</button>
                            @endif
                            <div class="class-tabs-scrollbar-hidden flex min-w-0 flex-1 items-end gap-1 overflow-x-auto border-b border-blue-200 scroll-smooth whitespace-nowrap" data-class-tabs>
                                @foreach ($kelasOptions as $kelasOption)
                                    <a class="{{ $selectedKelas->is($kelasOption) ? 'border-blue-700 bg-white text-blue-700' : 'border-transparent text-slate-500 hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700' }} shrink-0 rounded-t-lg border-x border-t border-b-2 px-4 py-2.5 text-sm font-semibold transition"
                                        href="{{ route('admin.akademik', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $kelasOption->getKey()]) }}"
                                        @if ($selectedKelas->is($kelasOption)) aria-current="page" @endif
                                        data-class-tab
                                    >{{ $kelasOption->nama_kelas }}</a>
                                @endforeach
                            </div>
                            @if ($kelasOptions->count() > 1)
                                <button class="grid size-9 shrink-0 place-items-center rounded-lg border border-blue-200 bg-white text-lg font-bold text-blue-700 transition hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-40" type="button" aria-label="Gulir tab kelas ke kanan" data-class-tab-scroll="1">›</button>
                            @endif
                        </nav>

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-col gap-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Jadwal kelas</p>
                            <h2 class="text-xl font-bold text-slate-900">{{ $selectedKelas->nama_kelas }}</h2>
                            <p class="text-sm text-slate-600">
                                {{ $selectedKelas->jurusan?->nama_jurusan ?? 'Jurusan belum diatur' }}
                                <span class="mx-1 text-slate-300">•</span>
                                Wali kelas: {{ $selectedKelas->waliKelas?->user?->name ?? 'Belum diatur' }}
                                @if ($activeTahunAkademik && $activeSemester)
                                    <span class="mx-1 text-slate-300">•</span>
                                    {{ $activeTahunAkademik->nama_tahun }} · {{ $activeSemester->nama }}
                                @endif
                            </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button class="rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-50" type="button" data-open-schedule-settings>Pengaturan Jam &amp; Hari</button>
                                <a class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" href="{{ route('admin.akademik.jadwal.print', $selectedKelas) }}" target="_blank" rel="noopener">Cetak / PDF</a>
                            </div>
                        </div>
                    </section>

                    <div class="grid items-start gap-5 xl:grid-cols-[minmax(16rem,0.75fr)_minmax(0,2fr)]">
                        <aside class="flex max-h-[calc(100vh-2rem)] min-h-0 flex-col gap-3 self-start rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 xl:sticky xl:top-4" aria-labelledby="schedule-palette-heading">
                            <div class="shrink-0">
                                <h3 class="font-bold text-slate-900 dark:text-slate-100" id="schedule-palette-heading">Palet Jadwal</h3>
                                <div class="mt-3 grid grid-cols-2 gap-2" role="group" aria-label="Kategori palet jadwal">
                                    <button class="rounded-lg border border-blue-600 bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition" type="button" data-palette-category="mapel" aria-pressed="true">Mata Pelajaran</button>
                                    <button class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50" type="button" data-palette-category="activity" aria-pressed="false">Kegiatan Lain</button>
                                </div>
                            </div>
                            <div class="flex min-h-0 flex-col gap-3 overflow-y-auto overscroll-contain pr-1" data-palette-scroll-area>
                                @if ($paletteAssignments === [])
                                    <div class="shrink-0 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 dark:border-slate-600 dark:bg-slate-800">
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Belum ada mapel dan guru untuk kelas ini.</p>
                                        <p class="mt-1 text-xs leading-relaxed text-slate-500">Mapel yang ditugaskan di Administrasi Kelas akan muncul di sini.</p>
                                        <a class="mt-3 inline-flex rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-800" href="{{ route('admin.administrasi.kelas.show', $selectedKelas) }}">Buka Administrasi Kelas</a>
                                    </div>
                                @endif
                                @foreach ($paletteItems as $item)
                                    <button
                                        class="flex shrink-0 cursor-grab flex-col gap-1 rounded-xl border p-3 text-left transition hover:shadow-sm active:cursor-grabbing {{ $paletteColors[$item['warna']] }}"
                                        type="button"
                                        draggable="true"
                                        data-palette-item
                                        data-palette-kind="{{ str_starts_with($item['id'], 'mapel:') ? 'mapel' : 'activity' }}"
                                        data-item-id="{{ $item['id'] }}"
                                        data-color="{{ $item['warna'] }}"
                                        @if (str_starts_with($item['id'], 'activity:')) hidden @endif
                                    >
                                        <span class="text-sm font-bold">{{ $item['nama'] }}</span>
                                        <span class="text-xs opacity-80">{{ $item['keterangan'] }}</span>
                                        <span class="mt-1 text-[11px] font-semibold"><span data-item-count>{{ $item['jam_terpasang'] }}</span> sesi terpasang</span>
                                    </button>
                                @endforeach
                            </div>
                        </aside>

                        <section class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900" aria-labelledby="schedule-grid-heading">
                            <header class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 class="font-bold text-slate-900 dark:text-slate-100" id="schedule-grid-heading">Jadwal Mingguan</h3>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">Gunakan “Jeda semua hari” untuk mengisi kolom istirahat sekaligus. Klik rentang jam di header untuk mengatur durasi khusus.</p>
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    <form method="POST" action="{{ route('admin.akademik.jadwal.reset') }}" data-confirm="Reset seluruh jadwal yang sudah tersimpan untuk kelas {{ $selectedKelas->nama_kelas }}? Tindakan ini tidak dapat dibatalkan.">
                                        @csrf
                                        <input type="hidden" name="kelas_id" value="{{ $selectedKelas->getKey() }}">
                                        <button class="rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:border-rose-300 hover:bg-rose-50" type="submit">Reset Jadwal</button>
                                    </form>
                                    <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" type="submit" form="schedule-grid-form">Simpan Jadwal</button>
                                </div>
                            </header>
                            <form id="schedule-grid-form" method="POST" action="{{ route('admin.akademik.jadwal.store') }}" data-schedule-form>
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="kelas_id" value="{{ $selectedKelas->getKey() }}">
                                <input type="hidden" name="entries_json" value="" data-schedule-entries>
                                <input type="hidden" name="durasi_per_sesi_json" value="" data-schedule-durations>
                                <div class="overflow-x-auto p-4">
                                    <table class="w-full min-w-[900px] border-separate border-spacing-1 text-left text-xs" data-schedule-grid>
                                        <thead>
                                            <tr>
                                                <th class="rounded-lg bg-slate-100 px-3 py-3 font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200" data-fixed-schedule-column>Hari</th>
                                                @foreach ($scheduleTimeRanges as $sesi => $range)
                                                    <th class="min-w-24 rounded-lg bg-blue-50 p-0 text-center text-blue-800 transition dark:bg-blue-950 dark:text-blue-200" draggable="true" data-session-header data-session="{{ $sesi }}" title="Klik untuk mengubah durasi. Seret untuk memindahkan kolom.">
                                                        <button class="flex w-full cursor-grab flex-col items-center gap-1 px-2 py-3 active:cursor-grabbing" type="button" data-edit-session-duration aria-label="Ubah durasi kolom jam ke-{{ $sesi }}">
                                                            <span class="block font-bold" data-session-number>Jam ke-{{ $sesi }}</span>
                                                            <span class="block whitespace-nowrap text-[10px] font-medium text-slate-500" data-session-range>{{ $range['mulai'] }} - {{ $range['selesai'] }} · {{ $range['durasi'] }} menit</span>
                                                        </button>
                                                        <button class="mb-2 rounded-md border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200 dark:hover:bg-amber-900" type="button" data-apply-break-column="{{ $sesi }}" aria-label="Isi kolom ke-{{ $sesi }} dengan istirahat untuk semua hari aktif">Jeda semua hari</button>
                                                    </th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($scheduleSettings->hari_aktif as $hari)
                                                <tr>
                                                    <th class="rounded-lg bg-slate-100 px-3 py-2 font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200" data-fixed-schedule-column>
                                                        <span class="block">{{ $hari }}</span>
                                                        <span class="mt-1 block whitespace-nowrap text-[10px] font-medium text-slate-500" data-day-dismissal="{{ $hari }}" data-last-session="{{ $scheduleSettings->sesiTerakhirUntukHari($hari) }}">Pulang {{ $scheduleTimeRanges[$scheduleSettings->sesiTerakhirUntukHari($hari)]['selesai'] }}</span>
                                                    </th>
                                                    @foreach ($scheduleTimeRanges as $sesi => $range)
                                                        @php
                                                            $slotAvailable = $sesi <= $scheduleSettings->sesiTerakhirUntukHari($hari);
                                                            $slot = $slotAvailable ? ($scheduleGrid[$hari][$sesi] ?? null) : null;
                                                            $slotColor = $slot['warna'] ?? 0;
                                                        @endphp
                                                        <td class="min-w-24 rounded-lg bg-slate-50 p-1 align-top dark:bg-slate-800/60" data-schedule-column data-session="{{ $sesi }}">
                                                            <div class="relative min-h-24" data-schedule-cell data-day="{{ $hari }}" data-day-session-limit="{{ $scheduleSettings->sesiTerakhirUntukHari($hari) }}" data-session="{{ $sesi }}" data-item-id="{{ $slot['item_id'] ?? '' }}" data-legacy-schedule-item="{{ ($slot['legacy'] ?? false) ? 'true' : 'false' }}" draggable="{{ $slot && $slot['item_id'] && ! ($slot['legacy'] ?? false) ? 'true' : 'false' }}">
                                                                <button class="flex min-h-24 w-full flex-col {{ $slot ? 'items-start text-left' : 'items-center text-center' }} justify-center gap-1 rounded-lg border p-2 transition {{ $slot ? 'border-solid '.$paletteColors[$slotColor] : ($slotAvailable ? 'border-dashed border-slate-300 bg-white text-slate-400 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-400 dark:hover:border-blue-500 dark:hover:bg-blue-950 dark:hover:text-blue-200' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500') }}" type="button" data-open-slot data-day="{{ $hari }}" data-session="{{ $sesi }}" @disabled(! $slotAvailable)>
                                                                    <span data-slot-content class="{{ $slot ? 'w-full rounded-md border p-1.5 '.$paletteColors[$slotColor] : 'w-full text-center text-[11px] text-slate-400' }}">
                                                                        @if ($slot)
                                                                            <span class="block text-xs font-bold leading-tight" data-slot-subject>{{ $slot['nama'] }}</span>
                                                                        @elseif ($slotAvailable)
                                                                            <span data-slot-empty class="text-[11px]">+ Pilih isi slot</span>
                                                                        @else
                                                                            <span class="text-[11px]">Di luar jadwal</span>
                                                                        @endif
                                                                    </span>
                                                                </button>
                                                                <button class="absolute right-1 top-1 z-10 grid size-6 place-items-center rounded-full bg-white/90 text-sm font-bold text-slate-500 shadow-sm hover:bg-rose-100 hover:text-rose-700 dark:bg-slate-800/90 dark:text-slate-300" type="button" data-clear-slot aria-label="Kosongkan {{ $hari }}, jam ke-{{ $sesi }}" @if (! $slot) hidden @endif>×</button>
                                                            </div>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </form>
                        </section>
                    </div>

                    <dialog class="m-auto w-[min(100%-2rem,36rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="schedule-settings-dialog" aria-labelledby="schedule-settings-title">
                        <form class="flex max-h-[90vh] flex-col" method="POST" action="{{ route('admin.akademik.jadwal.settings', ['tab' => 'jadwal-pelajaran', 'kelas_id' => $selectedKelas->getKey()]) }}">
                            @csrf
                            <input type="hidden" name="kelas_id" value="{{ $selectedKelas->getKey() }}">
                            <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Pengaturan kelas</p>
                                    <h3 class="mt-1 text-lg font-bold text-slate-900" id="schedule-settings-title">Jam &amp; Hari Aktif</h3>
                                </div>
                                <button class="grid size-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100" type="button" data-close-schedule-dialog aria-label="Tutup">×</button>
                            </header>
                            <div class="flex flex-col gap-4 overflow-y-auto p-5">
                                <p class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-800 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200">
                                    Pengaturan waktu dapat diterapkan ke semua kelas tanpa menyalin atau menghapus mata pelajaran dan kegiatan pada jadwal.
                                </p>
                                @error('apply_to_all')<p class="text-xs font-medium text-rose-700">{{ $message }}</p>@enderror
                                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                                    Jam Mulai Pelajaran Pertama
                                    <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal text-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" type="time" name="jam_mulai" value="{{ old('jam_mulai', substr($scheduleSettings->jam_mulai, 0, 5)) }}" required>
                                    <span class="text-xs font-normal text-slate-500 dark:text-slate-400">Sesuaikan dengan kelas, misalnya 07:10.</span>
                                    @error('jam_mulai')<span class="text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                </label>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                                        Durasi Default per Sesi (menit)
                                        <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal text-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" type="number" name="durasi_menit" min="1" max="180" value="{{ old('durasi_menit', $scheduleSettings->durasi_menit) }}" required>
                                        @error('durasi_menit')<span class="text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                    </label>
                                    <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                                        Maksimum Kolom per Hari
                                        <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal text-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" type="number" name="jumlah_sesi" min="1" max="16" value="{{ old('jumlah_sesi', $scheduleSettings->jumlah_sesi) }}" required data-maximum-sessions>
                                        @error('jumlah_sesi')<span class="text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                    </label>
                                </div>
                                <fieldset>
                                    <legend class="text-sm font-semibold text-slate-700">Sesi terakhir per hari</legend>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Tentukan kolom terakhir untuk setiap hari. Kolom setelahnya tidak dapat diisi dan waktu pulang mengikuti akhir sesi tersebut.</p>
                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                        @foreach ($scheduleDays as $hari)
                                            <label class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:text-slate-200" data-day-session-setting="{{ $hari }}" @if (! in_array($hari, $selectedScheduleDays, true)) hidden @endif>
                                                <span>{{ $hari }}</span>
                                                <select class="rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" name="sesi_terakhir_per_hari[{{ $hari }}]" data-day-last-session="{{ $hari }}">
                                                    @for ($sesi = 1; $sesi <= 16; $sesi++)
                                                        <option value="{{ $sesi }}" @selected((int) old('sesi_terakhir_per_hari.'.$hari, $scheduleSettings->sesiTerakhirUntukHari($hari)) === $sesi) @disabled($sesi > $selectedMaximumSessions)>Sesi {{ $sesi }}</option>
                                                    @endfor
                                                </select>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('sesi_terakhir_per_hari')<span class="mt-2 block text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                    @foreach ($scheduleDays as $hari)
                                        @error('sesi_terakhir_per_hari.'.$hari)<span class="mt-2 block text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                    @endforeach
                                </fieldset>
                                <fieldset>
                                    <legend class="text-sm font-semibold text-slate-700">Durasi khusus</legend>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">Klik header kolom jam pada tabel untuk mengatur durasi kolom tersebut. Durasi mengikuti kolom saat kolom dipindahkan, dan berlaku untuk semua hari.</p>
                                </fieldset>
                                <fieldset>
                                    <legend class="mb-2 text-sm font-semibold text-slate-700">Hari Aktif</legend>
                                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                        @foreach ($scheduleDays as $hari)
                                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700 dark:border-slate-700 dark:text-slate-200">
                                                <input class="rounded border-slate-300 text-blue-700 focus:ring-blue-500" type="checkbox" name="hari_aktif[]" value="{{ $hari }}" @checked(in_array($hari, $selectedScheduleDays, true))>
                                                {{ $hari }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('hari_aktif')<span class="mt-2 block text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                    @error('hari_aktif.*')<span class="mt-2 block text-xs font-medium text-rose-700">{{ $message }}</span>@enderror
                                </fieldset>
                            </div>
                            <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                                <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700" type="button" data-close-schedule-dialog>Batal</button>
                                <div class="flex flex-col-reverse gap-2 sm:flex-row">
                                    <button class="rounded-xl border border-blue-200 bg-white px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-800 dark:bg-slate-900 dark:text-blue-200 dark:hover:bg-blue-950" type="submit" name="apply_to_all" value="1" data-apply-time-settings-to-all>Terapkan ke Semua Kelas</button>
                                    <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Pengaturan</button>
                                </div>
                            </footer>
                        </form>
                    </dialog>

                    <dialog class="m-auto w-[min(100%-2rem,26rem)] rounded-2xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40 dark:bg-slate-900" id="session-duration-dialog" aria-labelledby="session-duration-title">
                        <form method="dialog" class="flex flex-col gap-4 p-5">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Pengaturan kolom</p>
                                <h3 class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100" id="session-duration-title" data-session-duration-title>Atur durasi sesi</h3>
                            </div>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                                Durasi sesi (menit)
                                <input class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal text-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" type="number" min="1" max="180" required data-session-duration-value>
                            </label>
                            <p class="text-xs leading-relaxed text-slate-500">Durasi berlaku untuk kolom ini di semua hari. Simpan perubahan lewat tombol “Simpan Jadwal”.</p>
                            <div class="flex flex-wrap justify-between gap-2">
                                <button class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" type="button" data-reset-session-duration>Kembali ke default</button>
                                <div class="flex gap-2">
                                    <button class="rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" value="cancel">Batal</button>
                                    <button class="rounded-xl bg-blue-700 px-4 py-2 text-sm font-semibold text-white" value="apply" data-apply-session-duration>Terapkan</button>
                                </div>
                            </div>
                        </form>
                    </dialog>

                    <dialog class="m-auto w-[min(100%-2rem,28rem)] rounded-2xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40 dark:bg-slate-900" id="schedule-assignment-dialog" aria-labelledby="schedule-assignment-title">
                        <form method="dialog" class="flex flex-col gap-4 p-5">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">Isi slot jadwal</p>
                                <h3 class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100" id="schedule-assignment-title">Pilih Isi Slot</h3>
                            </div>
                            <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700">
                                Mata pelajaran atau kegiatan
                                <select class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-normal text-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" data-schedule-item-select>
                                    <option value="">Pilih isi slot</option>
                                    @foreach ($paletteItems as $item)
                                        <option value="{{ $item['id'] }}">{{ $item['nama'] }}</option>
                                    @endforeach
                                    @foreach ($legacyScheduleItems as $item)
                                        <option value="{{ $item['id'] }}" disabled>{{ $item['nama'] }} (penugasan lama)</option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="flex justify-end gap-2">
                                <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" value="cancel">Batal</button>
                                <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white" value="assign" data-assign-slot>Simpan Slot</button>
                            </div>
                        </form>
                    </dialog>
                @else
                    <section class="flex min-h-56 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                        <h3 class="text-lg font-bold text-slate-900">Belum ada data kelas</h3>
                        <p class="max-w-xl text-sm text-slate-500">Tambahkan kelas melalui Master Data, lalu atur penugasan guru dan mata pelajaran di Administrasi.</p>
                        <a class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" href="{{ route('admin.master-data', ['tab' => 'kelas']) }}">Buka Master Data Kelas</a>
                    </section>
                @endif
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

    @if ($tab === 'jadwal-pelajaran' && $selectedKelas)
        <script>
            (() => {
                const classTabs = document.querySelector('[data-class-tabs]');

                if (classTabs) {
                    const classTabNavigation = classTabs.closest('[data-class-tab-navigation]');
                    const scrollButtons = classTabNavigation?.querySelectorAll('[data-class-tab-scroll]') ?? [];
                    const activeTab = classTabs.querySelector('[aria-current="page"]');

                    if (activeTab) {
                        const activeTabLeft = activeTab.getBoundingClientRect().left
                            - classTabs.getBoundingClientRect().left
                            + classTabs.scrollLeft;
                        const activeTabRight = activeTabLeft + activeTab.offsetWidth;

                        if (activeTabLeft < classTabs.scrollLeft) {
                            classTabs.scrollLeft = activeTabLeft;
                        } else if (activeTabRight > classTabs.scrollLeft + classTabs.clientWidth) {
                            classTabs.scrollLeft = activeTabRight - classTabs.clientWidth;
                        }
                    }

                    const updateClassTabScrollButtons = () => {
                        const maxScrollLeft = classTabs.scrollWidth - classTabs.clientWidth;

                        classTabNavigation?.querySelector('[data-class-tab-scroll="-1"]')
                            ?.toggleAttribute('disabled', classTabs.scrollLeft <= 1);
                        classTabNavigation?.querySelector('[data-class-tab-scroll="1"]')
                            ?.toggleAttribute('disabled', classTabs.scrollLeft >= maxScrollLeft - 1);
                    };

                    scrollButtons.forEach((button) => {
                        button.addEventListener('click', () => {
                            classTabs.scrollBy({
                                left: Number(button.dataset.classTabScroll) * Math.max(classTabs.clientWidth * 0.75, 160),
                                behavior: 'smooth',
                            });
                        });
                    });

                    classTabs.addEventListener('scroll', updateClassTabScrollButtons, { passive: true });
                    window.addEventListener('resize', updateClassTabScrollButtons, { passive: true });
                    updateClassTabScrollButtons();
                }

                const settingsDialog = document.querySelector('#schedule-settings-dialog');
                const assignmentDialog = document.querySelector('#schedule-assignment-dialog');
                const durationDialog = document.querySelector('#session-duration-dialog');
                const itemSelect = document.querySelector('[data-schedule-item-select]');
                const durationInput = document.querySelector('[data-session-duration-value]');
                const durationTitle = document.querySelector('[data-session-duration-title]');
                const durationHiddenInput = document.querySelector('[data-schedule-durations]');
                const grid = document.querySelector('[data-schedule-grid]');
                const scheduleForm = document.querySelector('[data-schedule-form]');
                const entriesInput = document.querySelector('[data-schedule-entries]');
                const settingsForm = settingsDialog?.querySelector('form');

                settingsForm?.addEventListener('submit', (event) => {
                    if (event.submitter instanceof HTMLButtonElement
                        && event.submitter.matches('[data-apply-time-settings-to-all]')
                        && !window.confirm('Terapkan pengaturan waktu ini ke semua kelas? Mata pelajaran dan kegiatan tetap pada slotnya. Proses dibatalkan jika jadwal kelas mana pun menjadi tidak valid atau guru mengalami bentrok.')) {
                        event.preventDefault();
                    }
                });

                const maximumSessionsInput = settingsForm?.querySelector('[data-maximum-sessions]');
                const activeDayToggles = new Map(
                    [...(settingsForm?.querySelectorAll('input[name="hari_aktif[]"]') ?? [])]
                        .map((checkbox) => [checkbox.value, checkbox]),
                );
                const daySessionSettingLabels = settingsForm?.querySelectorAll('[data-day-session-setting]') ?? [];

                const updateDaySessionSettings = () => {
                    const maximumSessions = Math.min(16, Math.max(1, Number(maximumSessionsInput?.value) || 16));

                    daySessionSettingLabels.forEach((label) => {
                        const day = label.dataset.daySessionSetting;
                        const dayToggle = activeDayToggles.get(day);
                        const dayInput = label.querySelector('select');
                        const isDayActive = Boolean(dayToggle?.checked);

                        label.hidden = !isDayActive;

                        if (!(dayInput instanceof HTMLSelectElement)) {
                            return;
                        }

                        dayInput.disabled = !isDayActive;
                        [...dayInput.options].forEach((option) => {
                            option.disabled = Number(option.value) > maximumSessions;
                        });

                        if (Number(dayInput.value) > maximumSessions) {
                            dayInput.value = String(maximumSessions);
                        }
                    });
                };

                maximumSessionsInput?.addEventListener('input', updateDaySessionSettings);
                activeDayToggles.forEach((checkbox) => checkbox.addEventListener('change', updateDaySessionSettings));
                updateDaySessionSettings();

                const paletteItems = {{ Js::from($paletteItems) }};
                const scheduleItems = {{ Js::from($scheduleItems) }};
                const state = {{ Js::from($initialGrid) }};
                const daySessionLimits = {{ Js::from($daySessionLimits) }};
                const itemsById = new Map(scheduleItems.map((item) => [item.id, item]));
                const scheduleStart = {{ Js::from(substr($scheduleSettings->jam_mulai, 0, 5)) }};
                const defaultDuration = {{ Js::from((int) $scheduleSettings->durasi_menit) }};
                const durationOverrides = Object.assign({}, {{ Js::from($scheduleSettings->durasi_per_sesi ?? []) }});
                const feedback = document.querySelector('[data-schedule-feedback]');
                const colors = [
                    'border-blue-200 bg-blue-50 text-blue-800 dark:border-blue-700 dark:bg-blue-950 dark:text-blue-200',
                    'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-200',
                    'border-violet-200 bg-violet-50 text-violet-800 dark:border-violet-700 dark:bg-violet-950 dark:text-violet-200',
                    'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200',
                    'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-700 dark:bg-rose-950 dark:text-rose-200',
                    'border-teal-200 bg-teal-50 text-teal-800 dark:border-teal-700 dark:bg-teal-950 dark:text-teal-200',
                ];
                let pendingSlot = null;
                let pendingDurationSession = null;
                let paletteDragInProgress = false;
                let activePaletteCategory = 'mapel';

                document.querySelector('[data-open-schedule-settings]')?.addEventListener('click', () => settingsDialog?.showModal());

                document.querySelectorAll('[data-close-schedule-dialog]').forEach((button) => {
                    button.addEventListener('click', () => settingsDialog?.close());
                });

                settingsDialog?.addEventListener('click', (event) => {
                    if (event.target === settingsDialog) {
                        settingsDialog.close();
                    }
                });

                if (!grid
                    || !scheduleForm
                    || !entriesInput
                    || !durationHiddenInput
                    || !assignmentDialog
                    || !durationDialog
                    || !(itemSelect instanceof HTMLSelectElement)
                    || !(durationInput instanceof HTMLInputElement)) {
                    return;
                }

                let columnOrder = [...grid.querySelectorAll('[data-session-header]')]
                    .map((header) => header.dataset.session);

                const getItemId = (day, session) => state[day]?.[session] ?? null;
                const isSessionAvailable = (day, session) => {
                    const position = columnOrder.indexOf(String(session)) + 1;

                    return position > 0 && position <= Number(daySessionLimits[day] ?? columnOrder.length);
                };

                const setItemId = (day, session, itemId) => {
                    state[day] ??= {};
                    state[day][session] = itemId;
                };

                const updatePaletteItemCounts = () => {
                    const counts = new Map();

                    Object.values(state).forEach((sessions) => {
                        Object.values(sessions).forEach((itemId) => {
                            if (itemId !== null && itemId !== '') {
                                counts.set(itemId, (counts.get(itemId) ?? 0) + 1);
                            }
                        });
                    });

                    document.querySelectorAll('[data-palette-item]').forEach((card) => {
                        const count = card.querySelector('[data-item-count]');

                        if (count) {
                            count.textContent = String(counts.get(card.dataset.itemId) ?? 0);
                        }
                    });
                };

                const renderCell = (cell) => {
                    const day = cell.dataset.day;
                    const session = cell.dataset.session;
                    const itemId = getItemId(day, session);
                    const item = itemId === null ? null : itemsById.get(String(itemId));
                    const openButton = cell.querySelector('[data-open-slot]');
                    const content = cell.querySelector('[data-slot-content]');
                    const clearButton = cell.querySelector('[data-clear-slot]');

                    if (!openButton || !content || !clearButton) {
                        return;
                    }

                    cell.dataset.legacyScheduleItem = String(Boolean(item?.legacy));

                    if (!isSessionAvailable(day, session)) {
                        cell.dataset.itemId = '';
                        cell.draggable = false;
                        openButton.disabled = true;
                        clearButton.hidden = true;
                        content.className = 'w-full text-center text-[11px] text-slate-400';
                        content.textContent = 'Di luar jadwal';
                        openButton.className = 'flex min-h-24 w-full cursor-not-allowed flex-col items-center justify-center rounded-lg border border-slate-200 bg-slate-100 p-2 text-center text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500';

                        return;
                    }

                    openButton.disabled = false;
                    cell.dataset.itemId = item ? item.id : '';
                    cell.draggable = Boolean(item) && !item.legacy;
                    clearButton.hidden = !item;
                    content.replaceChildren();

                    if (!item) {
                        content.className = 'w-full text-center text-[11px] text-slate-400';
                        content.textContent = '+ Pilih isi slot';
                        openButton.className = 'flex min-h-24 w-full flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-slate-300 bg-white p-2 text-center text-slate-400 transition hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-400 dark:hover:border-blue-500 dark:hover:bg-blue-950 dark:hover:text-blue-200';
                        return;
                    }

                    const name = document.createElement('span');
                    name.className = 'block text-xs font-bold leading-tight';
                    name.textContent = item.nama;
                    content.className = `w-full rounded-md border p-1.5 ${colors[item.warna] ?? colors[0]}`;
                    content.append(name);
                    openButton.className = `flex min-h-24 w-full flex-col items-start justify-center gap-1 rounded-lg border border-transparent p-2 text-left transition hover:brightness-95 ${colors[item.warna] ?? colors[0]}`;
                };

                const renderSchedule = () => {
                    grid.querySelectorAll('[data-schedule-cell]').forEach(renderCell);
                    updatePaletteItemCounts();
                };

                const minutesToClock = (minutes) => {
                    const normalizedMinutes = minutes % (24 * 60);
                    const hours = String(Math.floor(normalizedMinutes / 60)).padStart(2, '0');
                    const remainder = String(normalizedMinutes % 60).padStart(2, '0');

                    return `${hours}:${remainder}`;
                };

                const clockToMinutes = (clock) => {
                    const [hours, minutes] = clock.split(':').map(Number);

                    return hours * 60 + minutes;
                };

                const durationForSession = (session) => Number(durationOverrides[session] ?? defaultDuration);

                const renderColumnTimes = () => {
                    let startMinutes = clockToMinutes(scheduleStart);

                    columnOrder.forEach((session, index) => {
                        const header = grid.querySelector(`[data-session-header][data-session="${session}"]`);
                        const duration = durationForSession(session);
                        const range = header?.querySelector('[data-session-range]');
                        const label = header?.querySelector('[data-session-number]');
                        const applyBreakButton = header?.querySelector('[data-apply-break-column]');

                        if (range) {
                            range.textContent = `${minutesToClock(startMinutes)} - ${minutesToClock(startMinutes + duration)} · ${duration} menit`;
                        }

                        if (label) {
                            label.textContent = `Jam ke-${index + 1}`;
                        }

                        if (applyBreakButton) {
                            applyBreakButton.setAttribute('aria-label', `Isi kolom ke-${index + 1} dengan istirahat untuk semua hari aktif`);
                        }

                        startMinutes += duration;
                    });

                    document.querySelectorAll('[data-day-dismissal]').forEach((label) => {
                        const lastSession = Number(label.dataset.lastSession);
                        const dismissalMinutes = columnOrder
                            .slice(0, lastSession)
                            .reduce((total, session) => total + durationForSession(session), clockToMinutes(scheduleStart));

                        label.textContent = `Pulang ${minutesToClock(dismissalMinutes)}`;
                    });
                };

                const showScheduleFeedback = (message) => {
                    if (feedback) {
                        feedback.textContent = message;
                    }
                };

                const moveColumn = (sourceSession, targetSession, insertAfter) => {
                    if (sourceSession === targetSession) {
                        return;
                    }

                    const reorderedColumns = [...columnOrder].filter((session) => session !== sourceSession);
                    const targetIndex = reorderedColumns.indexOf(targetSession);

                    if (targetIndex === -1) {
                        return;
                    }

                    reorderedColumns.splice(targetIndex + (insertAfter ? 1 : 0), 0, sourceSession);

                    const legacyScheduleWouldMove = Object.entries(state).some(([, sessions]) => (
                        Object.entries(sessions).some(([session, itemId]) => (
                            itemsById.get(String(itemId))?.legacy
                            && columnOrder.indexOf(session) !== reorderedColumns.indexOf(session)
                        ))
                    ));

                    if (legacyScheduleWouldMove) {
                        showScheduleFeedback('Jadwal lama tidak dapat dipindahkan sebelum mapel dan guru ditugaskan ke kelas melalui Administrasi Kelas.');

                        return;
                    }

                    const assignmentWouldMovePastDayEnd = Object.entries(state).some(([day, sessions]) => (
                        reorderedColumns.some((session, index) => (
                            index + 1 > Number(daySessionLimits[day] ?? reorderedColumns.length)
                            && sessions[session] !== undefined
                            && sessions[session] !== null
                            && sessions[session] !== ''
                        ))
                    ));

                    if (assignmentWouldMovePastDayEnd) {
                        showScheduleFeedback('Kolom tidak dapat dipindahkan karena jadwal hari tersebut akan melewati sesi terakhir.');

                        return;
                    }

                    columnOrder = reorderedColumns;

                    const headerRow = grid.tHead?.rows[0];
                    const headerBySession = new Map(
                        [...grid.querySelectorAll('[data-session-header]')]
                            .map((header) => [header.dataset.session, header]),
                    );

                    if (headerRow) {
                        const fragment = document.createDocumentFragment();
                        columnOrder.forEach((session) => fragment.append(headerBySession.get(session)));
                        headerRow.append(fragment);
                    }

                    grid.querySelectorAll('tbody tr').forEach((row) => {
                        const cellsBySession = new Map(
                            [...row.querySelectorAll('[data-schedule-column]')]
                                .map((column) => [column.dataset.session, column]),
                        );
                        const fragment = document.createDocumentFragment();
                        columnOrder.forEach((session) => fragment.append(cellsBySession.get(session)));
                        row.append(fragment);
                    });

                    renderSchedule();
                    renderColumnTimes();
                    showScheduleFeedback('Kolom dan seluruh isinya dipindahkan. Klik “Simpan Jadwal” untuk menyimpan perubahan.');
                };

                const clearColumnDropTargets = () => {
                    grid.querySelectorAll('[data-session-header]').forEach((header) => {
                        header.style.outline = '';
                        header.style.outlineOffset = '';
                    });
                };

                const openDurationDialog = (header) => {
                    pendingDurationSession = header.dataset.session;
                    const position = columnOrder.indexOf(pendingDurationSession) + 1;

                    if (durationTitle) {
                        durationTitle.textContent = `Atur durasi Jam ke-${position}`;
                    }

                    durationInput.value = String(durationForSession(pendingDurationSession));
                    durationDialog.showModal();
                };

                document.querySelector('[data-reset-session-duration]')?.addEventListener('click', () => {
                    durationInput.value = String(defaultDuration);
                });

                durationDialog.addEventListener('close', () => {
                    if (durationDialog.returnValue === 'apply' && pendingDurationSession !== null) {
                        const duration = Number(durationInput.value);

                        if (Number.isInteger(duration) && duration >= 1 && duration <= 180) {
                            if (duration === defaultDuration) {
                                delete durationOverrides[pendingDurationSession];
                            } else {
                                durationOverrides[pendingDurationSession] = duration;
                            }

                            renderColumnTimes();
                            showScheduleFeedback('Durasi kolom diperbarui. Klik “Simpan Jadwal” untuk menyimpan perubahan.');
                        }
                    }

                    pendingDurationSession = null;
                });

                renderColumnTimes();

                const assignToFirstEmptySlot = (itemId) => {
                    const emptyCell = [...grid.querySelectorAll('[data-schedule-cell]')]
                        .find((cell) => isSessionAvailable(cell.dataset.day, cell.dataset.session)
                            && !getItemId(cell.dataset.day, cell.dataset.session));

                    if (!emptyCell) {
                        showScheduleFeedback('Semua slot jadwal sudah terisi. Kosongkan satu slot terlebih dahulu.');

                        return;
                    }

                    const { day, session } = emptyCell.dataset;
                    setItemId(day, session, itemId);
                    renderSchedule();
                    showScheduleFeedback(`${itemsById.get(itemId).nama} ditambahkan ke ${day}, jam ke-${session}.`);
                    emptyCell.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'nearest' });
                };

                document.querySelectorAll('[data-palette-category]').forEach((button) => {
                    button.addEventListener('click', () => {
                        activePaletteCategory = button.dataset.paletteCategory;

                        document.querySelectorAll('[data-palette-category]').forEach((categoryButton) => {
                            const isActive = categoryButton === button;
                            categoryButton.setAttribute('aria-pressed', String(isActive));
                            categoryButton.className = isActive
                                ? 'rounded-lg border border-blue-600 bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition'
                                : 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50';
                        });

                        document.querySelectorAll('[data-palette-item]').forEach((card) => {
                            card.hidden = card.dataset.paletteKind !== activePaletteCategory;
                        });
                    });
                });

                document.querySelectorAll('[data-palette-item]').forEach((card) => {
                    card.hidden = card.dataset.paletteKind !== activePaletteCategory;
                });

                document.querySelectorAll('[data-palette-item]').forEach((card) => {
                    card.addEventListener('dragstart', (event) => {
                        paletteDragInProgress = true;
                        const payload = `palette|${card.dataset.itemId}`;
                        event.dataTransfer?.setData('application/x-nextask-schedule', payload);
                        event.dataTransfer?.setData('text/plain', payload);

                        if (event.dataTransfer) {
                            event.dataTransfer.effectAllowed = 'copy';
                        }
                    });

                    card.addEventListener('dragend', () => {
                        window.setTimeout(() => {
                            paletteDragInProgress = false;
                        }, 0);
                    });

                    card.addEventListener('click', () => {
                        if (!paletteDragInProgress && itemsById.has(card.dataset.itemId)) {
                            assignToFirstEmptySlot(card.dataset.itemId);
                        }
                    });
                });

                grid.addEventListener('dragstart', (event) => {
                    const header = event.target instanceof Element ? event.target.closest('[data-session-header]') : null;

                    if (header) {
                        const payload = `column|${header.dataset.session}`;
                        event.dataTransfer?.setData('application/x-nextask-schedule', payload);
                        event.dataTransfer?.setData('text/plain', payload);

                        if (event.dataTransfer) {
                            event.dataTransfer.effectAllowed = 'move';
                        }

                        return;
                    }

                    if (event.target instanceof Element && event.target.closest('[data-clear-slot]')) {
                        event.preventDefault();

                        return;
                    }

                    const cell = event.target instanceof Element ? event.target.closest('[data-schedule-cell]') : null;

                    if (!cell || !getItemId(cell.dataset.day, cell.dataset.session)) {
                        event.preventDefault();

                        return;
                    }

                    const payload = `slot|${cell.dataset.day}|${cell.dataset.session}`;
                    event.dataTransfer?.setData('application/x-nextask-schedule', payload);
                    event.dataTransfer?.setData('text/plain', payload);

                    if (event.dataTransfer) {
                        event.dataTransfer.effectAllowed = 'move';
                    }
                });

                grid.addEventListener('dragover', (event) => {
                    const header = event.target instanceof Element ? event.target.closest('[data-session-header]') : null;
                    const cell = event.target instanceof Element ? event.target.closest('[data-schedule-cell]') : null;

                    if (header) {
                        event.preventDefault();
                        clearColumnDropTargets();
                        header.style.outline = '2px solid #2563eb';
                        header.style.outlineOffset = '-2px';
                    } else if (cell && isSessionAvailable(cell.dataset.day, cell.dataset.session)) {
                        event.preventDefault();
                    }
                });

                grid.addEventListener('dragleave', (event) => {
                    const header = event.target instanceof Element ? event.target.closest('[data-session-header]') : null;

                    if (header && !header.contains(event.relatedTarget)) {
                        header.style.outline = '';
                        header.style.outlineOffset = '';
                    }
                });

                grid.addEventListener('dragend', clearColumnDropTargets);

                grid.addEventListener('drop', (event) => {
                    const header = event.target instanceof Element ? event.target.closest('[data-session-header]') : null;
                    const dragPayload = event.dataTransfer
                        ? event.dataTransfer.getData('application/x-nextask-schedule')
                            || event.dataTransfer.getData('text/plain')
                        : '';
                    const [sourceType, first, second] = dragPayload.split('|');

                    if (header) {
                        if (event.dataTransfer) {
                            event.preventDefault();

                            if (sourceType === 'column') {
                                const bounds = header.getBoundingClientRect();
                                moveColumn(first, header.dataset.session, event.clientX > bounds.left + bounds.width / 2);
                            }
                        }

                        clearColumnDropTargets();
                        return;
                    }

                    const cell = event.target instanceof Element ? event.target.closest('[data-schedule-cell]') : null;

                    if (!cell || !event.dataTransfer || !isSessionAvailable(cell.dataset.day, cell.dataset.session)) {
                        return;
                    }

                    event.preventDefault();
                    const targetDay = cell.dataset.day;
                    const targetSession = cell.dataset.session;

                    if (sourceType === 'palette') {
                        if (itemsById.has(first)) {
                            setItemId(targetDay, targetSession, first);
                            renderSchedule();
                        }

                        return;
                    }

                    if (sourceType !== 'slot' || first === targetDay && second === targetSession) {
                        return;
                    }

                    const sourceItemId = getItemId(first, second);

                    if (!sourceItemId) {
                        return;
                    }

                    const targetItemId = getItemId(targetDay, targetSession);
                    setItemId(targetDay, targetSession, sourceItemId);
                    setItemId(first, second, targetItemId);
                    renderSchedule();
                });

                grid.addEventListener('click', (event) => {
                    const applyBreakButton = event.target instanceof Element
                        ? event.target.closest('[data-apply-break-column]')
                        : null;

                    if (applyBreakButton) {
                        const session = applyBreakButton.dataset.applyBreakColumn;
                        const columnNumber = columnOrder.indexOf(String(session)) + 1;
                        const affectedDays = Object.keys(daySessionLimits)
                            .filter((day) => isSessionAvailable(day, session));

                        if (affectedDays.length === 0) {
                            showScheduleFeedback('Kolom ini tidak termasuk jadwal aktif pada hari mana pun.');
                            return;
                        }

                        if (!window.confirm('Isi kolom ini dengan istirahat pada semua hari yang memiliki sesi tersebut? Isi yang sudah ada di kolom ini akan diganti.')) {
                            return;
                        }

                        affectedDays.forEach((day) => setItemId(day, session, 'activity:istirahat'));
                        renderSchedule();
                        showScheduleFeedback(`Kolom ke-${columnNumber} diisi istirahat untuk ${affectedDays.length} hari. Klik “Simpan Jadwal” untuk menyimpan perubahan.`);

                        return;
                    }

                    const durationButton = event.target instanceof Element
                        ? event.target.closest('[data-edit-session-duration]')
                        : null;

                    if (durationButton) {
                        const header = durationButton.closest('[data-session-header]');

                        if (header) {
                            openDurationDialog(header);
                        }

                        return;
                    }

                    const clearButton = event.target instanceof Element ? event.target.closest('[data-clear-slot]') : null;

                    if (clearButton) {
                        const cell = clearButton.closest('[data-schedule-cell]');

                        if (cell) {
                            setItemId(cell.dataset.day, cell.dataset.session, null);
                            renderSchedule();
                        }

                        return;
                    }

                    const openButton = event.target instanceof Element ? event.target.closest('[data-open-slot]') : null;

                    if (!openButton
                        || openButton.disabled
                        || paletteItems.length === 0
                        || !isSessionAvailable(openButton.dataset.day, openButton.dataset.session)) {
                        return;
                    }

                    pendingSlot = {
                        day: openButton.dataset.day,
                        session: openButton.dataset.session,
                    };
                    itemSelect.value = String(getItemId(pendingSlot.day, pendingSlot.session) ?? '');
                    assignmentDialog.showModal();
                });

                assignmentDialog.addEventListener('close', () => {
                    if (assignmentDialog.returnValue === 'assign' && pendingSlot) {
                        const itemId = itemSelect.value;

                        if (itemsById.has(itemId)) {
                            setItemId(pendingSlot.day, pendingSlot.session, itemId);
                            renderSchedule();
                        }
                    }

                    pendingSlot = null;
                });

                scheduleForm.addEventListener('submit', () => {
                    const entries = {};

                    Object.entries(state).forEach(([day, sessions]) => {
                        columnOrder.forEach((originalSession, index) => {
                            const itemId = sessions[originalSession];

                            if (itemId !== null
                                && itemId !== ''
                                && itemsById.has(String(itemId))
                                && isSessionAvailable(day, originalSession)) {
                                entries[day] ??= {};
                                entries[day][String(index + 1)] = String(itemId);
                            }
                        });
                    });

                    const reorderedDurations = {};

                    columnOrder.forEach((originalSession, index) => {
                        const duration = durationForSession(originalSession);

                        if (duration !== defaultDuration) {
                            reorderedDurations[index + 1] = duration;
                        }
                    });

                    entriesInput.value = JSON.stringify(entries);
                    durationHiddenInput.value = JSON.stringify(reorderedDurations);
                });

                if ({{ Js::from($scheduleSettingsHasErrors) }}) {
                    settingsDialog?.showModal();
                }
            })();
        </script>
    @endif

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
