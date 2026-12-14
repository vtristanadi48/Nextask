@extends('layouts.dashboard')

@section('title', 'Pusat Bantuan - Nextask')

@section('content')
    <section class="mx-auto flex max-w-6xl flex-col gap-6">
        <header class="rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-6 shadow-sm sm:p-8">
            <p class="text-sm font-semibold uppercase tracking-[0.16em] text-blue-700">Bantuan Nextask</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pusat Bantuan</h1>
            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-600 sm:text-base">Temukan jawaban dari pertanyaan umum atau hubungi Admin melalui token bantuan.</p>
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

        <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="faq-title" x-data="{ search: '' }">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div class="flex flex-col gap-1">
                    <h2 class="text-lg font-bold text-slate-900" id="faq-title">Pertanyaan Umum</h2>
                    <p class="text-sm text-slate-500">Cari topik atau buka pertanyaan untuk membaca jawabannya.</p>
                </div>
                <label class="flex w-full flex-col gap-1.5 text-sm font-medium text-slate-700 sm:max-w-sm">
                    <span class="sr-only">Cari FAQ</span>
                    <input class="rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100" type="search" x-model.debounce.150ms="search" autocomplete="off" placeholder="Cari pertanyaan atau kategori...">
                </label>
            </header>

            <div class="flex flex-col gap-3" x-ref="faqList">
                @forelse ($faqs as $faq)
                    <details class="group rounded-xl border border-slate-200 p-4 transition open:border-blue-200 open:bg-blue-50/30" data-faq-item x-show="search.trim() === '' || $el.textContent.toLowerCase().includes(search.trim().toLowerCase())">
                        <summary class="flex cursor-pointer list-none items-start justify-between gap-4">
                            <span class="flex min-w-0 flex-col gap-2">
                                <span class="w-fit rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700">{{ $faq->kategori }}</span>
                                <span class="break-words text-sm font-semibold leading-relaxed text-slate-900">{{ $faq->pertanyaan }}</span>
                            </span>
                            <svg class="mt-1 size-4 shrink-0 text-slate-500 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </summary>
                        <p class="mt-4 whitespace-pre-line break-words border-t border-slate-100 pt-4 text-sm leading-relaxed text-slate-600">{{ $faq->jawaban }}</p>
                    </details>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">Belum ada pertanyaan umum yang tersedia.</p>
                @endforelse
            </div>
        </section>

        <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="my-ticket-title">
            <header class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900" id="my-ticket-title">Token Bantuan Saya</h2>
                    <p class="mt-1 text-sm text-slate-500">Percakapan pribadi Anda dengan Admin Nextask.</p>
                </div>
            </header>

            @if ($activeToken)
                @include('pusat-bantuan.chat-room', [
                    'token' => $activeToken,
                    'chatMessages' => $chatMessages,
                    'isAdmin' => false,
                    'returnRoute' => $helpRoute,
                ])
            @else
                <div x-data="{ formOpen: @js($errors->any()) }" class="rounded-xl border border-dashed border-blue-200 bg-blue-50/40 p-5 sm:p-6">
                    <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold text-slate-900">Butuh bantuan lebih lanjut?</p>
                            <p class="mt-1 text-sm text-slate-600">Buat token bantuan untuk mulai percakapan pribadi dengan Admin.</p>
                        </div>
                        <button class="inline-flex shrink-0 items-center justify-center rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" type="button" @click="formOpen = !formOpen">
                            Buka Token Bantuan Baru
                        </button>
                    </div>

                    <form class="mt-5 grid gap-4 border-t border-blue-100 pt-5 sm:grid-cols-2" method="POST" action="{{ route($helpRoute.'.token.store') }}" enctype="multipart/form-data" x-show="formOpen" x-cloak>
                        @csrf
                        <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                            Kategori kendala
                            <select class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="kategori" required>
                                <option value="">Pilih kategori</option>
                                @foreach (['Umum', 'Akun & Login', 'Tugas & Ujian', 'Jadwal', 'Lainnya'] as $category)
                                    <option value="{{ $category }}" @selected(old('kategori') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700">
                            Subjek
                            <input class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="subjek" value="{{ old('subjek') }}" maxlength="255" required placeholder="Ringkas kendala Anda">
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                            Pesan awal
                            <textarea class="min-h-28 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-100" name="pesan" maxlength="5000" required placeholder="Ceritakan kendala yang Anda alami...">{{ old('pesan') }}</textarea>
                        </label>
                        <label class="flex flex-col gap-1.5 text-sm font-medium text-slate-700 sm:col-span-2">
                            Lampiran gambar (opsional)
                            <input class="w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700" type="file" name="lampiran" accept="image/jpeg,image/png,image/webp">
                            <span class="text-xs font-normal text-slate-500">Maksimal 2 MB; format JPG, PNG, atau WEBP.</span>
                        </label>
                        <div class="sm:col-span-2">
                            <button class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700" type="submit">Kirim &amp; Buka Ruang Chat</button>
                        </div>
                    </form>
                </div>
            @endif
        </section>
    </section>
@endsection
