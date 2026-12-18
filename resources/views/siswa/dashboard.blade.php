@extends('layouts.dashboard')

@section('title', 'Dashboard Siswa - Nextask')

@section('content')
            <div class="student-dashboard-content">
                <header class="student-dashboard-heading">
                    <p class="student-dashboard-eyebrow">Ruang belajar Anda</p>
                    <h1>Selamat datang, {{ auth()->user()->name }}</h1>
                    <p>Semua informasi belajar Anda akan tersedia di sini.</p>
                </header>

                <section class="student-task-panel {{ $pinnedTasks->isNotEmpty() ? 'student-task-panel-pinned' : '' }}" id="student-tasks" aria-labelledby="student-task-title">
                    <div class="student-task-content">
                        <span class="student-section-label">{{ $pinnedTasks->isNotEmpty() ? 'Tugas pilihan Anda' : 'Tugas untuk dilanjutkan' }}</span>
                        @if ($pinnedTasks->isNotEmpty())
                            <h2 id="student-task-title">Tugas yang disematkan</h2>
                            <p>Detail tugas yang Anda pin. Maksimal 3 tugas.</p>
                            <div
                                class="relative mt-5 w-full"
                                x-data="pinnedTaskCarousel({{ $pinnedTasks->count() }})"
                                x-on:mouseenter="pauseAutoplay()"
                                x-on:mouseleave="isPaused = $el.contains(document.activeElement)"
                                x-on:focusin="pauseAutoplay()"
                                x-on:focusout="if (!$el.contains($event.relatedTarget)) isPaused = $el.matches(':hover')"
                                x-on:keydown.arrow-left.prevent="prev()"
                                x-on:keydown.arrow-right.prevent="next()"
                                role="region"
                                aria-label="Tugas yang disematkan"
                            >
                                <div class="relative w-full overflow-hidden rounded-xl">
                                    <div
                                        class="flex w-full items-stretch transition-transform duration-500 ease-in-out motion-reduce:transition-none"
                                        :style="`transform: translateX(-${activeSlide * 100}%)`"
                                    >
                                        @foreach ($pinnedTasks as $pinnedTask)
                                            <article
                                                class="w-full shrink-0 rounded-xl border border-slate-200 bg-white/85 dark:border-slate-700 dark:bg-slate-900/85 {{ $pinnedTasks->count() > 1 ? 'px-14 py-6 sm:px-16 sm:py-8' : 'p-6 sm:p-8' }}"
                                                role="group"
                                                aria-roledescription="slide"
                                                aria-label="{{ $loop->iteration }} dari {{ $loop->count }}"
                                                :aria-hidden="activeSlide !== {{ $loop->index }}"
                                                :inert="activeSlide !== {{ $loop->index }}"
                                            >
                                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-200">{{ $pinnedTask->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }}</span>
                                                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $pinnedTask->jenis === 'kelompok' ? 'Tugas Kelompok' : 'Tugas Individu' }}</span>
                                                        </div>
                                                        <h3 class="mt-3 break-words text-lg font-bold text-slate-900 dark:text-slate-100">{{ $pinnedTask->judul }}</h3>
                                                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Guru: {{ $pinnedTask->guruProfile?->user?->name ?? 'Tidak diketahui' }}</p>
                                                    </div>
                                                    <a
                                                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-blue-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-800"
                                                        href="{{ route('siswa.pembelajaran', [
                                                            'tab' => $pinnedTask->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas',
                                                            'mata_pelajaran_id' => $pinnedTask->mata_pelajaran_id,
                                                            'tugas_id' => $pinnedTask->getKey(),
                                                        ]) }}#tugas-{{ $pinnedTask->getKey() }}"
                                                    >Buka tugas</a>
                                                </div>

                                                <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 border-t border-slate-100 pt-3 text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400">
                                                    <span>Tenggat: {{ $pinnedTask->deadlineInLocalTimezone()->format('d/m/Y H:i') }}</span>
                                                    <span>{{ $pinnedTask->deadlineInLocalTimezone()->diffForHumans() }}</span>
                                                    @if ($pinnedTask->jenis === 'kelompok')
                                                        <span>Maks. {{ $pinnedTask->jumlah_anggota_kelompok }} anggota, termasuk koordinator</span>
                                                    @endif
                                                </div>

                                                @if ($pinnedTask->instruksi)
                                                    <div class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-700">
                                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Instruksi tugas</p>
                                                        <div class="mt-2 max-w-none break-words text-sm leading-relaxed text-slate-700 dark:text-slate-300 [&_a]:text-blue-700 [&_a]:underline [&_h1]:my-3 [&_h1]:text-lg [&_h1]:font-bold [&_h2]:my-3 [&_h2]:text-base [&_h2]:font-bold [&_h3]:my-3 [&_h3]:text-base [&_h3]:font-semibold [&_li]:my-1 [&_ol]:my-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:my-2 [&_strong]:font-bold [&_ul]:my-3 [&_ul]:list-disc [&_ul]:pl-5 dark:[&_a]:text-blue-300">
                                                            {!! \Illuminate\Support\Str::markdown(\App\Support\MarkdownContent::normalizeInlineEmphasis($pinnedTask->instruksi), ['html_input' => 'strip', 'allow_unsafe_links' => false, 'renderer' => ['soft_break' => '<br>']]) !!}
                                                        </div>
                                                    </div>
                                                @endif

                                                @if ($pinnedTask->file_lampiran)
                                                    <a class="mt-4 inline-flex text-sm font-semibold text-blue-700 hover:underline dark:text-blue-300" href="{{ route('siswa.pembelajaran.tugas.attachment', $pinnedTask) }}">Unduh lampiran soal dari guru</a>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>

                                    @if ($pinnedTasks->count() > 1)
                                        <button
                                            class="absolute left-2 top-1/2 z-10 inline-flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/30 bg-slate-950/75 text-white shadow-lg backdrop-blur transition hover:bg-slate-900"
                                            type="button"
                                            x-on:click.stop="prev()"
                                            aria-label="Tugas sebelumnya"
                                        >
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m15 18-6-6 6-6" />
                                            </svg>
                                        </button>
                                        <button
                                            class="absolute right-2 top-1/2 z-10 inline-flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full border border-white/30 bg-slate-950/75 text-white shadow-lg backdrop-blur transition hover:bg-slate-900"
                                            type="button"
                                            x-on:click.stop="next()"
                                            aria-label="Tugas berikutnya"
                                        >
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m9 18 6-6-6-6" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>

                                @if ($pinnedTasks->count() > 1)
                                    <div class="mt-4 flex justify-center gap-2" role="group" aria-label="Pilih slide tugas">
                                        @foreach ($pinnedTasks as $pinnedTask)
                                            <button
                                                class="h-2 rounded-full transition-all duration-300"
                                                :class="activeSlide === {{ $loop->index }} ? 'w-6 bg-blue-600 dark:bg-white' : 'w-2 bg-slate-400/50 dark:bg-white/40'"
                                                type="button"
                                                x-on:click="goTo({{ $loop->index }})"
                                                x-bind:aria-current="activeSlide === {{ $loop->index }} ? 'true' : 'false'"
                                                aria-label="Tampilkan tugas {{ $loop->iteration }}"
                                            ></button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @else
                            <h2 id="student-task-title">
                                {{ $nextTask?->judul ?? ($totalActiveTasks > 0 ? 'Semua tugas selesai!' : 'Belum ada tugas aktif') }}
                            </h2>
                            @if ($nextTask)
                                <p>
                                    {{ $nextTask->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }}
                                    · Tenggat {{ $nextTask->deadlineInLocalTimezone()->format('d/m/Y H:i') }}
                                    ({{ $nextTask->deadlineInLocalTimezone()->diffForHumans() }})
                                </p>
                                <a
                                    class="student-task-action"
                                    href="{{ route('siswa.pembelajaran', [
                                        'tab' => $nextTask->jenis === 'kelompok' ? 'tugas-kelompok' : 'tugas',
                                        'tugas_id' => $nextTask->getKey(),
                                    ]) }}#tugas-{{ $nextTask->getKey() }}"
                                >
                                    Kerjakan / Lihat Tugas
                                </a>
                            @elseif ($totalActiveTasks > 0)
                                <p>Hebat! Semua tugas aktif sudah dikumpulkan. Pertahankan semangat belajarmu.</p>
                            @else
                                <p>Tidak ada tugas aktif untuk kelas Anda saat ini.</p>
                            @endif
                        @endif
                    </div>

                    @if ($pinnedTasks->isEmpty())
                    <div class="student-task-illustration" aria-hidden="true">
                        <div class="student-task-orbit student-task-orbit-one"></div>
                        <div class="student-task-orbit student-task-orbit-two"></div>
                        <svg viewBox="0 0 220 180" fill="none">
                            <path d="M37 129.5 77.5 82l35.8 22.5L157 56" stroke="#8DB6EA" stroke-width="2" stroke-linecap="round" stroke-dasharray="5 7"/>
                            <circle cx="158" cy="56" r="20" fill="#E4F0FF"/>
                            <path d="m150 56 5.2 5.2L166 49" stroke="#2668B5" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                            <rect x="46" y="65" width="91" height="89" rx="14" fill="white" stroke="#D8E5F4" stroke-width="2"/>
                            <rect x="60" y="82" width="63" height="9" rx="4.5" fill="#DCE8F5"/>
                            <rect x="60" y="101" width="50" height="7" rx="3.5" fill="#E8EFF7"/>
                            <rect x="60" y="117" width="56" height="7" rx="3.5" fill="#E8EFF7"/>
                            <circle cx="63.5" cy="138.5" r="4.5" fill="#BBD5F3"/>
                            <rect x="73" y="135" width="41" height="7" rx="3.5" fill="#E8EFF7"/>
                            <path d="m34 130 21-4 4 21-21 4-4-21Z" fill="#D9EAFE"/>
                            <path d="m39 137 5 5 9-11" stroke="#2668B5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                    @endif
                </section>

                <section class="student-statistics" aria-labelledby="student-statistics-title">
                    <div class="student-section-heading">
                        <div>
                            <span class="student-section-label">Ringkasan</span>
                            <h2 id="student-statistics-title">Statistik belajar</h2>
                        </div>
                    </div>

                    <div class="student-statistics-grid">
                        <article class="student-stat-card">
                            <span class="student-stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z"/>
                                    <path d="M14 4v4h4M9 12h6M9 16h6"/>
                                </svg>
                            </span>
                            <div>
                                <p class="student-stat-label">Total tugas aktif</p>
                                <p class="student-stat-value">{{ $totalActiveTasks }}</p>
                                <p class="student-stat-note">Tugas dengan tenggat yang belum lewat.</p>
                            </div>
                        </article>
                        <article class="student-stat-card">
                            <span class="student-stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="8.5"/>
                                    <path d="M12 7v5l3 2"/>
                                </svg>
                            </span>
                            <div>
                                <p class="student-stat-label">Belum dikumpulkan</p>
                                <p class="student-stat-value">{{ $unsubmittedTaskCount }}</p>
                                <p class="student-stat-note">Tugas aktif yang perlu dikerjakan.</p>
                            </div>
                        </article>
                        <article class="student-stat-card">
                            <span class="student-stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m5 12 4 4L19 6"/>
                                    <circle cx="12" cy="12" r="9"/>
                                </svg>
                            </span>
                            <div>
                                <p class="student-stat-label">Sudah dikumpulkan</p>
                                <p class="student-stat-value">{{ $submittedTaskCount }}</p>
                                <p class="student-stat-note">Dari seluruh tugas aktif.</p>
                            </div>
                        </article>
                        <article class="student-stat-card">
                            <span class="student-stat-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2v-9.5A7.5 7.5 0 0 1 10.5 4H13a8 8 0 0 1 8 7.5Z"/>
                                    <path d="M8 11h.01M12 11h.01M16 11h.01"/>
                                </svg>
                            </span>
                            <div>
                                <p class="student-stat-label">Grup diskusi</p>
                                <p class="student-stat-value">{{ $discussionGroupCount }}</p>
                                <p class="student-stat-note">
                                    {{ $todayScheduleCount }} jadwal pelajaran hari ini.
                                    <a class="student-stat-link" href="{{ route('siswa.jadwal') }}">Lihat jadwal</a>
                                </p>
                            </div>
                        </article>
                    </div>
                </section>

                <p class="student-dashboard-quote">“Belajar lebih teratur, satu langkah setiap hari.”</p>
            </div>
@endsection
