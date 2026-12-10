@extends('layouts.dashboard')

@section('title', 'Jadwal Pelajaran - Nextask')

@section('content')
    <section class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="flex flex-col gap-4 rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-8">
            <div class="flex flex-col gap-2">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Ruang belajar</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Jadwal Pelajaran</h1>
                <p class="max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">Lihat susunan mata pelajaran dan guru pengajar di kelas Anda.</p>
            </div>
            @if ($kelas)
                <a class="inline-flex w-fit items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800" href="{{ route('siswa.jadwal.print') }}" target="_blank" rel="noopener">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-2"/>
                        <path d="M7 14h10v7H7zM17 12h.01"/>
                    </svg>
                    Download PDF
                </a>
            @endif
        </header>

        @if ($kelas)
            <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Informasi kelas dan periode aktif">
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kelas</p>
                    <p class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $kelas->nama_kelas }}</p>
                    <p class="text-sm text-slate-500">{{ $kelas->jurusan?->nama_jurusan ?? 'Jurusan belum diatur' }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wali Kelas</p>
                    <p class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $kelas->waliKelas?->user?->name ?? 'Belum diatur' }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun Akademik</p>
                    <p class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $activeSemester?->tahunAkademik?->nama_tahun ?? 'Belum aktif' }}</p>
                </article>
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Semester Aktif</p>
                    <p class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $activeSemester?->nama ?? 'Belum aktif' }}</p>
                    @if ($activeSemester)
                        <p class="text-sm text-slate-500">{{ $activeSemester->tanggal_mulai->format('d/m/Y') }} – {{ $activeSemester->tanggal_selesai->format('d/m/Y') }}</p>
                    @endif
                </article>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900" aria-labelledby="student-schedule-title">
                <header class="border-b border-slate-100 p-5 dark:border-slate-700">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100" id="student-schedule-title">Jadwal Mingguan · {{ $kelas->nama_kelas }}</h2>
                    <p class="mt-1 text-sm text-slate-500">Jam pelajaran mengikuti pengaturan yang ditetapkan untuk kelas.</p>
                </header>
                <div class="overflow-x-auto p-4">
                    <table class="w-full min-w-[900px] border-separate border-spacing-1 text-left text-xs">
                        <thead>
                            <tr>
                                <th class="sticky left-0 z-10 rounded-lg bg-slate-100 px-3 py-3 font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">Hari</th>
                                @foreach ($timeRanges as $sesi => $range)
                                    <th class="min-w-24 rounded-lg bg-blue-50 px-2 py-3 text-center text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                                        <span class="block font-bold">Jam ke-{{ $sesi }}</span>
                                        <span class="mt-1 block whitespace-nowrap text-[10px] font-medium text-slate-500">{{ $range['mulai'] }} - {{ $range['selesai'] }} · {{ $range['durasi'] }} menit</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($settings->hari_aktif as $hari)
                                <tr>
                                    <th class="sticky left-0 z-10 rounded-lg bg-slate-100 px-3 py-2 font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        <span class="block">{{ $hari }}</span>
                                        <span class="mt-1 block whitespace-nowrap text-[10px] font-medium text-slate-500">Pulang {{ $timeRanges[$settings->sesiTerakhirUntukHari($hari)]['selesai'] }}</span>
                                    </th>
                                    @foreach ($timeRanges as $sesi => $range)
                                        @php
                                            $slotAvailable = $sesi <= $settings->sesiTerakhirUntukHari($hari);
                                            $jadwal = $slotAvailable ? $scheduleGrid->get($hari.':'.$sesi) : null;
                                        @endphp
                                        <td class="min-w-24 rounded-lg bg-slate-50 p-1 align-top dark:bg-slate-800/60">
                                            @if (! $slotAvailable)
                                                <div class="grid min-h-24 place-items-center rounded-lg border border-slate-200 bg-slate-100 text-[11px] text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500">Di luar jadwal</div>
                                            @elseif ($jadwal)
                                                @if ($jadwal->jenis === 'mapel')
                                                    <div class="flex min-h-24 flex-col justify-center gap-1 rounded-lg border border-blue-200 bg-blue-50 p-2 text-blue-900 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-100">
                                                        <span class="text-[10px] font-bold">{{ $jadwal->mataPelajaran?->kode_mapel ?? '—' }}</span>
                                                        <span class="text-xs font-bold leading-tight">{{ $jadwal->mataPelajaran?->nama_mapel ?? 'Mapel tidak tersedia' }}</span>
                                                        <span class="mt-1 text-[10px] leading-tight text-blue-700 dark:text-blue-300">{{ $jadwal->guruProfile?->user?->name ?? 'Guru belum tersedia' }}</span>
                                                    </div>
                                                @else
                                                    @php
                                                        $activity = \App\Models\JadwalPelajaran::ACTIVITIES[$jadwal->jenis] ?? null;
                                                    @endphp
                                                    <div class="flex min-h-24 flex-col justify-center gap-1 rounded-lg border border-amber-200 bg-amber-50 p-2 text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">
                                                        <span class="text-[10px] font-bold">{{ $activity['kode'] ?? 'KEGIATAN' }}</span>
                                                        <span class="text-xs font-bold leading-tight">{{ $jadwal->nama_kegiatan ?? $activity['nama'] ?? 'Kegiatan sekolah' }}</span>
                                                        <span class="mt-1 text-[10px] leading-tight text-amber-700 dark:text-amber-300">{{ $activity['keterangan'] ?? 'Kegiatan sekolah' }}</span>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="grid min-h-24 place-items-center rounded-lg border border-dashed border-slate-200 bg-white text-[11px] text-slate-400 dark:border-slate-700 dark:bg-slate-900">—</div>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            <section class="flex min-h-64 flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <span class="grid size-12 place-items-center rounded-2xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-200" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3.5" y="5" width="17" height="15.5" rx="2"/>
                        <path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17M8 13h3M8 16h3M14 13h2.5"/>
                    </svg>
                </span>
                <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Kelas belum ditetapkan</h2>
                <p class="max-w-xl text-sm leading-relaxed text-slate-500">Hubungi administrator sekolah untuk mengatur kelas Anda. Jadwal akan tampil setelah kelas ditetapkan.</p>
            </section>
        @endif
    </section>
@endsection
