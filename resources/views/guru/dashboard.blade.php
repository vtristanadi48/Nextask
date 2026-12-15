@extends('layouts.dashboard')

@section('title', 'Dashboard Guru - Nextask')

@section('content')
    <div class="mx-auto flex max-w-7xl flex-col gap-7">
        <header>
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-blue-600 dark:text-blue-300">Dashboard Guru</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Ringkasan aktivitas mengajar dan tugas kelas Anda.</p>
        </header>

        <section>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <p class="text-xs font-bold uppercase tracking-wide text-blue-700 dark:text-blue-300">
                    {{ $latestTask ? 'Tugas terbaru' : ($todaySchedule ? 'Jadwal mengajar hari ini' : 'Aktivitas mengajar') }}
                </p>
                @if ($latestTask)
                    <h2 class="mt-3 text-xl font-bold text-slate-900 dark:text-slate-100">{{ $latestTask->judul }}</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        {{ $latestTask->kelas?->nama_kelas ?? 'Kelas' }} ·
                        {{ $latestTask->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }} ·
                        Tenggat {{ $latestTask->tenggat_waktu->format('d/m/Y H:i') }}
                    </p>
                @elseif ($todaySchedule)
                    <h2 class="mt-3 text-xl font-bold text-slate-900 dark:text-slate-100">
                        {{ $todaySchedule->mataPelajaran?->nama_mapel ?? 'Pelajaran' }}
                    </h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        {{ $todaySchedule->kelas?->nama_kelas ?? 'Kelas' }} ·
                        {{ substr($todaySchedule->jam_mulai, 0, 5) }}–{{ substr($todaySchedule->jam_selesai, 0, 5) }}
                    </p>
                @else
                    <h2 class="mt-3 text-xl font-bold text-slate-900 dark:text-slate-100">Belum ada aktivitas mengajar</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Aktivitas kelas dan tugas terbaru akan muncul di sini.</p>
                @endif
            </article>
        </section>

        <section aria-label="Statistik mengajar" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['label' => 'Kelas diampu', 'value' => $totalClassCount, 'note' => 'Kelas dan wali kelas'],
                ['label' => 'Tugas aktif', 'value' => $activeTaskCount, 'note' => 'Tenggat belum lewat'],
                ['label' => 'Perlu dinilai', 'value' => $pendingGradingCount, 'note' => 'Pengumpulan siswa'],
                ['label' => 'Obrolan aktif', 'value' => $activeChatCount, 'note' => 'Grup dan chat pribadi'],
            ] as $stat)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-400">{{ $stat['label'] }}</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-slate-100">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $stat['note'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900" aria-labelledby="guru-recent-submissions">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-700 dark:text-blue-300">Pemantauan kelas</p>
                    <h2 id="guru-recent-submissions" class="mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">Pengumpulan tugas terbaru</h2>
                </div>
                <a class="text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ route('guru.konten-mengajar', ['tab' => 'cek-tugas']) }}">Lihat semua</a>
            </div>

            @if ($recentSubmissions->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada pengumpulan tugas dari siswa.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Siswa / Kelompok</th>
                                <th class="px-5 py-3 font-semibold">Tugas</th>
                                <th class="px-5 py-3 font-semibold">Dikumpulkan</th>
                                <th class="px-5 py-3 font-semibold">Status</th>
                                <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($recentSubmissions as $submission)
                                @php
                                    $task = $submission->tugasPelajaran;
                                    $studentName = $submission->siswaProfile?->user?->name ?? 'Siswa';
                                    $gradeUrl = route('guru.konten-mengajar', [
                                        'tab' => 'cek-tugas',
                                        'kelas_id' => $task?->kelas_id,
                                        'mata_pelajaran_id' => $task?->mata_pelajaran_id,
                                        'tugas_id' => $task?->getKey(),
                                    ]);
                                @endphp
                                <tr>
                                    <td class="px-5 py-4 font-medium text-slate-800 dark:text-slate-200">{{ $submission->nama_kelompok ?: $studentName }}</td>
                                    <td class="px-5 py-4 text-slate-600 dark:text-slate-300">
                                        <span class="block font-medium">{{ $task?->judul ?? 'Tugas' }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">{{ $task?->kelas?->nama_kelas ?? 'Kelas' }} · {{ $task?->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600 dark:text-slate-300">{{ $submission->waktu_kumpul?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $submission->nilai === null ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' }}">
                                            {{ $submission->nilai === null ? 'Belum dinilai' : 'Dinilai' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <a class="font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ $gradeUrl }}">Periksa</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
