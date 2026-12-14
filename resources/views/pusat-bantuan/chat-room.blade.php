<div
    class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200"
    x-data="tokenChat(@js([
        'endpoint' => route('pusat-bantuan.token.messages', $token),
        'messages' => $chatMessages,
        'status' => $token->status,
        'isAdmin' => $isAdmin,
    ]))"
>
    <div x-show="!isClosed">
        <header class="flex flex-col gap-4 border-b border-slate-100 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-blue-700">{{ $token->kode_token }}</span>
                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-700">{{ $token->kategori }}</span>
                    <span
                        class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold"
                        :class="status === 'menunggu' ? 'bg-amber-50 text-amber-800' : 'bg-blue-50 text-blue-700'"
                        x-text="statusLabel()"
                    ></span>
                </div>
                <h2 @if ($isAdmin) id="ticket-chat-title" @endif class="mt-1 break-words text-base font-bold text-slate-900">{{ $token->subjek }}</h2>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $isAdmin ? $token->user->name.' · '.ucfirst($token->role_pengirim) : 'Percakapan dengan Admin Nextask' }}
                </p>
            </div>
            @if ($isAdmin)
                <form method="POST" action="{{ route('admin.pusat-bantuan.token.close', $token) }}" onsubmit="return confirm('Tandai token ini selesai dan tutup percakapan?')">
                    @csrf
                    <button class="inline-flex shrink-0 items-center justify-center rounded-xl border border-rose-200 px-3.5 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600" type="submit">
                        Tandai Selesai &amp; Tutup
                    </button>
                </form>
            @endif
        </header>

        <div x-ref="messageList" class="flex max-h-[34rem] min-h-64 flex-col gap-4 overflow-y-auto bg-slate-50/70 p-4 sm:p-6" aria-label="Riwayat percakapan">
            <template x-if="messages.length === 0">
                <p class="text-center text-sm text-slate-500">Belum ada pesan di percakapan ini.</p>
            </template>
            <template x-for="message in messages" :key="message.id">
                <article class="flex" :class="isMine(message) ? 'justify-end' : 'justify-start'">
                    <div class="flex max-w-[88%] flex-col gap-1.5 sm:max-w-[78%]" :class="isMine(message) ? 'items-end' : 'items-start'">
                        <div class="flex items-center gap-2 text-[11px] text-slate-500">
                            <template x-if="message.is_admin">
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 font-bold text-slate-700">Admin</span>
                            </template>
                            <template x-if="!message.is_admin">
                                <span x-text="message.nama_pengirim"></span>
                            </template>
                            <time x-text="message.waktu_formatted"></time>
                        </div>
                        <div
                            class="max-w-full break-words rounded-2xl px-4 py-3 text-sm leading-relaxed"
                            :class="isMine(message) ? 'rounded-tr-md bg-blue-700 text-white' : 'rounded-tl-md border border-slate-200 bg-white text-slate-800'"
                        >
                            <p class="whitespace-pre-wrap" x-show="message.pesan" x-text="message.pesan"></p>
                            <template x-if="message.lampiran_url">
                                <button class="mt-2 block cursor-zoom-in" type="button" @click="openImage(message.lampiran_url)" :aria-label="`Perbesar lampiran dari ${message.nama_pengirim}`">
                                    <img class="max-h-48 max-w-full rounded-lg object-contain" :src="message.lampiran_url" :alt="`Lampiran dari ${message.nama_pengirim}`" loading="lazy">
                                </button>
                            </template>
                        </div>
                    </div>
                </article>
            </template>
        </div>

        <form x-ref="form" class="flex flex-col gap-3 border-t border-slate-100 p-4 sm:p-5" method="POST" action="{{ route('pusat-bantuan.token.messages.store', $token) }}" enctype="multipart/form-data" @submit.prevent="send">
            @csrf
            <label class="sr-only" for="chat-message-{{ $token->getKey() }}">Tulis pesan</label>
            <textarea
                class="min-h-24 w-full resize-y rounded-xl border border-slate-200 px-3.5 py-3 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-100"
                id="chat-message-{{ $token->getKey() }}"
                name="pesan"
                maxlength="5000"
                placeholder="Tulis pesan... (Enter untuk mengirim, Shift + Enter untuk baris baru)"
                x-model="draft"
                @keydown.enter="handleEnter($event)"
            ></textarea>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <label class="flex flex-col gap-1 text-xs font-medium text-slate-600">
                    <span>Lampiran gambar opsional (maks. 2 MB; JPG, PNG, WEBP)</span>
                    <input class="min-w-0 max-w-60 text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-blue-50 file:px-2.5 file:py-1.5 file:font-semibold file:text-blue-700" type="file" name="lampiran" accept="image/jpeg,image/png,image/webp">
                </label>
                <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700 disabled:cursor-not-allowed disabled:opacity-60" type="submit" :disabled="isSending">
                    <span x-show="isSending" aria-hidden="true" class="size-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    <span x-text="isSending ? 'Mengirim...' : 'Kirim Pesan'"></span>
                </button>
            </div>
        </form>
    </div>

    <div x-show="isClosed" x-cloak class="grid min-h-64 place-items-center p-8 text-center" role="status">
        <div class="flex max-w-sm flex-col items-center gap-3">
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">Token Selesai</span>
            <p class="font-semibold text-slate-900">Admin telah menutup token bantuan ini.</p>
            <a class="text-sm font-semibold text-blue-700 underline underline-offset-2" href="{{ route($returnRoute) }}">Kembali ke Pusat Bantuan</a>
        </div>
    </div>

    <p x-show="errorMessage" x-cloak class="border-t border-rose-100 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert" x-text="errorMessage"></p>

    <div x-show="selectedImage" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-slate-950/80 p-4" role="dialog" aria-modal="true" aria-label="Pratinjau lampiran" @click.self="closeImage()" @keydown.escape.window="closeImage()">
        <button class="absolute right-4 top-4 rounded-lg bg-white px-3 py-2 text-sm font-semibold text-slate-900" type="button" @click="closeImage()">Tutup</button>
        <img class="max-h-[90vh] max-w-full rounded-xl object-contain" :src="selectedImage" alt="Lampiran percakapan diperbesar">
    </div>
</div>
