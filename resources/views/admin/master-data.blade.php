@extends('layouts.dashboard')

@section('title', 'Pusat Master Data - Nextask')

@section('content')
    @php
        $updateUrlTemplate = route('admin.master-data.update', ['tab' => $tab, 'id' => '__record__']);
        $storeUrl = route('admin.master-data.store', ['tab' => $tab]);
        $nameSort = match ($tab) {
            'guru', 'siswa' => 'name',
            'kelas' => 'nama_kelas',
            'jurusan' => 'nama_jurusan',
            'mapel' => 'nama_mapel',
        };
        $sortUrl = fn (string $column): string => request()->fullUrlWithQuery([
            'tab' => $tab,
            'search' => $search,
            'sort' => $column,
            'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc',
            'page' => 1,
        ]);
        $quickSortUrl = fn (string $column, string $sortDirection): string => request()->fullUrlWithQuery([
            'tab' => $tab,
            'search' => $search,
            'sort' => $column,
            'direction' => $sortDirection,
            'page' => 1,
        ]);
    @endphp

    <section class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Master Data</p>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex max-w-3xl flex-col gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pusat Master Data</h1>
                    <p class="text-sm leading-relaxed text-slate-600 sm:text-base">
                        Kelola data guru, siswa, kelas, jurusan, dan mata pelajaran dalam satu tempat.
                    </p>
                </div>
                <a class="inline-flex w-fit items-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                    href="{{ route('admin.dashboard') }}">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6M9 12h12"/>
                    </svg>
                    Dashboard
                </a>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200" role="status">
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

        <nav class="flex gap-2 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Kategori master data">
            @foreach ($tabs as $tabKey => $label)
                <a
                    class="shrink-0 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === $tabKey ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    href="{{ route('admin.master-data', ['tab' => $tabKey]) }}"
                    @if ($tab === $tabKey) aria-current="page" @endif
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="data-list-title">
            <header class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:p-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-1">
                    <h2 class="text-lg font-bold text-slate-900" id="data-list-title">List Data {{ $tabLabel }}</h2>
                    <p class="text-sm text-slate-500">Kelola dan perbarui data {{ strtolower($tabLabel) }} Nextask.</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    <form class="flex gap-2" method="GET" action="{{ route('admin.master-data') }}" role="search">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <input type="hidden" name="sort" value="{{ $sort }}">
                        <input type="hidden" name="direction" value="{{ $direction }}">
                        <input type="hidden" name="page" value="1">
                        <label class="sr-only" for="master-data-search">Cari {{ strtolower($tabLabel) }}</label>
                        <input
                            class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 sm:w-64"
                            id="master-data-search"
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            autocomplete="off"
                            placeholder="Cari {{ strtolower($tabLabel) }}..."
                        >
                        <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600" type="submit">
                            Cari
                        </button>
                    </form>

                    <details class="relative">
                        <summary class="flex cursor-pointer list-none items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M8 4v16m0 0-3-3m3 3 3-3M16 20V4m0 0-3 3m3-3 3 3"/>
                            </svg>
                            Urutkan
                        </summary>
                        <div class="absolute right-0 z-20 mt-2 flex w-48 flex-col gap-1 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                            <a class="rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-blue-50 hover:text-blue-700" href="{{ $quickSortUrl('created_at', 'desc') }}">Terbaru</a>
                            <a class="rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-blue-50 hover:text-blue-700" href="{{ $quickSortUrl('created_at', 'asc') }}">Terlama</a>
                            <a class="rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-blue-50 hover:text-blue-700" href="{{ $quickSortUrl($nameSort, 'asc') }}">Nama A-Z</a>
                            <a class="rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-blue-50 hover:text-blue-700" href="{{ $quickSortUrl($nameSort, 'desc') }}">Nama Z-A</a>
                        </div>
                    </details>

                    <button
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                        type="button"
                        data-open-form
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        Tambah Data
                    </button>
                </div>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            @if ($tab === 'guru')
                                <th class="px-5 py-3 sm:px-6">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('name') }}" aria-label="Urutkan berdasarkan nama guru">
                                        Nama Guru
                                        <span class="{{ $sort === 'name' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('nip') }}" aria-label="Urutkan berdasarkan NIP">
                                        NIP
                                        <span class="{{ $sort === 'nip' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'nip' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">No. HP</th>
                            @elseif ($tab === 'siswa')
                                <th class="px-5 py-3 sm:px-6">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('name') }}" aria-label="Urutkan berdasarkan nama siswa">
                                        Nama Siswa
                                        <span class="{{ $sort === 'name' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('nisn') }}" aria-label="Urutkan berdasarkan NISN">
                                        NISN
                                        <span class="{{ $sort === 'nisn' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'nisn' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('kelas') }}" aria-label="Urutkan berdasarkan kelas">
                                        Kelas
                                        <span class="{{ $sort === 'kelas' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'kelas' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                            @elseif ($tab === 'kelas')
                                <th class="px-5 py-3 sm:px-6">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('nama_kelas') }}" aria-label="Urutkan berdasarkan nama kelas">
                                        Nama Kelas
                                        <span class="{{ $sort === 'nama_kelas' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'nama_kelas' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('tingkat') }}" aria-label="Urutkan berdasarkan tingkat">
                                        Tingkat
                                        <span class="{{ $sort === 'tingkat' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'tingkat' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">Jurusan</th>
                                <th class="px-4 py-3">Wali Kelas</th>
                                <th class="px-4 py-3">Jumlah Siswa</th>
                            @elseif ($tab === 'jurusan')
                                <th class="px-5 py-3 sm:px-6">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('kode_jurusan') }}" aria-label="Urutkan berdasarkan kode jurusan">
                                        Kode Jurusan
                                        <span class="{{ $sort === 'kode_jurusan' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'kode_jurusan' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('nama_jurusan') }}" aria-label="Urutkan berdasarkan nama jurusan">
                                        Nama Jurusan
                                        <span class="{{ $sort === 'nama_jurusan' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'nama_jurusan' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">Jumlah Kelas</th>
                            @else
                                <th class="px-5 py-3 sm:px-6">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('kode_mapel') }}" aria-label="Urutkan berdasarkan kode mata pelajaran">
                                        Kode Mapel
                                        <span class="{{ $sort === 'kode_mapel' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'kode_mapel' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">
                                    <a class="inline-flex items-center gap-1.5" href="{{ $sortUrl('nama_mapel') }}" aria-label="Urutkan berdasarkan nama mata pelajaran">
                                        Nama Mata Pelajaran
                                        <span class="{{ $sort === 'nama_mapel' ? 'text-blue-700' : 'text-slate-400' }}" aria-hidden="true">{{ $sort === 'nama_mapel' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span>
                                    </a>
                                </th>
                                <th class="px-4 py-3">Penugasan</th>
                            @endif
                            <th class="px-5 py-3 text-right sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $record)
                            @php
                                $recordId = $record->getKey();
                                $editData = match ($tab) {
                                    'guru' => [
                                        'name' => $record->name,
                                        'email' => $record->email,
                                        'nip' => $record->guruProfile?->nip,
                                        'no_hp' => $record->guruProfile?->no_hp,
                                        'mata_pelajaran_ids' => $record->guruProfile?->kelasMapels
                                            ?->whereNull('kelas_id')
                                            ?->pluck('mata_pelajaran_id')
                                            ?->values()
                                            ?->all() ?? [],
                                        'password' => '',
                                    ],
                                    'siswa' => [
                                        'name' => $record->name,
                                        'email' => $record->email,
                                        'nisn' => $record->siswaProfile?->nisn,
                                        'password' => '',
                                    ],
                                    'kelas' => [
                                        'nama_kelas' => $record->nama_kelas,
                                        'tingkat' => $record->tingkat,
                                        'jurusan_id' => $record->jurusan_id,
                                        'wali_kelas_id' => $record->wali_kelas_id,
                                        'wali_kelas_label' => $record->waliKelas?->user?->name
                                            ? $record->waliKelas->user->name.($record->waliKelas->nip ? ' - NIP '.$record->waliKelas->nip : '')
                                            : null,
                                    ],
                                    'jurusan' => [
                                        'kode_jurusan' => $record->kode_jurusan,
                                        'nama_jurusan' => $record->nama_jurusan,
                                    ],
                                    'mapel' => [
                                        'kode_mapel' => $record->kode_mapel,
                                        'nama_mapel' => $record->nama_mapel,
                                    ],
                                };
                            @endphp
                            <tr class="align-middle transition-colors hover:bg-slate-50/70">
                                @if ($tab === 'guru')
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center gap-3">
                                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-blue-50 text-sm font-bold uppercase text-blue-700" aria-hidden="true">
                                                {{ str($record->name)->trim()->explode(' ')->filter()->take(2)->map(fn (string $part): string => mb_substr($part, 0, 1))->implode('') }}
                                            </span>
                                            <span class="flex min-w-0 flex-col gap-1">
                                                <span class="truncate font-semibold text-slate-800">{{ $record->name }}</span>
                                                <span class="truncate text-xs text-slate-500">{{ $record->email }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->guruProfile?->nip ?: '—' }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->guruProfile?->no_hp ?: '—' }}</td>
                                @elseif ($tab === 'siswa')
                                    <td class="px-5 py-4 sm:px-6">
                                        <span class="flex flex-col gap-1">
                                            <span class="font-semibold text-slate-800">{{ $record->name }}</span>
                                            <span class="text-xs text-slate-500">{{ $record->email }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->siswaProfile?->nisn ?: '—' }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->siswaProfile?->kelas?->nama_kelas ?: 'Belum ditempatkan' }}</td>
                                @elseif ($tab === 'kelas')
                                    <td class="px-5 py-4 font-semibold text-slate-800 sm:px-6">{{ $record->nama_kelas }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->tingkat }}</td>
                                    <td class="px-4 py-4 text-slate-600">
                                        @if ($record->jurusan)
                                            <span class="flex flex-col gap-1">
                                                <span class="font-semibold text-slate-800">{{ $record->jurusan->kode_jurusan }}</span>
                                                <span class="text-xs text-slate-500">{{ $record->jurusan->nama_jurusan }}</span>
                                            </span>
                                        @else
                                            <span class="text-slate-500">Belum diatur</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">
                                        @if ($record->waliKelas?->user)
                                            <span class="flex flex-col gap-1">
                                                <span class="font-medium text-slate-800">{{ $record->waliKelas->user->name }}</span>
                                                @if ($record->waliKelas->nip)
                                                    <span class="text-xs text-slate-500">NIP {{ $record->waliKelas->nip }}</span>
                                                @endif
                                            </span>
                                        @else
                                            <span class="text-slate-500">Belum diatur</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->siswa_profiles_count }}</td>
                                @elseif ($tab === 'jurusan')
                                    <td class="px-5 py-4 font-semibold text-slate-800 sm:px-6">{{ $record->kode_jurusan }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->nama_jurusan }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->kelas_count }}</td>
                                @else
                                    <td class="px-5 py-4 font-semibold text-slate-800 sm:px-6">{{ $record->kode_mapel }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->nama_mapel }}</td>
                                    <td class="px-4 py-4 text-slate-600">{{ $record->guru_kelas_mapels_count }}</td>
                                @endif

                                <td class="px-5 py-4 sm:px-6">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($tab === 'guru')
                                            @php
                                                $profile = $record->guruProfile;
                                                $detailData = [
                                                    'name' => $record->name,
                                                    'email' => $record->email,
                                                    'nip' => $profile?->nip ?: '—',
                                                    'no_hp' => $profile?->no_hp ?: '—',
                                                    'wali_kelas' => $profile?->waliKelas?->pluck('nama_kelas')->implode(', ') ?: null,
                                                    'assignments' => $profile?->kelasMapels
                                                        ?->map(fn ($assignment): array => [
                                                            'kelas' => $assignment->kelas?->nama_kelas,
                                                            'mapel' => $assignment->mataPelajaran?->nama_mapel,
                                                        ])
                                                        ->values()
                                                        ->all() ?? [],
                                                ];
                                            @endphp
                                            <button
                                                class="rounded-lg border border-blue-100 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                                type="button"
                                                data-open-detail
                                                data-record="{{ \Illuminate\Support\Js::encode($detailData) }}"
                                            >
                                                Lihat Detail
                                            </button>
                                        @endif
                                        <button
                                            class="grid size-9 place-items-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                            type="button"
                                            data-open-form
                                            data-record="{{ \Illuminate\Support\Js::encode($editData) }}"
                                            data-record-id="{{ $recordId }}"
                                            aria-label="Edit {{ $tabLabel }} {{ $record->name ?? $record->nama_kelas ?? $record->nama_jurusan ?? $record->nama_mapel }}"
                                            title="Edit"
                                        >
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m15 5 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"/>
                                            </svg>
                                        </button>
                                        <form method="POST" action="{{ route('admin.master-data.destroy', ['tab' => $tab, 'id' => $recordId]) }}" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                class="grid size-9 place-items-center rounded-lg border border-rose-100 text-rose-600 transition hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600"
                                                type="submit"
                                                aria-label="Hapus {{ $tabLabel }} {{ $record->name ?? $record->nama_kelas ?? $record->nama_jurusan ?? $record->nama_mapel }}"
                                                title="Hapus"
                                            >
                                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-6 py-12 text-center" colspan="{{ $tab === 'kelas' ? 6 : 4 }}">
                                    <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-500" aria-hidden="true">
                                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 4h14v16H5zM8 8h8M8 12h8M8 16h4"/>
                                        </svg>
                                    </span>
                                    <p class="mt-3 font-semibold text-slate-800">Belum ada data {{ strtolower($tabLabel) }}</p>
                                    <p class="mt-1 text-sm text-slate-500">Tambahkan data pertama untuk kategori ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($records->hasPages())
                <footer class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $records->links() }}
                </footer>
            @endif
        </section>
    </section>

    <dialog class="m-auto w-[min(100%-2rem,40rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="record-form-dialog" aria-labelledby="record-form-title">
        <form
            class="flex max-h-[90vh] flex-col"
            method="POST"
            action="{{ $storeUrl }}"
            id="record-form"
            data-store-url="{{ $storeUrl }}"
            data-update-url="{{ $updateUrlTemplate }}"
            data-class-name-url="{{ $tab === 'kelas' ? route('admin.master-data.next-name') : '' }}"
            data-tab-label="{{ $tabLabel }}"
            data-failed-edit-id="{{ old('editing_id', '') }}"
            data-old-values="{{ json_encode(old(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        >
            @csrf
            <input type="hidden" name="_method" id="record-form-method" value="">
            <input type="hidden" name="editing_id" id="record-form-editing-id" value="{{ old('editing_id') }}">
            <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-1">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">{{ $tabLabel }}</p>
                    <h2 class="text-lg font-bold text-slate-900" id="record-form-title">Tambah Data {{ $tabLabel }}</h2>
                </div>
                <button class="grid size-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" type="button" data-close-dialog aria-label="Tutup">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </header>
            <div class="grid gap-4 overflow-y-auto px-5 py-5 sm:grid-cols-2 sm:px-6">
                @foreach ($formFields as $field)
                    @php
                        $isFullWidth = $field['type'] === 'password'
                            || $field['type'] === 'checkboxes';
                        $isPassword = $field['type'] === 'password';
                    @endphp
                    <div class="flex flex-col gap-1.5 {{ $isFullWidth ? 'sm:col-span-2' : '' }}">
                        @if ($field['type'] === 'checkboxes')
                            <p class="text-sm font-semibold text-slate-700" id="field-label-{{ $field['name'] }}">{{ $field['label'] }}</p>
                            <p class="text-xs text-slate-500">Opsional. Centang satu atau beberapa mata pelajaran yang akan diajarkan.</p>
                            @if ($mataPelajarans->isEmpty())
                                <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                                    Belum ada mata pelajaran tersedia. Tambahkan mata pelajaran melalui menu Mata Pelajaran terlebih dahulu.
                                </p>
                            @else
                                <input
                                    class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                                    id="field-{{ $field['name'] }}"
                                    type="search"
                                    placeholder="Cari mata pelajaran..."
                                    aria-label="Cari mata pelajaran"
                                    autocomplete="off"
                                    data-subject-search
                                >
                                <div class="grid max-h-52 gap-2 overflow-y-auto rounded-xl border border-slate-200 p-3 sm:grid-cols-2" role="group" aria-labelledby="field-label-{{ $field['name'] }}">
                                    @foreach ($mataPelajarans as $mataPelajaran)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 transition hover:bg-blue-50" data-subject-option>
                                            <input
                                                class="mt-0.5 size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-500"
                                                type="checkbox"
                                                name="mata_pelajaran_ids[]"
                                                value="{{ $mataPelajaran->getKey() }}"
                                                data-subject-checkbox
                                            >
                                            <span>{{ $mataPelajaran->nama_mapel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="text-xs text-slate-500" data-subject-no-results hidden>Tidak ada mata pelajaran yang cocok.</p>
                            @endif
                            <p class="text-xs font-medium text-slate-600" aria-live="polite" data-subject-count>0 mata pelajaran dipilih.</p>
                            @foreach ($errors->get('mata_pelajaran_ids.*') as $message)
                                <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                            @endforeach
                        @else
                            <label class="text-sm font-semibold text-slate-700" for="field-{{ $field['name'] }}">
                                {{ $field['label'] }}
                                @if ($field['required'] ?? false)
                                    <span class="text-rose-600" data-required-marker>*</span>
                                @endif
                            </label>
                        @endif
                        @if ($field['type'] !== 'checkboxes')
                            @if ($field['type'] === 'select')
                                <select
                                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                                    id="field-{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    @if ($field['required'] ?? false) required @endif
                                >
                                    <option value="">{{ $field['name'] === 'wali_kelas_id' ? 'Belum diatur' : 'Pilih '.strtolower($field['label']) }}</option>
                                    @foreach ($field['options'] ?? [] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) old($field['name']) === (string) $optionValue)>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input
                                    class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                                    id="field-{{ $field['name'] }}"
                                    type="{{ $field['type'] }}"
                                    name="{{ $field['name'] }}"
                                    value="{{ $isPassword ? '' : old($field['name']) }}"
                                    placeholder="{{ $field['placeholder'] ?? 'Masukkan '.$field['label'] }}"
                                    @if ($field['name'] === 'nisn') inputmode="numeric" maxlength="10" @endif
                                    @if ($field['name'] === 'nip') inputmode="numeric" minlength="18" maxlength="18" @endif
                                    @if ($field['name'] === 'nama_kelas') readonly data-class-name-input @endif
                                    @if ($field['required'] ?? false) required @endif
                                    @if ($isPassword) autocomplete="new-password" @endif
                                >
                            @endif
                            @if ($field['name'] === 'nama_kelas')
                                <p class="text-xs text-slate-500">Nama kelas dibuat secara otomatis berdasarkan tingkat dan jurusan yang dipilih.</p>
                                <p class="text-xs font-medium text-rose-600" role="status" aria-live="polite" data-class-name-status></p>
                            @endif
                            @error($field['name'])
                                <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                @endforeach
            </div>
            <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" type="button" data-close-dialog>
                    Batal
                </button>
                <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" type="submit">
                    Simpan Data
                </button>
            </footer>
        </form>
    </dialog>

    @if ($tab === 'guru')
        <dialog class="m-auto w-[min(100%-2rem,42rem)] rounded-2xl border-0 p-0 shadow-2xl backdrop:bg-slate-950/40" id="teacher-detail-dialog" aria-labelledby="teacher-detail-title">
            <div class="flex max-h-[90vh] flex-col">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-1">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-blue-700">Profil Guru</p>
                        <h2 class="text-lg font-bold text-slate-900" id="teacher-detail-title" data-detail-name>Detail Guru</h2>
                    </div>
                    <button class="grid size-9 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900" type="button" data-close-dialog aria-label="Tutup">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <path d="m6 6 12 12M18 6 6 18"/>
                        </svg>
                    </button>
                </header>
                <div class="flex flex-col gap-5 overflow-y-auto px-5 py-5 sm:px-6">
                    <dl class="grid gap-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Nama</dt>
                            <dd class="font-semibold text-slate-800" data-detail-field="name"></dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</dt>
                            <dd class="break-all font-semibold text-slate-800" data-detail-field="email"></dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">NIP</dt>
                            <dd class="font-semibold text-slate-800" data-detail-field="nip"></dd>
                        </div>
                        <div class="flex flex-col gap-1">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">No. HP</dt>
                            <dd class="font-semibold text-slate-800" data-detail-field="no_hp"></dd>
                        </div>
                    </dl>
                    <section class="flex flex-col gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Status Wali Kelas</h3>
                        <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700" data-detail-homeroom></p>
                    </section>
                    <section class="flex flex-col gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Kelas & Mata Pelajaran yang Diajar</h3>
                        <div class="flex flex-col gap-2" data-detail-assignments></div>
                    </section>
                </div>
                <footer class="flex justify-end border-t border-slate-100 px-5 py-4 sm:px-6">
                    <button class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" type="button" data-close-dialog>
                        Tutup
                    </button>
                </footer>
            </div>
        </dialog>
    @endif

    <script>
        (() => {
            const searchInput = document.querySelector('#master-data-search');

            if (searchInput instanceof HTMLInputElement && searchInput.form) {
                const currentSearch = new URLSearchParams(window.location.search).get('search')?.trim() ?? '';

                searchInput.addEventListener('input', () => {
                    if (searchInput.value === '' && currentSearch !== '') {
                        searchInput.form.requestSubmit();
                    }
                });
            }

            const formDialog = document.querySelector('#record-form-dialog');
            const form = document.querySelector('#record-form');
            const formTitle = document.querySelector('#record-form-title');
            const methodField = document.querySelector('#record-form-method');
            const editingId = document.querySelector('#record-form-editing-id');
            const updateUrlTemplate = form.dataset.updateUrl;
            const tabLabel = form.dataset.tabLabel;
            const classNameInput = form.querySelector('[data-class-name-input]');
            const classLevelSelect = form.querySelector('[name="tingkat"]');
            const classJurusanSelect = form.querySelector('[name="jurusan_id"]');
            const classNameStatus = form.querySelector('[data-class-name-status]');
            let originalClassValues = null;
            let classNameRequestController = null;
            let classNameRequestVersion = 0;

            const updateClassName = async () => {
                if (!classNameInput || !classLevelSelect || !classJurusanSelect) {
                    return;
                }

                const requestVersion = ++classNameRequestVersion;
                classNameRequestController?.abort();
                classNameRequestController = null;

                const tingkat = classLevelSelect.value;
                const jurusanId = classJurusanSelect.value;

                if (originalClassValues
                    && tingkat === originalClassValues.tingkat
                    && jurusanId === originalClassValues.jurusan_id) {
                    classNameInput.value = originalClassValues.nama_kelas;
                    classNameStatus.textContent = '';
                    return;
                }

                if (!tingkat || !jurusanId) {
                    classNameInput.value = '';
                    classNameStatus.textContent = '';
                    return;
                }

                const controller = new AbortController();
                classNameRequestController = controller;
                classNameInput.value = '';
                classNameStatus.textContent = 'Nama kelas sedang ditentukan...';

                const query = new URLSearchParams({ tingkat, jurusan_id: jurusanId });
                if (editingId.value) {
                    query.set('editing_id', editingId.value);
                }

                try {
                    const response = await fetch(`${form.dataset.classNameUrl}?${query}`, {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    });
                    const result = await response.json();

                    if (!response.ok || typeof result.nama_kelas !== 'string') {
                        throw new Error('Nama kelas tidak dapat dibuat.');
                    }

                    if (requestVersion !== classNameRequestVersion) {
                        return;
                    }

                    classNameInput.value = result.nama_kelas;
                    classNameStatus.textContent = '';
                } catch (error) {
                    if (error.name === 'AbortError' || requestVersion !== classNameRequestVersion) {
                        return;
                    }

                    classNameInput.value = '';
                    classNameStatus.textContent = 'Nama kelas tidak dapat dibuat. Silakan coba kembali.';
                }
            };

            const openForm = (button, submittedValues = null) => {
                const recordId = button.dataset.recordId || '';
                const record = button.dataset.record ? JSON.parse(button.dataset.record) : {};
                const values = submittedValues ?? record;
                const editing = recordId !== '';
                const waliKelasSelect = form.querySelector('[name="wali_kelas_id"]');

                form.action = editing ? updateUrlTemplate.replace('__record__', recordId) : form.dataset.storeUrl;
                methodField.value = editing ? 'PUT' : '';
                methodField.disabled = !editing;
                editingId.value = editing ? recordId : '';
                formTitle.textContent = `${editing ? 'Edit' : 'Tambah'} Data ${tabLabel}`;
                originalClassValues = editing && classNameInput ? {
                    tingkat: record.tingkat ?? '',
                    jurusan_id: String(record.jurusan_id ?? ''),
                    nama_kelas: record.nama_kelas ?? '',
                } : null;

                if (waliKelasSelect) {
                    waliKelasSelect.querySelectorAll('[data-current-wali]').forEach((option) => option.remove());

                    const waliKelasId = String(values.wali_kelas_id ?? '');
                    const currentWaliExists = [...waliKelasSelect.options]
                        .some((option) => option.value === waliKelasId);

                    if (editing && waliKelasId && !currentWaliExists) {
                        const currentWaliOption = new Option(
                            values.wali_kelas_label ?? 'Wali kelas saat ini',
                            waliKelasId,
                        );
                        currentWaliOption.dataset.currentWali = 'true';
                        waliKelasSelect.add(currentWaliOption);
                    }
                }

                form.querySelectorAll('[name]').forEach((field) => {
                    if (field.name === '_token' || field.name === '_method' || field.name === 'editing_id') {
                        return;
                    }

                    if (field.type === 'checkbox') {
                        return;
                    }

                    field.value = values[field.name] ?? '';

                    if (field.name === 'password') {
                        field.required = !editing;
                    }
                });

                const selectedSubjectIds = new Set((values.mata_pelajaran_ids || []).map(String));
                form.querySelectorAll('[data-subject-checkbox]').forEach((checkbox) => {
                    checkbox.checked = selectedSubjectIds.has(checkbox.value);
                });
                updateSubjectCount();
                if (subjectSearch) {
                    subjectSearch.value = '';
                    subjectSearch.dispatchEvent(new Event('input'));
                }

                form.querySelectorAll('[data-required-marker]').forEach((marker) => {
                    marker.hidden = editing && marker.closest('label').htmlFor === 'field-password';
                });

                updateClassName();
                formDialog.showModal();
            };

            document.querySelectorAll('[data-open-form]').forEach((button) => {
                button.addEventListener('click', () => openForm(button));
            });

            classLevelSelect?.addEventListener('change', updateClassName);
            classJurusanSelect?.addEventListener('change', updateClassName);

            document.querySelectorAll('[data-close-dialog]').forEach((button) => {
                button.addEventListener('click', () => button.closest('dialog').close());
            });

            document.querySelectorAll('dialog').forEach((dialog) => {
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
            });

            const updateSubjectCount = () => {
                const count = form.querySelector('[data-subject-count]');
                if (count) {
                    count.textContent = `${form.querySelectorAll('[data-subject-checkbox]:checked').length} mata pelajaran dipilih.`;
                }
            };

            form.querySelectorAll('[data-subject-checkbox]').forEach((checkbox) => {
                checkbox.addEventListener('change', updateSubjectCount);
            });

            const subjectSearch = form.querySelector('[data-subject-search]');
            if (subjectSearch) {
                subjectSearch.addEventListener('input', () => {
                    const query = subjectSearch.value.trim().toLocaleLowerCase();
                    let visibleCount = 0;

                    form.querySelectorAll('[data-subject-option]').forEach((option) => {
                        const matches = option.textContent.toLocaleLowerCase().includes(query);
                        option.hidden = !matches;
                        option.classList.toggle('hidden', !matches);
                        visibleCount += Number(matches);
                    });

                    const noResults = form.querySelector('[data-subject-no-results]');
                    if (noResults) {
                        noResults.hidden = visibleCount > 0;
                    }
                });
            }

            const detailDialog = document.querySelector('#teacher-detail-dialog');
            if (detailDialog) {
                document.querySelectorAll('[data-open-detail]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const detail = JSON.parse(button.dataset.record);
                        detailDialog.querySelector('[data-detail-name]').textContent = detail.name;

                        Object.entries(detail).forEach(([key, value]) => {
                            const field = detailDialog.querySelector(`[data-detail-field="${key}"]`);
                            if (field) {
                                field.textContent = value;
                            }
                        });

                        detailDialog.querySelector('[data-detail-homeroom]').textContent = detail.wali_kelas
                            ? `Wali kelas ${detail.wali_kelas}`
                            : 'Bukan wali kelas';

                        const assignments = detailDialog.querySelector('[data-detail-assignments]');
                        assignments.replaceChildren();

                        if (detail.assignments.length === 0) {
                            const emptyMessage = document.createElement('p');
                            emptyMessage.className = 'rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500';
                            emptyMessage.textContent = 'Belum ada penugasan kelas';
                            assignments.append(emptyMessage);
                        } else {
                            detail.assignments.forEach((assignment) => {
                                const row = document.createElement('p');
                                row.className = 'rounded-xl border border-slate-100 px-4 py-3 text-sm text-slate-700';
                                row.textContent = `${assignment.kelas || 'Umum'} · ${assignment.mapel || 'Mapel belum tersedia'}`;
                                assignments.append(row);
                            });
                        }

                        detailDialog.showModal();
                    });
                });
            }

            const oldValues = JSON.parse(form.dataset.oldValues || '{}');

            if (Object.keys(oldValues).length > 0) {
                const failedEditId = form.dataset.failedEditId;

                if (failedEditId) {
                    const failedEditButton = [...document.querySelectorAll('[data-record-id]')]
                        .find((button) => button.dataset.recordId === failedEditId);

                    if (failedEditButton) {
                        const editValues = JSON.parse(failedEditButton.dataset.record);
                        form.querySelectorAll('[name]').forEach((field) => {
                            if (['_token', '_method', 'editing_id'].includes(field.name)) {
                                return;
                            }

                            if (field.type === 'checkbox') {
                                return;
                            }

                            editValues[field.name] = oldValues[field.name] ?? '';
                        });
                        editValues.mata_pelajaran_ids = oldValues.mata_pelajaran_ids ?? [];
                        openForm(failedEditButton, editValues);
                    }
                } else {
                    const failedCreateButton = document.querySelector('[data-open-form]:not([data-record-id])');
                    if (failedCreateButton) {
                        openForm(failedCreateButton, oldValues);
                    }
                }
            }
        })();
    </script>
@endsection
