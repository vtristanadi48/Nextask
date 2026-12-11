@extends('layouts.dashboard')

@php
    $roleName = $user->role?->name;
    $roleLabel = match ($roleName) {
        'admin' => 'Administrator',
        'guru' => 'Guru',
        'siswa' => 'Siswa',
        default => 'Pengguna',
    };
    $userInitials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_substr($part, 0, 1))
        ->implode('');
    $waliKelasNames = $guruProfile?->waliKelas->pluck('nama_kelas')->implode(', ');
@endphp

@section('title', 'Pengaturan Akun - Nextask')

@section('content')
    <section class="mx-auto flex max-w-5xl flex-col gap-6">
        <header class="flex flex-col gap-2">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Akun Saya</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pengaturan Akun</h1>
            <p class="text-sm text-slate-500">Kelola informasi profil dan keamanan akun Nextask Anda.</p>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        <article class="flex flex-col gap-5 rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-full bg-blue-50 text-2xl font-bold text-blue-700 dark:bg-slate-800 dark:text-blue-200" aria-hidden="true">
                    <img
                        class="size-full object-cover"
                        alt=""
                        data-profile-photo-preview
                        @if ($user->profile_photo_url)
                            src="{{ $user->profile_photo_url }}"
                        @else
                            hidden
                        @endif
                    >
                    <span data-profile-photo-initials @if ($user->profile_photo_url) hidden @endif>{{ $userInitials }}</span>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-1">
                    <h2 class="truncate text-lg font-bold text-slate-900 dark:text-slate-100">{{ $user->name }}</h2>
                    <p class="truncate text-sm text-slate-500 dark:text-slate-400">{{ $user->email }}</p>
                </div>
                <form class="flex shrink-0 flex-col gap-2 sm:items-end" method="POST" action="{{ route('account.settings.photo') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PATCH')
                    <div class="flex items-center gap-2">
                        <input
                            class="peer sr-only"
                            id="profile-photo-input"
                            name="profile_photo"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            aria-describedby="profile-photo-help"
                            required
                            data-profile-photo-input
                        >
                        <label
                            class="inline-flex cursor-pointer items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none peer-focus-visible:ring-4 peer-focus-visible:ring-blue-500/20"
                            for="profile-photo-input"
                        >
                            Pilih Foto
                        </label>
                    </div>
                    <p class="text-center text-[11px] text-slate-500 dark:text-slate-400 sm:text-right" id="profile-photo-help">
                        JPG, PNG, atau WebP · Maks. 5 MB
                    </p>
                    <p class="text-center text-xs text-red-600 sm:text-right" role="alert" data-profile-photo-client-error hidden></p>
                    @error('profile_photo')
                        <p class="text-center text-xs text-red-600 sm:text-right" role="alert">{{ $message }}</p>
                    @enderror
                </form>
            </div>

            <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                <div class="rounded-xl bg-slate-50 p-4 dark:bg-slate-800">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Status Akun</p>
                    <span class="mt-1 inline-flex w-fit items-center gap-2 rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-200">
                        <span class="size-1.5 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                        {{ $roleLabel }}
                    </span>
                </div>
                @if ($roleName === 'guru')
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">NIP</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $guruProfile?->nip ?: 'Data profil belum tersedia' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Wali Kelas</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $waliKelasNames ?: 'Belum menjadi wali kelas' }}
                        </p>
                    </div>
                @elseif ($roleName === 'siswa')
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">NISN</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $siswaProfile?->nisn ?: 'Data profil belum tersedia' }}</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Kelas Saat Ini</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $siswaProfile?->kelas?->nama_kelas ?? 'Belum memiliki kelas' }}</p>
                    </div>
                @endif
            </div>
        </article>

        <dialog
            class="m-auto max-h-[90vh] w-11/12 max-w-lg overflow-y-auto rounded-2xl border border-slate-700 bg-slate-950 p-0 text-white shadow-2xl backdrop:bg-black/75"
            data-profile-photo-editor
            aria-labelledby="profile-photo-editor-title"
            aria-modal="true"
            role="dialog"
        >
            <div class="flex flex-col gap-5 p-4 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <h2 class="text-base font-semibold" id="profile-photo-editor-title">Sesuaikan Foto Profil</h2>
                        <p class="text-xs text-slate-400">Geser foto dan atur zoom. Hasil akan dipotong persegi 1:1.</p>
                    </div>
                    <button
                        class="grid size-9 shrink-0 place-items-center rounded-full text-slate-300 transition hover:bg-slate-800 hover:text-white focus:outline-none focus:ring-4 focus:ring-blue-500/30"
                        type="button"
                        aria-label="Batal menyesuaikan foto"
                        data-profile-photo-close
                    >
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/>
                        </svg>
                    </button>
                </div>

                <div class="mx-auto flex w-full items-center justify-center">
                    <div
                        class="relative aspect-square w-full max-w-80 touch-none cursor-grab overflow-hidden rounded-full border-4 border-white/80 bg-slate-900 active:cursor-grabbing"
                        data-profile-photo-viewport
                        role="group"
                        aria-label="Area potong foto profil"
                    >
                        <img class="pointer-events-none absolute max-w-none select-none" alt="" draggable="false" data-profile-photo-source>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        class="grid size-9 shrink-0 place-items-center rounded-full text-xl text-slate-200 transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-blue-500/30"
                        type="button"
                        aria-label="Perkecil foto"
                        data-profile-photo-zoom-out
                    >−</button>
                    <input
                        class="h-2 w-full cursor-pointer accent-blue-500"
                        id="profile-photo-zoom"
                        type="range"
                        min="1"
                        max="3"
                        step="0.05"
                        value="1"
                        aria-label="Atur zoom foto"
                        data-profile-photo-zoom
                    >
                    <button
                        class="grid size-9 shrink-0 place-items-center rounded-full text-xl text-slate-200 transition hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-blue-500/30"
                        type="button"
                        aria-label="Perbesar foto"
                        data-profile-photo-zoom-in
                    >+</button>
                </div>

                <p class="text-center text-xs text-red-300" role="alert" data-profile-photo-crop-error hidden></p>

                <div class="flex justify-end">
                    <button
                        class="grid size-14 place-items-center rounded-full bg-blue-700 text-white shadow-lg shadow-blue-900/30 transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-500/40 disabled:cursor-not-allowed disabled:opacity-60"
                        type="button"
                        aria-label="Gunakan dan simpan foto ini"
                        data-profile-photo-confirm
                    >
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path d="m5 12 4 4L19 6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </div>
        </dialog>

        <section class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="profile-settings-title">
            <div class="flex flex-col gap-1">
                <h2 class="text-base font-bold text-slate-900" id="profile-settings-title">Informasi Akun &amp; Email Login</h2>
                <p class="text-sm text-slate-500">Email ini digunakan untuk masuk ke Nextask.</p>
            </div>

            <form class="flex flex-col gap-5" method="POST" action="{{ route('account.settings.profile') }}">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-semibold text-slate-700" for="name">Nama Lengkap</label>
                        <input
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            maxlength="255"
                            autocomplete="name"
                            required
                        >
                        @error('name')
                            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-semibold text-slate-700" for="email">Email Login</label>
                        <input
                            class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $user->email) }}"
                            maxlength="255"
                            autocomplete="email"
                            required
                        >
                        @error('email')
                            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($phoneField !== null)
                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-semibold text-slate-700" for="no_hp">No. HP</label>
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                                id="no_hp"
                                name="no_hp"
                                type="tel"
                                value="{{ old('no_hp', $guruProfile?->no_hp ?? $siswaProfile?->no_hp) }}"
                                maxlength="30"
                                autocomplete="tel"
                            >
                            @error('no_hp')
                                <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    @if ($roleName === 'guru')
                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-semibold text-slate-700" for="nip">NIP</label>
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm text-slate-500"
                                id="nip"
                                type="text"
                                value="{{ $guruProfile?->nip ?? 'Data profil belum tersedia' }}"
                                readonly
                            >
                            <p class="text-xs text-slate-500">NIP hanya dapat diubah oleh administrator melalui Master Data.</p>
                        </div>
                    @elseif ($roleName === 'siswa')
                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-semibold text-slate-700" for="nisn">NISN</label>
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm text-slate-500"
                                id="nisn"
                                type="text"
                                value="{{ $siswaProfile?->nisn ?? 'Data profil belum tersedia' }}"
                                readonly
                            >
                            <p class="text-xs text-slate-500">NISN hanya dapat diubah oleh administrator melalui Master Data.</p>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label class="text-sm font-semibold text-slate-700" for="kelas">Kelas</label>
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm text-slate-500"
                                id="kelas"
                                type="text"
                                value="{{ $siswaProfile?->kelas?->nama_kelas ?? 'Belum memiliki kelas' }}"
                                readonly
                            >
                            <p class="text-xs text-slate-500">Penempatan kelas diatur oleh administrator.</p>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-500/20" type="submit">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </section>

        <section class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="password-settings-title">
            <div class="flex flex-col gap-1">
                <h2 class="text-base font-bold text-slate-900" id="password-settings-title">Keamanan &amp; Ubah Kata Sandi</h2>
                <p class="text-sm text-slate-500">Gunakan kata sandi minimal 8 karakter dan jangan bagikan kepada siapa pun.</p>
            </div>

            <form class="flex flex-col gap-5" method="POST" action="{{ route('account.settings.password') }}">
                @csrf
                @method('PATCH')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-semibold text-slate-700" for="current_password">Kata Sandi Saat Ini</label>
                        <div class="login-password-wrap">
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                                id="current_password"
                                name="current_password"
                                type="password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="login-password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label class="text-sm font-semibold text-slate-700" for="password">Kata Sandi Baru</label>
                        <div class="login-password-wrap">
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                                id="password"
                                name="password"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >
                            <button class="login-password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2 sm:col-span-2">
                        <label class="text-sm font-semibold text-slate-700" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                        <div class="login-password-wrap">
                            <input
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                            >
                            <button class="login-password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                </svg>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <p class="text-sm text-red-600" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-4">
                    <button class="inline-flex items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-500/20" type="submit">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </section>
    </section>
@endsection
