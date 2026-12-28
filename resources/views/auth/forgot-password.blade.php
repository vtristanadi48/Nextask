@php
    $stepContent = match ($step) {
        'otp' => [
            'number' => 'Langkah 2 dari 3',
            'title' => 'Verifikasi Kode OTP',
            'description' => 'Masukkan kode 6 digit yang kami kirim ke email Anda.',
        ],
        'reset' => [
            'number' => 'Langkah 3 dari 3',
            'title' => 'Buat Kata Sandi Baru',
            'description' => 'Buat kata sandi baru untuk mengamankan akun Nextask Anda.',
        ],
        default => [
            'number' => 'Langkah 1 dari 3',
            'title' => 'Lupa Password?',
            'description' => 'Masukkan email akun Nextask Anda untuk menerima kode verifikasi.',
        ],
    };
@endphp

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
        <title>{{ $stepContent['title'] }} - Nextask</title>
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
                    <p class="login-eyebrow">Pemulihan Akun</p>
                    <h1>Akses akun Anda kembali dengan aman.</h1>
                    <p>Verifikasi email Anda sebelum membuat kata sandi baru.</p>
                </div>

                <div class="login-decoration" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
                <p class="login-brand-footer">Satu ruang untuk kegiatan belajar yang lebih baik.</p>
            </section>

            <section class="login-form-panel" aria-labelledby="forgot-password-title">
                <div class="login-form-content">
                    <a class="login-mobile-brand" href="{{ route('login') }}" aria-label="Nextask, masuk">
                        <span class="login-mobile-mark" aria-hidden="true">
                            <img src="{{ asset('images/brand/logo.svg') }}" alt="">
                        </span>
                        <span>Nextask</span>
                    </a>

                    <p class="login-step-indicator">{{ $stepContent['number'] }}</p>
                    <h2 id="forgot-password-title">{{ $stepContent['title'] }}</h2>
                    <p class="login-form-description">{{ $stepContent['description'] }}</p>

                    @if (session('status'))
                        <p class="login-success" role="status">{{ session('status') }}</p>
                    @endif

                    @if ($step === 'email')
                        <form class="login-form" method="POST" action="{{ route('password.email', [], false) }}">
                            @csrf
                            <label class="login-field" for="forgot-email">
                                <span>Email</span>
                                <input
                                    id="forgot-email"
                                    name="email"
                                    type="email"
                                    placeholder="nama@gmail.com"
                                    autocomplete="email"
                                    value="{{ old('email') }}"
                                    @if ($errors->has('email')) aria-invalid="true" @endif
                                    required
                                >
                                @error('email')
                                    <span class="login-error" role="alert">{{ $message }}</span>
                                @enderror
                            </label>
                            <button class="login-submit" type="submit">Kirim Kode OTP</button>
                        </form>
                    @elseif ($step === 'otp')
                        <p class="login-form-note">
                            Kode dikirim ke <strong>{{ $email }}</strong>. Kode hanya berlaku selama 10 menit.
                        </p>
                        @if ($otpExpired)
                            <p class="login-error" role="status">Kode sebelumnya sudah kedaluwarsa. Minta kode OTP baru untuk melanjutkan.</p>
                        @endif
                        <form class="login-form" method="POST" action="{{ route('password.otp.verify', [], false) }}" data-disable-on-submit>
                            @csrf
                            <label class="login-field" for="otp">
                                <span>Kode OTP (6 digit)</span>
                                <input
                                    id="otp"
                                    name="otp"
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    minlength="6"
                                    maxlength="6"
                                    autocomplete="one-time-code"
                                    placeholder="000000"
                                    value="{{ old('otp') }}"
                                    @if ($errors->has('otp')) aria-invalid="true" @endif
                                    required
                                >
                                @error('otp')
                                    <span class="login-error" role="alert">{{ $message }}</span>
                                @enderror
                            </label>
                            <button class="login-submit" type="submit">Verifikasi Kode OTP</button>
                        </form>
                        <form class="login-form" method="POST" action="{{ route('password.email', [], false) }}">
                            @csrf
                            <button class="login-secondary-action" type="submit">Kirim Ulang Kode OTP</button>
                        </form>
                    @else
                        <p class="login-form-note">Email terverifikasi: <strong>{{ $email }}</strong></p>
                        <form class="login-form" method="POST" action="{{ route('password.update', [], false) }}">
                            @csrf
                            <label class="login-field" for="new-password">
                                <span>Kata Sandi Baru</span>
                                <span class="login-password-wrap">
                                    <input
                                        id="new-password"
                                        name="password"
                                        type="password"
                                        placeholder="Minimal 8 karakter"
                                        minlength="8"
                                        autocomplete="new-password"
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

                            <label class="login-field" for="password-confirmation">
                                <span>Konfirmasi Kata Sandi Baru</span>
                                <span class="login-password-wrap">
                                    <input
                                        id="password-confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        placeholder="Ulangi kata sandi baru"
                                        minlength="8"
                                        autocomplete="new-password"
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
                                @error('password_confirmation')
                                    <span class="login-error" role="alert">{{ $message }}</span>
                                @enderror
                            </label>

                            <button class="login-submit" type="submit">Simpan Kata Sandi Baru</button>
                        </form>
                    @endif

                    <p class="login-form-note">
                        <a class="login-inline-link" href="{{ route('login') }}">Kembali ke halaman Login</a>
                    </p>
                </div>
            </section>
        </main>
        @include('components.pwa-registration')
    </body>
</html>
