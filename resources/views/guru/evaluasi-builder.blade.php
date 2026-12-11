@extends('layouts.dashboard')

@php
    $isExam = $kategori === 'ujian';
    $categoryTitle = $isExam ? 'Ujian Resmi' : 'Quiz Singkat';
    $categoryShort = $isExam ? 'Ujian' : 'Quiz';
    $accentBorderTop = $isExam ? 'border-t-blue-600' : 'border-t-amber-500';
    $accentBorderLeft = $isExam ? 'border-l-blue-600' : 'border-l-amber-500';
    $accentBadge = $isExam
        ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800'
        : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
    $accentButton = $isExam
        ? 'bg-blue-700 hover:bg-blue-800 focus-visible:outline-blue-600'
        : 'bg-amber-600 hover:bg-amber-700 focus-visible:outline-amber-500';
    $accentTab = $isExam
        ? 'border-blue-600 text-blue-700 dark:border-blue-400 dark:text-blue-300'
        : 'border-amber-500 text-amber-700 dark:border-amber-400 dark:text-amber-300';

    $backUrl = route('guru.konten-mengajar', ['tab' => $kategori, ...$filterQuery]);

    $assignmentData = $assignments->map(fn ($assignment) => [
        'kelas_id' => (string) $assignment->kelas_id,
        'kelas_nama' => $assignment->kelas->nama_kelas,
        'mapel_id' => (string) $assignment->mata_pelajaran_id,
        'mapel_nama' => $assignment->mataPelajaran->nama_mapel,
    ])->values();

    $builderConfig = [
        'mode' => $mode,
        'kategori' => $kategori,
        'activeTab' => $activeBuilderTab,
        'form' => $formState,
        'soals' => $initialQuestions,
        'assignments' => $assignmentData,
    ];
@endphp

@section('title', ($mode === 'edit' ? 'Edit ' : 'Buat ').$categoryShort.' - Nextask')

