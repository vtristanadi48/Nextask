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
        <title>@yield('title', 'Dashboard - Nextask')</title>
        <script>
            try {
                if (window.localStorage.getItem('nextask-theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (error) {
                console.error('Preferensi tema tidak dapat dibaca.', error);
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="dashboard-page antialiased">
        <div class="dashboard-app" data-dashboard-shell>
            @include('components.dashboard-navbar')

            <div class="dashboard-body">
                @include('components.dashboard-sidebar')
                <button class="dashboard-sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup menu"></button>

                <main class="dashboard-content" id="dashboard-main" tabindex="-1">
                    @if (session('status') && ! request()->routeIs('admin.master-data'))
                        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200" role="status">
                            {{ session('status') }}
                        </div>
                    @endif
                    @yield('content')
                </main>
            </div>
            <div class="dashboard-feature-toast" role="status" aria-live="polite" data-feature-toast hidden></div>
        </div>

        @if (auth()->check() && auth()->user()->must_change_credentials)
            <div class="fixed inset-0 z-[100] grid place-items-center overflow-y-auto bg-slate-950/85 p-4 backdrop-blur-md sm:p-6">
                <section
                    class="my-auto w-full max-w-xl rounded-3xl border border-slate-700 bg-slate-900 p-6 text-slate-100 shadow-2xl sm:p-8"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="credential-update-title"
                    aria-describedby="credential-update-description"
                >
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-300">Pengamanan akun</p>
                    <h1 id="credential-update-title" class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                        Perbarui kredensial Anda
                    </h1>
                    <p id="credential-update-description" class="mt-3 text-sm leading-relaxed text-slate-300">
                        Akun ini dibuat oleh Admin dengan kredensial sementara. Sebelum menggunakan Nextask, ganti email
                        menjadi Gmail aktif dan buat password baru agar pemulihan akun melalui OTP Gmail dapat digunakan.
                    </p>

                    <form class="mt-6 flex flex-col gap-5" method="POST" action="{{ route('account.credentials.update') }}">
                        @csrf

                        <div class="flex flex-col gap-2">
                            <label for="credential-email" class="text-sm font-semibold text-slate-200">Email (Gmail Aktif)</label>
                            <input
                                id="credential-email"
                                name="email"
                                type="email"
                                value="{{ old('email', auth()->user()->email) }}"
                                autocomplete="email"
                                required
                                autofocus
                                class="w-full rounded-xl border border-slate-600 bg-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                                aria-describedby="credential-email-help"
                            >
                            <p id="credential-email-help" class="text-xs text-slate-400">Gunakan alamat Gmail yang bisa Anda akses; email sementara harus diganti.</p>
                            @error('email')
                                <p class="text-sm font-medium text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="credential-password" class="text-sm font-semibold text-slate-200">Password Baru</label>
                            <input
                                id="credential-password"
                                name="password"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                                class="w-full rounded-xl border border-slate-600 bg-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                            >
                            @error('password')
                                <p class="text-sm font-medium text-rose-300">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-col gap-2">
                            <label for="credential-password-confirmation" class="text-sm font-semibold text-slate-200">Konfirmasi Password Baru</label>
                            <input
                                id="credential-password-confirmation"
                                name="password_confirmation"
                                type="password"
                                minlength="8"
                                autocomplete="new-password"
                                required
                                class="w-full rounded-xl border border-slate-600 bg-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-400 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30"
                            >
                        </div>

                        <button
                            type="submit"
                            class="mt-1 inline-flex w-full items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-300 focus:ring-offset-2 focus:ring-offset-slate-900"
                        >
                            Simpan dan lanjutkan
                        </button>
                    </form>
                </section>
            </div>
        @endif
        @include('components.pwa-registration')
    </body>
</html>
