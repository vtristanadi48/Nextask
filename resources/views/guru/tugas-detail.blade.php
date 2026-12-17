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
                \Illuminate\Support\Str::markdown($content, [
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

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-200" role="status">
                {{ session('status') }}
            </div>
        @endif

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
                    <p class="text-slate-600 dark:text-slate-300">{{ $task->tenggat_waktu->format('d/m/Y H:i') }}</p>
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
                                <tr>
                                    <td class="px-5 py-4 font-semibold text-slate-800 dark:text-slate-200">
                                        {{ $submission->nama_kelompok ?: ($submission->siswaProfile?->user?->name ?? 'Siswa') }}
                                        @if ($task->jenis === 'kelompok')
                                            <span class="mt-1 block text-xs font-normal text-slate-500 dark:text-slate-400">
                                                Anggota: {{ $submission->anggota->map(fn ($member) => $member->siswaProfile?->user?->name)->filter()->join(', ') ?: ($submission->siswaProfile?->user?->name ?? 'Siswa') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-slate-600 dark:text-slate-300">{{ $submission->waktu_kumpul?->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="px-4 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $submission->status === 'dinilai' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-200' : ($submission->status === 'dikumpulkan' ? 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-200' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300') }}">
                                            {{ $submission->status === 'dinilai' ? 'Sudah Dinilai' : ($submission->status === 'dikumpulkan' ? 'Sudah Mengumpulkan' : 'Belum Mengumpulkan') }}
                                        </span>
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
                                                data-open-grade
                                                data-url="{{ route('guru.konten-mengajar.pengumpulan.grade', ['pengumpulanTugas' => $submission]) }}"
                                                data-nilai="{{ $submission->nilai }}"
                                                data-feedback="{{ $submission->feedback_guru }}"
                                            >{{ $submission->status === 'dinilai' ? 'Ubah Nilai' : 'Beri Nilai' }}</button>
                                        @else
                                            <span class="text-xs text-slate-400">Belum ada jawaban</span>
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

        <dialog class="m-auto w-[min(34rem,calc(100%-2rem))] rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-950/40 dark:border-slate-700 dark:bg-slate-900" data-grade-dialog>
            <form class="flex flex-col gap-4 p-5 sm:p-6" method="POST" action="#" data-grade-form>
                @csrf
                @method('PATCH')
                <header class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900 dark:text-slate-100">Beri Nilai</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Masukkan skor dari 0 sampai 100 dan umpan balik untuk siswa.</p>
                    </div>
                    <button class="rounded-lg px-2 py-1 text-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800" type="button" data-close-grade aria-label="Tutup">×</button>
                </header>
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">Nilai (0–100)
                    <input class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" type="number" name="nilai" min="0" max="100" required>
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">Catatan / Feedback Guru
                    <textarea class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-normal text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100" name="feedback_guru" rows="4"></textarea>
                </label>
                <footer class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-700">
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-200" type="button" data-close-grade>Batal</button>
                    <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800" type="submit">Simpan Nilai</button>
                </footer>
            </form>
        </dialog>
    </div>

    <script>
        (() => {
            const gradeDialog = document.querySelector('[data-grade-dialog]');
            const gradeForm = gradeDialog?.querySelector('[data-grade-form]');

            if (!gradeDialog || !gradeForm) {
                return;
            }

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
        })();
    </script>
@endsection