@section('content')
    <div
        class="mx-auto flex max-w-6xl flex-col gap-5 pb-16"
        x-data="evaluasiBuilder(@js($builderConfig))"
        x-cloak
    >
        {{-- Sticky Top Action Header --}}
        <header class="sticky top-3 z-20 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white/95 p-4 shadow-sm backdrop-blur sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-900/95">
            <div class="flex flex-wrap items-center gap-3">
                <a
                    href="{{ $backUrl }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                >
                    <span aria-hidden="true">←</span>
                    <span>Konten Mengajar</span>
                </a>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border px-2.5 py-1 text-xs font-semibold {{ $accentBadge }}">
                        {{ $categoryTitle }}
                    </span>
                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="form.status_publikasi === 'terbit'
                            ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                            : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'"
                        x-text="form.status_publikasi === 'terbit' ? 'Status: Terbit' : 'Status: Draft'"
                    ></span>
                </div>
                <p class="hidden max-w-xs truncate text-sm font-semibold text-slate-800 md:block dark:text-slate-100" x-text="form.judul || 'Judul {{ $categoryShort }} Belum Diisi'"></p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Live Total Poin Indicator --}}
                <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" data-total-poin-indicator>
                    <span class="text-slate-500 dark:text-slate-400">Total Poin:</span>
                    <span class="text-sm font-bold text-blue-700 dark:text-blue-400" x-text="totalPoints"></span>
                    <span class="text-slate-300 dark:text-slate-600">|</span>
                    <span x-text="`${soals.length} Soal`"></span>
                </div>

                @if ($assignments->isNotEmpty())
                    <button
                        type="button"
                        @click="submitAs('draft')"
                        class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 sm:text-sm dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Simpan Draft
                    </button>
                    <button
                        type="button"
                        @click="submitAs('terbit')"
                        class="rounded-xl px-4 py-2 text-xs font-semibold text-white shadow-sm transition sm:text-sm {{ $accentButton }}"
                    >
                        Terbitkan {{ $categoryShort }}
                    </button>
                @endif
            </div>
        </header>

        {{-- Alerts & Validation Errors --}}
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-200" role="alert">
                <p class="font-semibold">Periksa kembali data {{ strtolower($categoryShort) }} dan kartu soal berikut:</p>
                <ul class="mt-2 list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($assignments->isEmpty())
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200" role="status">
                <h2 class="font-bold">Belum ada kelas mengajar</h2>
                <p class="mt-1 text-sm leading-relaxed">
                    Admin belum menugaskan kelas dan mata pelajaran kepada akun Anda. Silakan hubungi Admin sebelum menyusun {{ strtolower($categoryShort) }}.
                </p>
            </section>
        @endif

        {{-- Google Forms Style Internal Tabs --}}
        <nav class="flex items-center justify-center gap-2 border-b border-slate-200 bg-white px-4 pt-2 rounded-t-2xl shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-label="Tab penyusun evaluasi">
            <button
                type="button"
                @click="activeTab = 'pertanyaan'"
                class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="activeTab === 'pertanyaan'
                    ? '{{ $accentTab }}'
                    : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
            >
                <span>Pertanyaan</span>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300" x-text="soals.length"></span>
            </button>
            <button
                type="button"
                @click="activeTab = 'pengaturan'"
                class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                :class="activeTab === 'pengaturan'
                    ? '{{ $accentTab }}'
                    : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
            >
                <span>Pengaturan</span>
                <span
                    x-show="form.anti_curang"
                    class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300"
                >Anti-Curang</span>
            </button>
            @if ($mode === 'edit')
                <button
                    type="button"
                    @click="activeTab = 'jawaban'"
                    class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition"
                    :class="activeTab === 'jawaban'
                        ? '{{ $accentTab }}'
                        : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                >
                    <span>Jawaban &amp; Nilai Siswa</span>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $attempts->count() }}</span>
                    @if (($attemptStats['perlu_koreksi'] ?? 0) > 0)
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800 dark:bg-amber-900/60 dark:text-amber-200">
                            {{ $attemptStats['perlu_koreksi'] }} perlu koreksi
                        </span>
                    @endif
                </button>
            @endif
        </nav>

        {{-- Main Form (wraps Pertanyaan & Pengaturan tabs so everything submits atomically) --}}
        <form
            x-ref="builderForm"
            method="POST"
            action="{{ $formAction }}"
            enctype="multipart/form-data"
            class="flex flex-col gap-6"
            x-show="activeTab !== 'jawaban'"
        >
            @csrf
            @if ($mode === 'edit')
                @method('PUT')
            @endif

            <input type="hidden" name="from_builder" value="1">
            <input type="hidden" name="status_publikasi" :value="form.status_publikasi">
            <input type="hidden" name="stay_on_builder" :value="stayOnBuilder ? '1' : '0'">

            {{-- TAB 1: PERTANYAAN (Google Forms Card-by-Card Layout) --}}
            <div x-show="activeTab === 'pertanyaan'" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_16rem] lg:items-start">
                <div class="flex flex-col gap-4">
                    {{-- Title Card --}}
                    <section class="rounded-2xl border border-slate-200 border-t-[6px] {{ $accentBorderTop }} bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-col gap-4">
                            <div>
                                <label class="sr-only" for="builder-judul">Judul {{ $categoryShort }}</label>
                                <input
                                    id="builder-judul"
                                    type="text"
                                    name="judul"
                                    x-model="form.judul"
                                    required
                                    maxlength="255"
                                    placeholder="Judul {{ $categoryShort }} (mis. UTS Pemrograman Web)"
                                    class="w-full border-0 border-b-2 border-slate-200 bg-transparent px-0 pb-2 text-2xl font-bold text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none dark:border-slate-700 dark:text-slate-100 dark:placeholder:text-slate-500"
                                >
                            </div>

                            <div>
                                <label class="sr-only" for="builder-deskripsi">Deskripsi / Petunjuk Pengerjaan</label>
                                <textarea
                                    id="builder-deskripsi"
                                    name="deskripsi"
                                    x-model="form.deskripsi"
                                    rows="2"
                                    placeholder="Deskripsi atau petunjuk pengerjaan untuk siswa (opsional)..."
                                    class="w-full resize-y border-0 border-b border-slate-200 bg-transparent px-0 pb-2 text-sm text-slate-600 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none dark:border-slate-700 dark:text-slate-300 dark:placeholder:text-slate-500"
                                ></textarea>
                            </div>

                            {{-- Quick Class/Subject Selector & Settings Summary Strip --}}
                            <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800 dark:bg-slate-950/60">
                                <div class="grid flex-1 gap-2.5 sm:grid-cols-2">
                                    <label class="flex flex-col gap-1 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        Kelas Target
                                        <select
                                            x-model="form.kelas_id"
                                            @change="handleClassChange()"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                        >
                                            <option value="">Pilih kelas...</option>
                                            @foreach ($kelasOptions as $kelasOption)
                                                <option value="{{ $kelasOption->getKey() }}">{{ $kelasOption->nama_kelas }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="flex flex-col gap-1 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        Mata Pelajaran
                                        <select
                                            x-model="form.mata_pelajaran_id"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                        >
                                            <option value="">Pilih mata pelajaran...</option>
                                            <template x-for="item in filteredSubjects" :key="`${item.kelas_id}-${item.mapel_id}`">
                                                <option :value="item.mapel_id" x-text="`${item.kelas_nama} · ${item.mapel_nama}`" :selected="form.mata_pelajaran_id === item.mapel_id"></option>
                                            </template>
                                        </select>
                                    </label>
                                </div>
                                <button
                                    type="button"
                                    @click="activeTab = 'pengaturan'"
                                    class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                >
                                    <span x-text="`${form.durasi_menit || 0} menit`"></span>
                                    <span>·</span>
                                    <span>Atur Jadwal &amp; Keamanan →</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- Question Cards Stack --}}
                    <template x-for="(soal, index) in soals" :key="soal.uid">
                        <article
                            @click="activeIndex = index"
                            :data-question-card="index"
                            class="rounded-2xl border bg-white p-5 transition-all sm:p-6 dark:bg-slate-900"
                            :class="activeIndex === index
                                ? 'border-slate-300 border-l-4 {{ $accentBorderLeft }} shadow-md ring-1 ring-blue-500/10 dark:border-slate-700'
                                : 'border-slate-200 shadow-sm hover:border-slate-300 dark:border-slate-800 dark:hover:border-slate-700'"
                        >
                            {{-- Hidden metadata inputs --}}
                            <input type="hidden" :name="`soals[${index}][id]`" :value="soal.id ?? ''">
                            <input type="hidden" :name="`soals[${index}][urutan]`" :value="index + 1">
                            <input type="hidden" :name="`soals[${index}][existing_gambar_soal]`" :value="soal.gambar_soal ?? ''">
                            <input type="hidden" :name="`soals[${index}][hapus_gambar]`" :value="soal.hapus_gambar ? '1' : '0'">

                            {{-- Card Header: Number, Question Text, Image Upload, Type Selector --}}
                            <div class="flex flex-col gap-4">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="inline-flex h-7 min-w-7 items-center justify-center rounded-lg px-2 text-xs font-bold"
                                            :class="activeIndex === index
                                                ? '{{ $isExam ? 'bg-blue-700 text-white' : 'bg-amber-600 text-white' }}'
                                                : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'"
                                            x-text="`#${index + 1}`"
                                        ></span>
                                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-400" x-text="typeLabel(soal.tipe_soal)"></span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Image Upload Trigger --}}
                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                            <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                                <circle cx="8.5" cy="9.5" r="1.5" />
                                                <path d="m21 15-4.5-4.5L7 20" />
                                            </svg>
                                            <span x-text="soal.gambar_url && !soal.hapus_gambar ? 'Ganti Gambar' : 'Gambar'"></span>
                                            <input
                                                type="file"
                                                accept="image/*"
                                                class="sr-only"
                                                :name="`soals[${index}][gambar_soal]`"
                                                @change="handleImageSelect($event, index)"
                                            >
                                        </label>

                                        {{-- Question Type Dropdown --}}
                                        <select
                                            :name="`soals[${index}][tipe_soal]`"
                                            x-model="soal.tipe_soal"
                                            @change="handleTypeChange(soal)"
                                            aria-label="Tipe soal"
                                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                        >
                                            <option value="pilihan_ganda">Pilihan Ganda</option>
                                            <option value="pilihan_ganda_kompleks">Pilihan Ganda Kompleks</option>
                                            <option value="isian_singkat">Isian Singkat</option>
                                            <option value="esai">Esai / Uraian</option>
                                        </select>
                                    </div>
                                </div>

                                {{-- Question Input --}}
                                <div>
                                    <label class="sr-only" :for="`pertanyaan-${soal.uid}`">Pertanyaan</label>
                                    <textarea
                                        :id="`pertanyaan-${soal.uid}`"
                                        :name="`soals[${index}][pertanyaan]`"
                                        x-model="soal.pertanyaan"
                                        required
                                        rows="2"
                                        placeholder="Tulis pertanyaan di sini..."
                                        class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm leading-relaxed text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:bg-slate-800"
                                    ></textarea>
                                </div>

                                {{-- Image Preview --}}
                                <div
                                    x-show="soal.gambar_url && !soal.hapus_gambar"
                                    class="relative w-fit overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-2 dark:border-slate-700 dark:bg-slate-800"
                                >
                                    <img
                                        :src="soal.gambar_url"
                                        alt="Pratinjau gambar soal"
                                        class="max-h-56 rounded-lg object-contain"
                                    >
                                    <button
                                        type="button"
                                        @click.stop="removeImage(index)"
                                        class="mt-2 inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:bg-slate-900 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                    >
                                        Hapus Gambar
                                    </button>
                                </div>

                                {{-- BODY TYPE 1 & 2: PILIHAN GANDA & PG KOMPLEKS --}}
                                <div x-show="soal.tipe_soal === 'pilihan_ganda' || soal.tipe_soal === 'pilihan_ganda_kompleks'" class="flex flex-col gap-2.5">
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400" x-show="soal.tipe_soal === 'pilihan_ganda'">
                                        Klik lingkaran di kiri untuk menandai <strong class="text-emerald-700 dark:text-emerald-400">1 kunci jawaban benar</strong>.
                                    </p>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400" x-show="soal.tipe_soal === 'pilihan_ganda_kompleks'">
                                        Centang kotak di kiri untuk menandai <strong class="text-emerald-700 dark:text-emerald-400">satu atau lebih jawaban benar</strong>.
                                    </p>

                                    <template x-for="(opsi, optIdx) in soal.opsi_jawaban" :key="`${soal.uid}-opt-${optIdx}`">
                                        <div
                                            class="flex items-center gap-2.5 rounded-xl border px-3 py-2 transition"
                                            :class="isKeySelected(soal, opsi.kode)
                                                ? 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-700 dark:bg-emerald-950/30'
                                                : 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900'"
                                        >
                                            {{-- Single Choice Radio Selector --}}
                                            <button
                                                x-show="soal.tipe_soal === 'pilihan_ganda'"
                                                type="button"
                                                @click.stop="setSingleKey(soal, opsi.kode)"
                                                :aria-label="`Tandai opsi ${opsi.kode} sebagai kunci jawaban`"
                                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition"
                                                :class="isKeySelected(soal, opsi.kode)
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-slate-300 bg-white hover:border-blue-500 dark:border-slate-600 dark:bg-slate-800'"
                                            >
                                                <span x-show="isKeySelected(soal, opsi.kode)" class="h-2 w-2 rounded-full bg-white"></span>
                                            </button>

                                            {{-- Complex Choice Checkbox Selector --}}
                                            <button
                                                x-show="soal.tipe_soal === 'pilihan_ganda_kompleks'"
                                                type="button"
                                                @click.stop="toggleComplexKey(soal, opsi.kode)"
                                                :aria-label="`Tandai opsi ${opsi.kode} sebagai kunci jawaban kompleks`"
                                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border-2 transition"
                                                :class="isKeySelected(soal, opsi.kode)
                                                    ? 'border-emerald-600 bg-emerald-600 text-white'
                                                    : 'border-slate-300 bg-white hover:border-blue-500 dark:border-slate-600 dark:bg-slate-800'"
                                            >
                                                <svg x-show="isKeySelected(soal, opsi.kode)" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.3a1 1 0 0 1-1.42 0l-3.75-3.78a1 1 0 1 1 1.42-1.41l3.04 3.065 6.54-6.583a1 1 0 0 1 1.414-.006Z" clip-rule="evenodd" />
                                                </svg>
                                            </button>

                                            <span class="w-5 shrink-0 text-center text-xs font-bold text-slate-500 dark:text-slate-400" x-text="`${opsi.kode}.`"></span>

                                            <input type="hidden" :name="`soals[${index}][opsi_jawaban][${optIdx}][kode]`" :value="opsi.kode">
                                            <input
                                                type="text"
                                                :name="`soals[${index}][opsi_jawaban][${optIdx}][teks]`"
                                                x-model="opsi.teks"
                                                :required="soal.tipe_soal === 'pilihan_ganda' || soal.tipe_soal === 'pilihan_ganda_kompleks'"
                                                :placeholder="`Tulis opsi ${opsi.kode}...`"
                                                class="min-w-0 flex-1 bg-transparent text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-500"
                                            >

                                            <span
                                                x-show="isKeySelected(soal, opsi.kode)"
                                                class="hidden shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 sm:inline-block dark:bg-emerald-900/60 dark:text-emerald-200"
                                            >Kunci Benar</span>

                                            <button
                                                type="button"
                                                x-show="soal.opsi_jawaban.length > 2"
                                                @click.stop="removeOption(soal, optIdx)"
                                                title="Hapus opsi"
                                                class="rounded-lg px-2 py-1 text-sm font-bold text-slate-400 hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-950/60 dark:hover:text-rose-300"
                                            >×</button>
                                        </div>
                                    </template>

                                    <div class="flex items-center justify-between pt-1">
                                        <button
                                            type="button"
                                            x-show="soal.opsi_jawaban.length < 5"
                                            @click.stop="addOption(soal)"
                                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-blue-950/60"
                                        >
                                            <span>＋ Tambah Opsi</span>
                                        </button>
                                        <span class="text-xs text-slate-400" x-text="`Kunci terpilih: ${soal.kunci_jawaban.join(', ') || 'Belum dipilih'}`"></span>
                                    </div>

                                    {{-- Hidden inputs submitting selected keys for PG & PG Kompleks --}}
                                    <template x-if="soal.tipe_soal === 'pilihan_ganda' || soal.tipe_soal === 'pilihan_ganda_kompleks'">
                                        <div class="hidden">
                                            <template x-for="(keyCode, kIdx) in soal.kunci_jawaban" :key="`${soal.uid}-key-${kIdx}`">
                                                <input type="hidden" :name="`soals[${index}][kunci_jawaban][${kIdx}]`" :value="keyCode">
                                            </template>
                                        </div>
                                    </template>
                                </div>

                                {{-- BODY TYPE 3: ISIAN SINGKAT --}}
                                <div x-show="soal.tipe_soal === 'isian_singkat'" class="flex flex-col gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Kata Kunci Jawaban Benar (Otomatis)
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        Tambahkan satu atau beberapa variasi jawaban yang dianggap benar (pencocokan tidak membedakan huruf kapital).
                                    </p>

                                    <template x-if="soal.tipe_soal === 'isian_singkat'">
                                        <div class="flex flex-col gap-2">
                                            <template x-for="(keyword, kIdx) in soal.kunci_jawaban" :key="`${soal.uid}-kw-${kIdx}`">
                                                <div class="flex items-center gap-2">
                                                    <input
                                                        type="text"
                                                        :name="`soals[${index}][kunci_jawaban][${kIdx}]`"
                                                        x-model="soal.kunci_jawaban[kIdx]"
                                                        required
                                                        placeholder="Contoh: Ir. Soekarno"
                                                        class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                    >
                                                    <button
                                                        type="button"
                                                        x-show="soal.kunci_jawaban.length > 1"
                                                        @click.stop="soal.kunci_jawaban.splice(kIdx, 1)"
                                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-slate-700 dark:bg-slate-900 dark:text-rose-300"
                                                    >Hapus</button>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <button
                                        type="button"
                                        @click.stop="soal.kunci_jawaban.push('')"
                                        class="w-fit rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-blue-950/60"
                                    >＋ Tambah Variasi Kata Kunci</button>
                                </div>

                                {{-- BODY TYPE 4: ESAI / URAIAN --}}
                                <div x-show="soal.tipe_soal === 'esai'" class="flex flex-col gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/40">
                                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                                        <span>Area teks jawaban uraian siswa (koreksi manual oleh guru).</span>
                                        <span class="rounded-full bg-violet-50 px-2.5 py-0.5 font-semibold text-violet-700 dark:bg-violet-950/60 dark:text-violet-300">Koreksi Manual</span>
                                    </div>
                                    <template x-if="soal.tipe_soal === 'esai'">
                                        <label class="flex flex-col gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            Pedoman Jawaban / Rubrik Penilaian (Opsional)
                                            <textarea
                                                :name="`soals[${index}][kunci_jawaban][0]`"
                                                x-model="soal.kunci_jawaban[0]"
                                                rows="2"
                                                placeholder="Tuliskan poin-poin penting yang harus ada pada jawaban siswa..."
                                                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-normal text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                            ></textarea>
                                        </label>
                                    </template>
                                </div>

                                {{-- Pembahasan Toggle Drawer --}}
                                <div x-show="soal.showPembahasan" class="rounded-xl border border-blue-100 bg-blue-50/50 p-3.5 dark:border-blue-900/60 dark:bg-blue-950/30">
                                    <label class="flex flex-col gap-1.5 text-xs font-semibold text-blue-900 dark:text-blue-200">
                                        Pembahasan / Penjelasan Jawaban Benar
                                        <textarea
                                            :name="`soals[${index}][pembahasan]`"
                                            x-model="soal.pembahasan"
                                            rows="2"
                                            placeholder="Jelaskan mengapa jawaban tersebut benar (ditampilkan jika opsi pembahasan aktif)..."
                                            class="rounded-xl border border-blue-200 bg-white px-3 py-2 text-sm font-normal text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none dark:border-blue-800 dark:bg-slate-900 dark:text-slate-100"
                                        ></textarea>
                                    </label>
                                </div>

                                {{-- Card Footer Actions --}}
                                <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5 dark:border-slate-800">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            <span>Bobot:</span>
                                            <input
                                                type="number"
                                                min="1"
                                                max="1000"
                                                required
                                                :name="`soals[${index}][bobot_nilai]`"
                                                x-model.number="soal.bobot_nilai"
                                                class="w-20 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                            >
                                            <span class="text-slate-400">poin</span>
                                        </label>

                                        <button
                                            type="button"
                                            @click.stop="soal.showPembahasan = !soal.showPembahasan"
                                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition"
                                            :class="soal.showPembahasan
                                                ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'
                                                : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                                        >
                                            <span>💡 Pembahasan</span>
                                        </button>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click.stop="moveQuestion(index, -1)"
                                            :disabled="index === 0"
                                            title="Pindah ke atas"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >↑</button>
                                        <button
                                            type="button"
                                            @click.stop="moveQuestion(index, 1)"
                                            :disabled="index === soals.length - 1"
                                            title="Pindah ke bawah"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >↓</button>
                                        <button
                                            type="button"
                                            @click.stop="duplicateQuestion(index)"
                                            title="Duplikat soal"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >Duplikat</button>
                                        <button
                                            type="button"
                                            @click.stop="removeQuestion(index)"
                                            :disabled="soals.length <= 1"
                                            title="Hapus soal"
                                            class="rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-rose-800 dark:text-rose-300 dark:hover:bg-rose-950/60"
                                        >Hapus</button>

                                        <span class="mx-1 h-4 border-l border-slate-200 dark:border-slate-700" aria-hidden="true"></span>

                                        {{-- Wajib Diisi Switch --}}
                                        <input type="hidden" :name="`soals[${index}][wajib_diisi]`" :value="soal.wajib_diisi ? '1' : '0'">
                                        <button
                                            type="button"
                                            role="switch"
                                            :aria-checked="soal.wajib_diisi ? 'true' : 'false'"
                                            @click.stop="soal.wajib_diisi = !soal.wajib_diisi"
                                            class="inline-flex items-center gap-2 rounded-lg px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                        >
                                            <span>Wajib</span>
                                            <span
                                                class="relative inline-flex h-5 w-9 items-center rounded-full transition"
                                                :class="soal.wajib_diisi ? 'bg-blue-600' : 'bg-slate-300 dark:bg-slate-600'"
                                            >
                                                <span
                                                    class="inline-block h-3.5 w-3.5 rounded-full bg-white! transition-transform"
                                                    :class="soal.wajib_diisi ? 'translate-x-4.5' : 'translate-x-1'"
                                                ></span>
                                            </span>
                                        </button>
                                    </div>
                                </footer>
                            </div>
                        </article>
                    </template>

                    {{-- Bottom Quick Add Question Button --}}
                    <button
                        type="button"
                        @click="addQuestion('pilihan_ganda', soals.length - 1)"
                        class="flex items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 bg-white/70 py-4 text-sm font-semibold text-slate-600 transition hover:border-blue-400 hover:bg-blue-50/40 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-300 dark:hover:border-blue-600 dark:hover:text-blue-300"
                    >
                        <span class="text-lg leading-none">＋</span>
                        <span>Tambah Pertanyaan Baru</span>
                    </button>
                </div>

                {{-- Floating Right Toolbar (Desktop Sticky) --}}
                <aside class="flex flex-col gap-4 lg:sticky lg:top-24">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Tambah Kartu Soal</p>
                        <div class="mt-3 flex flex-col gap-2">
                            <button
                                type="button"
                                @click="addQuestion('pilihan_ganda', activeIndex)"
                                class="flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition {{ $accentButton }}"
                            >
                                <span>＋ Tambah Pertanyaan</span>
                            </button>
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <button
                                    type="button"
                                    @click="addQuestion('pilihan_ganda', activeIndex)"
                                    class="rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >+ PG</button>
                                <button
                                    type="button"
                                    @click="addQuestion('pilihan_ganda_kompleks', activeIndex)"
                                    class="rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >+ PG Kompleks</button>
                                <button
                                    type="button"
                                    @click="addQuestion('isian_singkat', activeIndex)"
                                    class="rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >+ Isian</button>
                                <button
                                    type="button"
                                    @click="addQuestion('esai', activeIndex)"
                                    class="rounded-xl border border-slate-200 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800"
                                >+ Esai</button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Ringkasan Soal</p>
                        <dl class="mt-3 flex flex-col gap-2 text-xs">
                            <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                                <dt>Total Kartu Soal</dt>
                                <dd class="font-bold text-slate-900 dark:text-slate-100" x-text="soals.length"></dd>
                            </div>
                            <div class="flex items-center justify-between text-slate-600 dark:text-slate-300">
                                <dt>Total Bobot Poin</dt>
                                <dd class="font-bold text-blue-700 dark:text-blue-400" x-text="`${totalPoints} poin`"></dd>
                            </div>
                            <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                                <dt>Pilihan Ganda</dt>
                                <dd x-text="countByType('pilihan_ganda')"></dd>
                            </div>
                            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                                <dt>PG Kompleks</dt>
                                <dd x-text="countByType('pilihan_ganda_kompleks')"></dd>
                            </div>
                            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                                <dt>Isian Singkat</dt>
                                <dd x-text="countByType('isian_singkat')"></dd>
                            </div>
                            <div class="flex items-center justify-between text-slate-500 dark:text-slate-400">
                                <dt>Esai / Uraian</dt>
                                <dd x-text="countByType('esai')"></dd>
                            </div>
                        </dl>
                    </div>
                </aside>
            </div>

            {{-- TAB 2: PENGATURAN --}}
            <div x-show="activeTab === 'pengaturan'" class="mx-auto grid w-full max-w-4xl gap-6 md:grid-cols-2">
                <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Kelas, Mapel &amp; Jadwal</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tentukan kelas target, jadwal akses, dan durasi pengerjaan.</p>
                    </div>

                    <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Kelas Ampuan
                        <select
                            name="kelas_id"
                            x-model="form.kelas_id"
                            @change="handleClassChange()"
                            required
                            class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">Pilih kelas</option>
                            @foreach ($kelasOptions as $kelasOption)
                                <option value="{{ $kelasOption->getKey() }}">{{ $kelasOption->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Mata Pelajaran
                        <select
                            name="mata_pelajaran_id"
                            x-model="form.mata_pelajaran_id"
                            required
                            class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                        >
                            <option value="">Pilih mata pelajaran</option>
                            <template x-for="item in filteredSubjects" :key="`set-${item.kelas_id}-${item.mapel_id}`">
                                <option :value="item.mapel_id" x-text="`${item.kelas_nama} · ${item.mapel_nama}`" :selected="form.mata_pelajaran_id === item.mapel_id"></option>
                            </template>
                        </select>
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            Waktu Mulai
                            <input
                                type="datetime-local"
                                name="waktu_mulai"
                                x-model="form.waktu_mulai"
                                required
                                class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            Waktu Selesai
                            <input
                                type="datetime-local"
                                name="waktu_selesai"
                                x-model="form.waktu_selesai"
                                required
                                class="rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                        </label>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            Durasi Pengerjaan (menit)
                            <input
                                type="number"
                                name="durasi_menit"
                                x-model.number="form.durasi_menit"
                                min="1"
                                max="1440"
                                required
                                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                            Status Publikasi
                            <select
                                x-model="form.status_publikasi"
                                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-normal text-slate-800 outline-none focus:border-blue-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                            >
                                <option value="terbit">Terbit (Aktif sesuai jadwal)</option>
                                <option value="draft">Draft (Belum tampil di siswa)</option>
                            </select>
                        </label>
                    </div>
                </section>

                <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Pengacakan, Anti-Curang &amp; Hasil</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Atur keamanan ujian dan informasi yang dilihat siswa setelah selesai.</p>
                    </div>

                    {{-- Switch: Acak Urutan Soal --}}
                    <input type="hidden" name="acak_soal" :value="form.acak_soal ? '1' : '0'">
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Acak Urutan Soal</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Setiap siswa menerima urutan soal yang berbeda.</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.acak_soal ? 'true' : 'false'"
                            @click="form.acak_soal = !form.acak_soal"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="form.acak_soal ? 'bg-blue-600' : 'bg-slate-300 dark:bg-slate-600'"
                        >
                            <span class="inline-block h-4 w-4 rounded-full bg-white! transition-transform" :class="form.acak_soal ? 'translate-x-6' : 'translate-x-1'"></span>
                        </button>
                    </div>

                    {{-- Switch: Acak Opsi Jawaban --}}
                    <input type="hidden" name="acak_opsi" :value="form.acak_opsi ? '1' : '0'">
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Acak Opsi Jawaban</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Mengacak urutan pilihan A–E pada soal pilihan ganda.</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.acak_opsi ? 'true' : 'false'"
                            @click="form.acak_opsi = !form.acak_opsi"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="form.acak_opsi ? 'bg-blue-600' : 'bg-slate-300 dark:bg-slate-600'"
                        >
                            <span class="inline-block h-4 w-4 rounded-full bg-white! transition-transform" :class="form.acak_opsi ? 'translate-x-6' : 'translate-x-1'"></span>
                        </button>
                    </div>

                    {{-- Switch: Deteksi Pindah Tab (Anti-Curang) --}}
                    <input type="hidden" name="anti_curang" :value="form.anti_curang ? '1' : '0'">
                    <div class="flex flex-col gap-3 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Deteksi Pindah Tab (Anti-Curang)</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Catat pelanggaran jika siswa berpindah tab/jendela.</p>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="form.anti_curang ? 'true' : 'false'"
                                @click="form.anti_curang = !form.anti_curang"
                                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                                :class="form.anti_curang ? 'bg-rose-600' : 'bg-slate-300 dark:bg-slate-600'"
                            >
                                <span class="inline-block h-4 w-4 rounded-full bg-white! transition-transform" :class="form.anti_curang ? 'translate-x-6' : 'translate-x-1'"></span>
                            </button>
                        </div>

                        <label x-show="form.anti_curang" class="flex items-center justify-between gap-3 rounded-lg bg-rose-50/70 px-3 py-2 text-xs font-semibold text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                            <span>Batas maksimal pindah tab:</span>
                            <div class="flex items-center gap-1.5">
                                <input
                                    type="number"
                                    name="batas_pindah_tab"
                                    x-model.number="form.batas_pindah_tab"
                                    :disabled="!form.anti_curang"
                                    min="1"
                                    max="50"
                                    class="w-16 rounded-lg border border-rose-200 bg-white px-2 py-1 text-center text-xs font-bold text-slate-900 dark:border-rose-800 dark:bg-slate-900 dark:text-slate-100"
                                >
                                <span>kali</span>
                            </div>
                        </label>
                    </div>

                    {{-- Switch: Tampilkan Nilai --}}
                    <input type="hidden" name="tampilkan_nilai" :value="form.tampilkan_nilai ? '1' : '0'">
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Tampilkan Nilai Setelah Selesai</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Siswa langsung melihat skor akhir setelah mengirim jawaban.</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.tampilkan_nilai ? 'true' : 'false'"
                            @click="form.tampilkan_nilai = !form.tampilkan_nilai"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="form.tampilkan_nilai ? 'bg-blue-600' : 'bg-slate-300 dark:bg-slate-600'"
                        >
                            <span class="inline-block h-4 w-4 rounded-full bg-white! transition-transform" :class="form.tampilkan_nilai ? 'translate-x-6' : 'translate-x-1'"></span>
                        </button>
                    </div>

                    {{-- Switch: Tampilkan Pembahasan --}}
                    <input type="hidden" name="tampilkan_pembahasan" :value="form.tampilkan_pembahasan ? '1' : '0'">
                    <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 p-3.5 dark:border-slate-800">
                        <div>
                            <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">Tampilkan Kunci &amp; Pembahasan</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Izinkan siswa meninjau kunci &amp; pembahasan setelah selesai.</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.tampilkan_pembahasan ? 'true' : 'false'"
                            @click="form.tampilkan_pembahasan = !form.tampilkan_pembahasan"
                            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition"
                            :class="form.tampilkan_pembahasan ? 'bg-blue-600' : 'bg-slate-300 dark:bg-slate-600'"
                        >
                            <span class="inline-block h-4 w-4 rounded-full bg-white! transition-transform" :class="form.tampilkan_pembahasan ? 'translate-x-6' : 'translate-x-1'"></span>
                        </button>
                    </div>
                </section>
            </div>
        </form>

        {{-- TAB 3: JAWABAN & NILAI SISWA (Edit Mode Only - Separate forms per attempt) --}}
        @if ($mode === 'edit' && $evaluasi)
            <section x-show="activeTab === 'jawaban'" class="flex flex-col gap-5">
                {{-- Summary Stats --}}
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Peserta</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">{{ $attemptStats['total'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Perlu Koreksi Esai</p>
                        <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $attemptStats['perlu_koreksi'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Rata-Rata Skor</p>
                        <p class="mt-1 text-2xl font-bold text-blue-700 dark:text-blue-400">{{ $attemptStats['rata_rata'] }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">Skor Tertinggi</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700 dark:text-emerald-400">{{ $attemptStats['tertinggi'] }}</p>
                    </div>
                </div>

                @php
                    $essayQuestions = $evaluasi->soalEvaluasis->where('tipe_soal', \App\Models\SoalEvaluasi::TIPE_ESAI)->values();
                @endphp

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <header class="border-b border-slate-100 p-5 dark:border-slate-800">
                        <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Daftar Jawaban &amp; Koreksi Manual Esai</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Skor Pilihan Ganda, PG Kompleks, dan Isian Singkat dihitung otomatis; gunakan tombol Koreksi Esai untuk menilai soal uraian.
                        </p>
                    </header>

                    @if ($attempts->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                            Belum ada siswa yang mengerjakan {{ strtolower($categoryShort) }} ini.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($attempts as $attempt)
                                @php
                                    $answersBySoal = $attempt->jawabanEvaluasis->keyBy('soal_evaluasi_id');
                                    $statusBadge = match ($attempt->status) {
                                        'dinilai' => ['label' => 'Sudah Dinilai', 'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'],
                                        'perlu_koreksi' => ['label' => 'Perlu Koreksi Esai', 'class' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'],
                                        'sedang_dikerjakan' => ['label' => 'Sedang Mengerjakan', 'class' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300'],
                                        default => ['label' => 'Selesai', 'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'],
                                    };
                                @endphp
                                <div x-data="{ openCorrection: false }" class="p-5">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex flex-col gap-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $attempt->siswaProfile->user->name }}</h3>
                                                <span class="text-xs text-slate-500 dark:text-slate-400">NISN {{ $attempt->siswaProfile->nisn }}</span>
                                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadge['class'] }}">
                                                    {{ $statusBadge['label'] }}
                                                </span>
                                                @if ($evaluasi->batas_pindah_tab !== null)
                                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $attempt->jumlah_pindah_tab >= $evaluasi->batas_pindah_tab ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                                        Pindah Tab: {{ $attempt->jumlah_pindah_tab }}/{{ $evaluasi->batas_pindah_tab }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                                Selesai: {{ $attempt->waktu_selesai?->format('d/m/Y H:i') ?? 'Belum selesai' }}
                                                · Skor Otomatis: <strong class="text-slate-700 dark:text-slate-200">{{ $attempt->skor_otomatis }}</strong>
                                                · Skor Esai: <strong class="text-slate-700 dark:text-slate-200">{{ $attempt->skor_esai }}</strong>
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <div class="text-right">
                                                <span class="block text-[11px] font-semibold uppercase text-slate-400">Total Skor</span>
                                                <span class="text-lg font-bold text-blue-700 dark:text-blue-400">{{ $attempt->total_skor }}</span>
                                            </div>
                                            @if ($essayQuestions->isNotEmpty())
                                                <button
                                                    type="button"
                                                    @click="openCorrection = !openCorrection"
                                                    class="rounded-xl border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-300"
                                                >
                                                    <span x-text="openCorrection ? 'Tutup Koreksi' : 'Koreksi Esai'"></span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($essayQuestions->isNotEmpty())
                                        <form
                                            x-show="openCorrection"
                                            method="POST"
                                            action="{{ route('guru.konten-mengajar.evaluasi.koreksi', ['evaluasi' => $evaluasi, 'hasilEvaluasi' => $attempt, ...$filterQuery]) }}"
                                            class="mt-4 flex flex-col gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            @foreach ($essayQuestions as $essayQuestion)
                                                @php
                                                    $studentAnswer = $answersBySoal->get($essayQuestion->getKey());
                                                    $answerText = is_array($studentAnswer?->jawaban_siswa)
                                                        ? implode("\n", $studentAnswer->jawaban_siswa)
                                                        : ($studentAnswer?->jawaban_siswa ?? '');
                                                    $rubricText = is_array($essayQuestion->kunci_jawaban)
                                                        ? implode('; ', $essayQuestion->kunci_jawaban)
                                                        : '';
                                                @endphp
                                                <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-900">
                                                    <div class="flex items-start justify-between gap-3">
                                                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                                            Soal #{{ $essayQuestion->urutan }}: {{ $essayQuestion->pertanyaan }}
                                                        </p>
                                                        <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                            Maks {{ $essayQuestion->bobot_nilai }} poin
                                                        </span>
                                                    </div>

                                                    @if ($rubricText !== '')
                                                        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
                                                            <strong>Pedoman:</strong> {{ $rubricText }}
                                                        </p>
                                                    @endif

                                                    <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                        {{ $answerText !== '' ? $answerText : 'Siswa tidak mengisi jawaban.' }}
                                                    </div>

                                                    @if ($studentAnswer)
                                                        <div class="mt-3 grid gap-3 sm:grid-cols-[10rem_1fr]">
                                                            <label class="flex flex-col gap-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                                Skor (0–{{ $essayQuestion->bobot_nilai }})
                                                                <input
                                                                    type="number"
                                                                    name="scores[{{ $studentAnswer->getKey() }}][skor_diperoleh]"
                                                                    min="0"
                                                                    max="{{ $essayQuestion->bobot_nilai }}"
                                                                    required
                                                                    value="{{ $studentAnswer->skor_diperoleh ?? 0 }}"
                                                                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                                                >
                                                            </label>
                                                            <label class="flex flex-col gap-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                                Catatan Koreksi (Opsional)
                                                                <input
                                                                    type="text"
                                                                    name="scores[{{ $studentAnswer->getKey() }}][catatan_koreksi]"
                                                                    value="{{ $studentAnswer->catatan_koreksi }}"
                                                                    placeholder="Umpan balik singkat untuk jawaban esai ini..."
                                                                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-normal text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                                                >
                                                            </label>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach

                                            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                                                <label class="flex flex-1 flex-col gap-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                                    Catatan Umum Guru (Opsional)
                                                    <input
                                                        type="text"
                                                        name="catatan_guru"
                                                        value="{{ $attempt->catatan_guru }}"
                                                        placeholder="Catatan keseluruhan untuk siswa..."
                                                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-normal text-slate-800 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                                    >
                                                </label>
                                                <button
                                                    type="submit"
                                                    class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-emerald-700"
                                                >
                                                    Simpan Koreksi Esai
                                                </button>
                                            </div>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </section>
        @endif
    </div>

    <script>
        window.evaluasiBuilder = (config) => ({
            activeTab: config.activeTab || 'pertanyaan',
            activeIndex: 0,
            stayOnBuilder: false,
            uidCounter: 1000,
            form: { ...config.form },
            assignments: config.assignments || [],
            soals: (config.soals || []).map((item, idx) => ({
                ...item,
                uid: item.uid || `q-init-${idx + 1}`,
                opsi_jawaban: Array.isArray(item.opsi_jawaban) && item.opsi_jawaban.length
                    ? item.opsi_jawaban
                    : [
                        { kode: 'A', teks: '' },
                        { kode: 'B', teks: '' },
                        { kode: 'C', teks: '' },
                        { kode: 'D', teks: '' },
                    ],
                kunci_jawaban: Array.isArray(item.kunci_jawaban) ? [...item.kunci_jawaban] : [],
                bobot_nilai: Number(item.bobot_nilai || 10),
                wajib_diisi: item.wajib_diisi !== undefined ? Boolean(item.wajib_diisi) : true,
                showPembahasan: Boolean(item.showPembahasan || item.pembahasan),
                hapus_gambar: Boolean(item.hapus_gambar),
            })),

            get totalPoints() {
                return this.soals.reduce((sum, soal) => sum + (Number(soal.bobot_nilai) || 0), 0);
            },

            get filteredSubjects() {
                if (!this.form.kelas_id) {
                    return this.assignments;
                }
                return this.assignments.filter((item) => item.kelas_id === String(this.form.kelas_id));
            },

            handleClassChange() {
                const valid = this.filteredSubjects.some((item) => item.mapel_id === String(this.form.mata_pelajaran_id));
                if (!valid) {
                    this.form.mata_pelajaran_id = this.filteredSubjects.length === 1
                        ? this.filteredSubjects[0].mapel_id
                        : '';
                }
            },

            countByType(type) {
                return this.soals.filter((soal) => soal.tipe_soal === type).length;
            },

            typeLabel(type) {
                const labels = {
                    pilihan_ganda: 'Pilihan Ganda',
                    pilihan_ganda_kompleks: 'PG Kompleks',
                    isian_singkat: 'Isian Singkat',
                    esai: 'Esai / Uraian',
                };
                return labels[type] || type;
            },

            nextUid() {
                this.uidCounter += 1;
                return `q-dyn-${Date.now()}-${this.uidCounter}`;
            },

            createEmptyQuestion(type = 'pilihan_ganda') {
                const defaultKeys = {
                    pilihan_ganda: ['A'],
                    pilihan_ganda_kompleks: ['A'],
                    isian_singkat: [''],
                    esai: [''],
                };

                return {
                    uid: this.nextUid(),
                    id: null,
                    urutan: this.soals.length + 1,
                    tipe_soal: type,
                    pertanyaan: '',
                    gambar_soal: null,
                    gambar_url: null,
                    hapus_gambar: false,
                    opsi_jawaban: [
                        { kode: 'A', teks: '' },
                        { kode: 'B', teks: '' },
                        { kode: 'C', teks: '' },
                        { kode: 'D', teks: '' },
                    ],
                    kunci_jawaban: [...(defaultKeys[type] || [])],
                    pembahasan: '',
                    bobot_nilai: 10,
                    wajib_diisi: true,
                    showPembahasan: false,
                };
            },

            addQuestion(type = 'pilihan_ganda', afterIndex = null) {
                const insertAt = afterIndex !== null && afterIndex >= 0 && afterIndex < this.soals.length
                    ? afterIndex + 1
                    : this.soals.length;

                this.soals.splice(insertAt, 0, this.createEmptyQuestion(type));
                this.activeIndex = insertAt;
                this.activeTab = 'pertanyaan';

                this.$nextTick(() => {
                    const card = document.querySelector(`[data-question-card="${insertAt}"]`);
                    card?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                });
            },

            duplicateQuestion(index) {
                const source = this.soals[index];
                if (!source) {
                    return;
                }

                const copy = {
                    ...JSON.parse(JSON.stringify(source)),
                    uid: this.nextUid(),
                    id: null,
                    gambar_soal: null,
                    gambar_url: null,
                    hapus_gambar: false,
                };

                this.soals.splice(index + 1, 0, copy);
                this.activeIndex = index + 1;
            },

            moveQuestion(index, delta) {
                const target = index + delta;
                if (target < 0 || target >= this.soals.length) {
                    return;
                }

                const [moved] = this.soals.splice(index, 1);
                this.soals.splice(target, 0, moved);
                this.activeIndex = target;
            },

            removeQuestion(index) {
                if (this.soals.length <= 1) {
                    return;
                }

                this.soals.splice(index, 1);
                this.activeIndex = Math.max(0, Math.min(this.activeIndex, this.soals.length - 1));
            },

            handleTypeChange(soal) {
                if (soal.tipe_soal === 'pilihan_ganda') {
                    if (!Array.isArray(soal.opsi_jawaban) || soal.opsi_jawaban.length < 2) {
                        soal.opsi_jawaban = [
                            { kode: 'A', teks: '' },
                            { kode: 'B', teks: '' },
                            { kode: 'C', teks: '' },
                            { kode: 'D', teks: '' },
                        ];
                    }
                    const validCodes = soal.opsi_jawaban.map((opt) => opt.kode);
                    const firstValid = soal.kunci_jawaban.find((code) => validCodes.includes(code));
                    soal.kunci_jawaban = [firstValid || validCodes[0]];
                } else if (soal.tipe_soal === 'pilihan_ganda_kompleks') {
                    if (!Array.isArray(soal.opsi_jawaban) || soal.opsi_jawaban.length < 2) {
                        soal.opsi_jawaban = [
                            { kode: 'A', teks: '' },
                            { kode: 'B', teks: '' },
                            { kode: 'C', teks: '' },
                            { kode: 'D', teks: '' },
                        ];
                    }
                    const validCodes = soal.opsi_jawaban.map((opt) => opt.kode);
                    const filtered = soal.kunci_jawaban.filter((code) => validCodes.includes(code));
                    soal.kunci_jawaban = filtered.length ? filtered : [validCodes[0]];
                } else if (soal.tipe_soal === 'isian_singkat') {
                    if (!Array.isArray(soal.kunci_jawaban) || !soal.kunci_jawaban.length || ['A', 'B', 'C', 'D', 'E'].includes(soal.kunci_jawaban[0])) {
                        soal.kunci_jawaban = [''];
                    }
                } else if (soal.tipe_soal === 'esai') {
                    soal.kunci_jawaban = [typeof soal.kunci_jawaban[0] === 'string' && !['A', 'B', 'C', 'D', 'E'].includes(soal.kunci_jawaban[0]) ? soal.kunci_jawaban[0] : ''];
                }
            },

            isKeySelected(soal, code) {
                return Array.isArray(soal.kunci_jawaban) && soal.kunci_jawaban.includes(code);
            },

            setSingleKey(soal, code) {
                soal.kunci_jawaban = [code];
            },

            toggleComplexKey(soal, code) {
                if (!Array.isArray(soal.kunci_jawaban)) {
                    soal.kunci_jawaban = [];
                }
                const idx = soal.kunci_jawaban.indexOf(code);
                if (idx >= 0) {
                    if (soal.kunci_jawaban.length > 1) {
                        soal.kunci_jawaban.splice(idx, 1);
                    }
                } else {
                    soal.kunci_jawaban.push(code);
                }
            },

            addOption(soal) {
                const codes = ['A', 'B', 'C', 'D', 'E'];
                if (soal.opsi_jawaban.length >= codes.length) {
                    return;
                }
                soal.opsi_jawaban.push({
                    kode: codes[soal.opsi_jawaban.length],
                    teks: '',
                });
            },

            removeOption(soal, optIdx) {
                if (soal.opsi_jawaban.length <= 2) {
                    return;
                }

                const codes = ['A', 'B', 'C', 'D', 'E'];
                const oldCodes = soal.opsi_jawaban.map((o) => o.kode);
                const removedCode = oldCodes[optIdx];
                soal.opsi_jawaban.splice(optIdx, 1);

                const codeMap = {};
                soal.opsi_jawaban.forEach((opt, i) => {
                    const newCode = codes[i];
                    codeMap[opt.kode] = newCode;
                    opt.kode = newCode;
                });

                soal.kunci_jawaban = soal.kunci_jawaban
                    .filter((key) => key !== removedCode)
                    .map((key) => codeMap[key])
                    .filter(Boolean);

                if (soal.kunci_jawaban.length === 0 && soal.opsi_jawaban.length > 0) {
                    soal.kunci_jawaban = [soal.opsi_jawaban[0].kode];
                }
            },

            handleImageSelect(event, index) {
                const file = event.target.files?.[0];
                if (!file) {
                    return;
                }
                this.soals[index].gambar_url = URL.createObjectURL(file);
                this.soals[index].hapus_gambar = false;
            },

            removeImage(index) {
                this.soals[index].gambar_url = null;
                this.soals[index].hapus_gambar = true;
                const input = document.querySelector(`input[name="soals[${index}][gambar_soal]"]`);
                if (input) {
                    input.value = '';
                }
            },

            submitAs(status) {
                this.form.status_publikasi = status;
                this.stayOnBuilder = status === 'draft';

                this.$nextTick(() => {
                    const formEl = this.$refs.builderForm;
                    if (!formEl) {
                        return;
                    }

                    if (!this.form.kelas_id || !this.form.mata_pelajaran_id || !this.form.waktu_mulai || !this.form.waktu_selesai) {
                        this.activeTab = 'pengaturan';
                        this.$nextTick(() => formEl.reportValidity());
                        return;
                    }

                    if (formEl.reportValidity()) {
                        formEl.submit();
                    } else {
                        const firstInvalid = formEl.querySelector(':invalid');
                        const card = firstInvalid?.closest('[data-question-card]');
                        if (card) {
                            this.activeTab = 'pertanyaan';
                            this.activeIndex = Number(card.dataset.questionCard || 0);
                        }
                        this.$nextTick(() => formEl.reportValidity());
                    }
                });
            },
        });
    </script>
@endsection
