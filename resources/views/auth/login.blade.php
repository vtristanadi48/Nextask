<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Nextask">
        <meta name="mobile-web-app-capable" content="yes">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
        <title>Masuk - Nextask</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="login-page font-sans antialiased">
        <main class="login-layout">
            <section class="login-brand-panel" aria-label="Tentang Nextask">
                <a class="login-brand" href="{{ route('login') }}" aria-label="Nextask, masuk">
                    <img class="login-brand-logo" src="{{ asset('images/brand/logo.svg') }}" alt="">
                    <span>Nextask</span>
                </a>

                <div class="login-brand-message">
                    <p class="login-eyebrow">Sistem Manajemen Tugas Terpadu</p>
                    <h1>Belajar dan mengajar, lebih teratur.</h1>
                    <p>Masuk untuk melanjutkan aktivitas dan mengelola tugas Anda di Nextask.</p>
                </div>

                <div class="login-decoration" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <p class="login-brand-footer">Satu ruang untuk kegiatan belajar yang lebih baik.</p>
            </section>

            <section class="login-form-panel" aria-labelledby="login-title">
                <div class="login-form-content">
                    <a class="login-mobile-brand" href="{{ route('login') }}" aria-label="Nextask, masuk">
                        <span class="login-mobile-mark" aria-hidden="true">
                            <img src="{{ asset('images/brand/logo.svg') }}" alt="">
                        </span>
                        <span>Nextask</span>
                    </a>

                    <span class="login-role-badge">Akun Nextask</span>
                    <h2 id="login-title">Selamat datang kembali</h2>
                    <p class="login-form-description">
                        Masukkan email dan kata sandi untuk mengakses akun Nextask Anda.
                    </p>

                    @if (session('status'))
                        <p class="login-success" role="status">{{ session('status') }}</p>
                    @endif

                    <form class="login-form" method="POST" action="{{ route('login.post') }}">
                        @csrf

                        <label class="login-field" for="login-email">
                            <span>Email</span>
                            <input
                                id="login-email"
                                name="email"
                                type="email"
                                placeholder="nama@gmail.com"
                                autocomplete="username"
                                value="{{ old('email') }}"
                                @if ($errors->has('email')) aria-invalid="true" @endif
                                required
                            >
                            @error('email')
                                <span class="login-error" role="alert">{{ $message }}</span>
                            @enderror
                        </label>

                        <label class="login-field" for="login-password">
                            <span>Kata Sandi</span>
                            <span class="login-password-wrap">
                                <input
                                    id="login-password"
                                    name="password"
                                    type="password"
                                    placeholder="Masukkan kata sandi"
                                    autocomplete="current-password"
                                    @if ($errors->has('password')) aria-invalid="true" @endif
                                    required
                                >
                                <button
                                    class="login-password-toggle"
                                    type="button"
                                    aria-label="Tampilkan kata sandi"
                                    aria-pressed="false"
                                    data-password-toggle
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </span>
                            @error('password')
                                <span class="login-error" role="alert">{{ $message }}</span>
                            @enderror
                        </label>

                        <div class="login-forgot-link">
                            <a href="{{ route('password.request') }}">Lupa Password?</a>
                        </div>

                        <label class="login-remember">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>Ingat saya</span>
                        </label>

                        <button class="login-submit" type="submit">Masuk ke Akun</button>
                    </form>
                </div>
            </section>
        </main>
        @include('components.pwa-registration')
    </body>
</html>
