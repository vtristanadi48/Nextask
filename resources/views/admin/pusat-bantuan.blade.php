@extends('layouts.dashboard')

@section('title', 'Pusat Bantuan - Nextask')

@section('content')
    <section class="mx-auto flex max-w-7xl flex-col gap-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Layanan Pengguna</p>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex max-w-3xl flex-col gap-2">
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pusat Bantuan</h1>
                    <p class="text-sm leading-relaxed text-slate-600 sm:text-base">Kelola tiket bantuan Guru dan Siswa serta pertanyaan umum Nextask.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">
                    <span class="size-2 rounded-full bg-amber-500"></span>
                    {{ $tokens->total() }} token aktif
                </span>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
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

        <nav class="flex gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm" aria-label="Bagian pusat bantuan">
            <a
                class="rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === 'tokens' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                href="{{ route('admin.pusat-bantuan', ['tab' => 'tokens']) }}"
                @if ($tab === 'tokens') aria-current="page" @endif
            >Tiket Masuk</a>
            <a
                class="rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $tab === 'faq' ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                href="{{ route('admin.pusat-bantuan', ['tab' => 'faq']) }}"
                @if ($tab === 'faq') aria-current="page" @endif
            >Kelola FAQ</a>
        </nav>

        @if ($tab === 'tokens')
            <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(18rem,0.8fr)_minmax(0,1.4fr)]">
                <section class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="incoming-tickets-title">
                    <header class="flex items-center justify-between gap-3 border-b border-slate-100 p-5">
                        <div>
                            <h2 class="font-bold text-slate-900" id="incoming-tickets-title">Tiket Masuk</h2>
                            <p class="mt-1 text-xs text-slate-500">Token aktif diurutkan dari yang terbaru.</p>
                        </div>
                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700">{{ $tokens->total() }}</span>
                    </header>

                    <div class="flex flex-col divide-y divide-slate-100">
                        @forelse ($tokens as $token)
                            <a
                                class="flex flex-col gap-3 p-4 transition hover:bg-blue-50/60 {{ $selectedToken?->is($token) ? 'bg-blue-50' : '' }}"
                                href="{{ route('admin.pusat-bantuan', ['tab' => 'tokens', 'token' => $token->getKey()]) }}"
                                @if ($selectedToken?->is($token)) aria-current="page" @endif
                            >
                                <div class="flex min-w-0 items-start justify-between gap-3">
                                    <span class="truncate font-mono text-xs font-bold text-blue-700">{{ $token->kode_token }}</span>
                                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $token->status === 'menunggu' ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-blue-700' }}">
                                        {{ $token->status === 'menunggu' ? 'Menunggu' : 'Dibalas' }}
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $token->subjek }}</p>
                                    <p class="mt-1 truncate text-xs text-slate-500">{{ $token->user->name }}</p>
                                </div>
                                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                    <span class="rounded-full {{ $token->role_pengirim === 'guru' ? 'bg-violet-50 text-violet-700' : 'bg-emerald-50 text-emerald-700' }} px-2 py-1 font-semibold">
                                        {{ ucfirst($token->role_pengirim) }}
                                    </span>
                                    <time datetime="{{ $token->created_at->toIso8601String() }}">{{ $token->created_at->format('d M Y, H:i') }}</time>
                                </div>
                            </a>
                        @empty
                            <p class="p-6 text-center text-sm text-slate-500">Belum ada tiket bantuan yang aktif.</p>
                        @endforelse
                    </div>

                    @if ($tokens->hasPages())
                        <div class="border-t border-slate-100 p-4">{{ $tokens->links() }}</div>
                    @endif
                </section>

                <section class="flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="ticket-chat-title">
                    @if ($selectedToken)
                        @include('pusat-bantuan.chat-room', [
                            'token' => $selectedToken,
                            'chatMessages' => $chatMessages,
                            'isAdmin' => true,
                            'returnRoute' => 'admin.pusat-bantuan',
                        ])
                    @else
                        <div class="grid min-h-80 place-items-center p-8 text-center">
                            <div class="flex max-w-sm flex-col items-center gap-3">
                                <span class="grid size-14 place-items-center rounded-2xl bg-blue-50 text-blue-700" aria-hidden="true">
                                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-9.5A7.5 7.5 0 0 1 10.5 4H12a8 8 0 0 1 8 7.5Z"/>
                                    </svg>
                                </span>
                                <h2 class="font-bold text-slate-900" id="ticket-chat-title">Pilih tiket bantuan</h2>
                                <p class="text-sm leading-relaxed text-slate-500">Pilih tiket di sebelah kiri untuk membaca riwayat percakapan dan mengirim balasan.</p>
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        @else
            <section class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="faq-management-title">
                <header class="flex flex-col gap-1">
                    <h2 class="text-lg font-bold text-slate-900" id="faq-management-title">Kelola Pertanyaan Umum</h2>
                    <p class="text-sm text-slate-500">Atur kategori, urutan, dan role Guru atau Siswa yang dapat melihat setiap FAQ.</p>
                </header>

                <form class="grid gap-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4 sm:grid-cols-2 lg:grid-cols-3 sm:p-5" method="POST" action="{{ route('admin.pusat-bantuan.faq.store') }}">
                    @csrf
                    <h3 class="text-sm font-bold text-slate-800 sm:col-span-2 lg:col-span-3">Tambah FAQ</h3>
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                        Kategori
                        <input class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="kategori" value="{{ old('kategori') }}" maxlength="100" required placeholder="Contoh: Akun & Login">
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                        Urutan
                        <input class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="number" name="urutan" value="{{ old('urutan', 0) }}" min="0" required>
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                        Tampilkan kepada
                        <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="target_role" required>
                            <option value="keduanya" @selected(old('target_role', 'keduanya') === 'keduanya')>Guru &amp; Siswa</option>
                            <option value="guru" @selected(old('target_role') === 'guru')>Guru saja</option>
                            <option value="siswa" @selected(old('target_role') === 'siswa')>Siswa saja</option>
                        </select>
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                        Pertanyaan
                        <input class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="pertanyaan" value="{{ old('pertanyaan') }}" maxlength="255" required>
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                        Jawaban
                        <textarea class="min-h-28 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="jawaban" maxlength="10000" required>{{ old('jawaban') }}</textarea>
                    </label>
                    <div class="sm:col-span-2">
                        <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" type="submit">Tambah Pertanyaan</button>
                    </div>
                </form>

                <div class="flex flex-col gap-3">
                    @forelse ($faqs as $faq)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $faq->kategori }}</span>
                                        <span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">
                                            {{ match ($faq->target_role) {
                                                'guru' => 'Guru saja',
                                                'siswa' => 'Siswa saja',
                                                default => 'Guru & Siswa',
                                            } }}
                                        </span>
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $faq->is_aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $faq->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                        <span class="text-xs text-slate-500">Urutan {{ $faq->urutan }}</span>
                                    </div>
                                    <h3 class="mt-2 break-words font-semibold text-slate-900">{{ $faq->pertanyaan }}</h3>
                                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-slate-600">{{ $faq->jawaban }}</p>
                                </div>
                                <div class="flex shrink-0 flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.pusat-bantuan.faq.toggle', $faq) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50" type="submit">{{ $faq->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pusat-bantuan.faq.destroy', $faq) }}" onsubmit="return confirm('Hapus pertanyaan umum ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </div>

                            <details class="mt-4 border-t border-slate-100 pt-3">
                                <summary class="w-fit cursor-pointer text-xs font-semibold text-blue-700">Edit pertanyaan</summary>
                                <form class="mt-4 grid gap-4 sm:grid-cols-2" method="POST" action="{{ route('admin.pusat-bantuan.faq.update', $faq) }}">
                                    @csrf
                                    @method('PUT')
                                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                                        Kategori
                                        <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="kategori" value="{{ $faq->kategori }}" maxlength="100" required>
                                    </label>
                                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                                        Urutan
                                        <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="number" name="urutan" value="{{ $faq->urutan }}" min="0" required>
                                    </label>
                                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                                        Tampilkan kepada
                                        <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="target_role" required>
                                            <option value="keduanya" @selected($faq->target_role === 'keduanya')>Guru &amp; Siswa</option>
                                            <option value="guru" @selected($faq->target_role === 'guru')>Guru saja</option>
                                            <option value="siswa" @selected($faq->target_role === 'siswa')>Siswa saja</option>
                                        </select>
                                    </label>
                                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                                        Pertanyaan
                                        <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="pertanyaan" value="{{ $faq->pertanyaan }}" maxlength="255" required>
                                    </label>
                                    <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                                        Jawaban
                                        <textarea class="min-h-28 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="jawaban" maxlength="10000" required>{{ $faq->jawaban }}</textarea>
                                    </label>
                                    <div class="sm:col-span-2">
                                        <button class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800" type="submit">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </details>
                        </article>
                    @empty
                        <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Belum ada FAQ. Tambahkan pertanyaan umum pertama di atas.</p>
                    @endforelse
                </div>
            </section>
        @endif
    </section>
@endsection
