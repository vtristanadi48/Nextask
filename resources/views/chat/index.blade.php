@extends('layouts.dashboard')

@php
    $selectedGrup = $selected;
    $tugas = $selectedGrup?->tugas;
    $isPribadi = $selectedGrup?->tipe === 'pribadi';
    $isTugasKelompok = $selectedGrup?->tipe === 'tugas_kelompok';
    $inisialNama = fn (string $name): string => collect(explode(' ', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_substr($part, 0, 1))
        ->implode('');
    $pengumpulanSaya = null;

    if ($tugas !== null && auth()->user()->hasRole('siswa')) {
        $siswaProfileId = auth()->user()->siswaProfile?->id;
        $pengumpulanSaya = $tugas->pengumpulanTugas->firstWhere('siswa_profile_id', $siswaProfileId);
    }

    // Untuk chat pribadi: tampilkan nama lawan bicara
    $lawan = null;
    if ($isPribadi && $selectedGrup !== null) {
        $lawan = $selectedGrup->anggota
            ->first(fn ($a) => $a->user_id !== auth()->id())
            ?->user;
    }

    // Format daftar grup untuk Alpine
    $grupsForJs = $grups->map(function ($g) {
        $isPribadi = $g->tipe === 'pribadi';
        if ($isPribadi) {
            $lawan = $g->anggota->first(fn ($a) => $a->user_id !== auth()->id())?->user;
            $displayName = $lawan?->name ?? $g->nama_grup;
            $roleName = $lawan?->role?->name ?? null;
            $avatarUrl = $lawan?->profile_photo_url;
            $meta = 'Pribadi';
        } else {
            $displayName = $g->nama_grup;
            $roleName = null;
            $avatarUrl = $g->pembuat?->profile_photo_url;
            $meta = $g->tugas !== null ? 'Tugas: ' . $g->tugas->judul : 'Grup Tugas';
        }
        $lastMsg = $g->pesanTerakhir instanceof \Illuminate\Database\Eloquent\Collection
            ? $g->pesanTerakhir->first()
            : $g->pesanTerakhir;
        return [
            'id' => $g->id,
            'tipe' => $g->tipe,
            'displayName' => $displayName,
            'meta' => $meta,
            'avatarUrl' => $avatarUrl,
            'roleName' => $roleName,
            'anggotaCount' => $g->anggota->count(),
            'checklistsTotal' => $g->checklists_count ?? 0,
            'checklistsDone' => $g->checklists_selesai_count ?? 0,
            'lastTime' => $lastMsg?->created_at?->copy()->setTimezone(config('app.local_timezone'))->format('H:i'),
            'hideUrl' => route('chat.grup.hide', ['grup' => $g->id]),
        ];
    })->values()->all();
@endphp

@section('title', 'Diskusi & Chat - Nextask')

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">

<div class="grup-chat-page"
    x-data="grupChat({
        initialGrups: @js($grupsForJs),
        selectedId: {{ $selectedGrup?->id ?? 'null' }},
        selectedTipe: @js($selectedGrup?->tipe ?? null),
        currentUserId: {{ auth()->id() }},
        initialPesans: @js($initialPesans),
        initialLastId: @js($selectedGrup?->pesans?->max('id') ?? 0),
        initialChecklists: @js($selectedGrup?->checklists?->map(fn ($c) => [
            'id' => $c->id,
            'judul_item' => $c->judul_item,
            'ditugaskan_ke' => $c->ditugaskan_ke,
            'penanggung_jawab' => $c->penanggungJawab?->name,
            'is_selesai' => $c->is_selesai,
            'created_by' => $c->created_by,
            'can_delete' => $c->created_by === auth()->id(),
        ])->values()->all() ?? []),
        checklistMembers: @js($selectedGrup?->anggota?->map(fn ($a) => [
            'id' => $a->user_id,
            'nama' => $a->user?->name,
        ])->values()->all() ?? []),
        routes: {
            index: '{{ route('chat.index') }}',
            hideGrup: '{{ url('/chat/grup') }}/:id/sembunyikan',
            pesans: '{{ $selectedGrup ? route('chat.grup.pesans', ['grup' => $selectedGrup->id]) : '' }}',
            kirimPesan: '{{ $selectedGrup ? route('chat.grup.pesan.store', ['grup' => $selectedGrup->id]) : '' }}',
            checklistStore: '{{ $selectedGrup ? route('chat.checklist.store', ['grup' => $selectedGrup->id]) : '' }}',
            checklistToggle: '{{ url('/chat/checklist') }}/:id/toggle',
            checklistDelete: '{{ url('/chat/checklist') }}/:id',
        },
    })"
>
    <div class="grup-chat-layout">
        <div class="grup-chat-heading">
            <p class="grup-chat-eyebrow">Kolaborasi</p>
            <h1>Diskusi &amp; Chat</h1>
            <p>Obrolan pribadi, diskusi tugas kelompok, bagi pembagian kerja, dan pantau progres tim Anda.</p>
        </div>

        <div class="grup-chat-grid">
            {{-- Panel Kiri --}}
            <aside class="grup-chat-list" aria-label="Daftar obrolan">
                {{-- Header dengan 2 tombol aksi --}}
                <div class="grup-chat-list-header">
                    <h2>Obrolan</h2>
                    <div class="grup-chat-list-actions">
                        <button type="button" class="grup-chat-btn-primary" x-data @click="$dispatch('open-chat-pribadi')">
                            <svg viewBox="0 0 24 24" fill="none" width="14" height="14" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            Chat Baru
                        </button>
                        <button type="button" class="grup-chat-btn-secondary" x-data @click="$dispatch('open-buat-grup')">
                            Buat Grup
                        </button>
                    </div>
                </div>
                <p class="grup-chat-error" x-show="chatError" x-text="chatError" role="alert"></p>

                {{-- Pencarian --}}
                <div class="grup-chat-search-wrap">
                    <input
                        type="search"
                        x-model="searchQuery"
                        placeholder="Cari obrolan…"
                        class="grup-chat-search-input"
                        aria-label="Cari obrolan"
                    >
                </div>

                {{-- Filter Tab --}}
                <div class="grup-chat-tabs" role="tablist" aria-label="Filter obrolan">
                    <button role="tab" :aria-selected="tabFilter === 'semua'"
                        class="grup-chat-tab" :class="tabFilter === 'semua' ? 'is-active' : ''"
                        @click="tabFilter = 'semua'" type="button">Semua</button>
                    <button role="tab" :aria-selected="tabFilter === 'pribadi'"
                        class="grup-chat-tab" :class="tabFilter === 'pribadi' ? 'is-active' : ''"
                        @click="tabFilter = 'pribadi'" type="button">Pribadi</button>
                    <button role="tab" :aria-selected="tabFilter === 'tugas_kelompok'"
                        class="grup-chat-tab" :class="tabFilter === 'tugas_kelompok' ? 'is-active' : ''"
                        @click="tabFilter = 'tugas_kelompok'" type="button">Grup Tugas</button>
                </div>

                {{-- Daftar Obrolan --}}
                <div class="grup-chat-items">
                    <template x-for="grup in filteredGrups" :key="grup.id">
                        <div class="grup-chat-item-row" :class="selectedId === grup.id ? 'is-active' : ''">
                            <button
                                type="button"
                                class="grup-chat-item"
                                @click="pilihGrup(grup.id)"
                            >
                                <span class="grup-chat-item-avatar" aria-hidden="true">
                                    <img
                                        x-show="grup.avatarUrl"
                                        :src="grup.avatarUrl"
                                        alt=""
                                        class="grup-chat-avatar-image"
                                    >
                                    <span x-show="!grup.avatarUrl" x-text="initials(grup.displayName)"></span>
                                </span>
                                <span class="grup-chat-item-body">
                                    <span class="grup-chat-item-name-row">
                                        <span class="grup-chat-item-name" x-text="grup.displayName"></span>
                                        <span
                                            x-show="grup.tipe === 'pribadi' && grup.roleName"
                                            class="badge-role-inline"
                                            :class="roleLabelClass(grup.roleName)"
                                            x-text="roleLabelText(grup.roleName)"
                                        ></span>
                                    </span>
                                    <span class="grup-chat-item-meta" x-text="grup.meta"></span>
                                    <span
                                        x-show="grup.tipe === 'tugas_kelompok' && grup.checklistsTotal > 0"
                                        class="grup-chat-item-progress"
                                        x-text="`${grup.checklistsDone}/${grup.checklistsTotal} checklist selesai`"
                                    ></span>
                                </span>
                                <span class="grup-chat-item-time" x-text="grup.lastTime ?? ''" x-show="grup.lastTime"></span>
                            </button>
                            <button
                                type="button"
                                class="grup-chat-item-remove"
                                :aria-label="`Hapus obrolan ${grup.displayName} dari daftar`"
                                :disabled="removingGrupId === grup.id"
                                @click.stop="hapusGrup(grup)"
                                title="Keluar atau sembunyikan obrolan"
                            >
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>
                    </template>

                    <p x-show="filteredGrups.length === 0" class="grup-chat-empty">
                        Belum ada obrolan. Mulai <strong>Chat Baru</strong> atau <strong>Buat Grup</strong>.
                    </p>
                </div>
            </aside>

            {{-- Panel Kanan / Ruang Chat --}}
            <section class="grup-chat-room" aria-label="Ruang obrolan">
                <div class="grup-chat-room-placeholder" x-show="!selectedId" x-cloak>
                    <svg viewBox="0 0 48 48" fill="none" width="48" height="48" aria-hidden="true">
                        <path d="M40 23a16 16 0 0 1-16 16H12L6 44V24A16 16 0 0 1 22 8h2a16 16 0 0 1 16 15Z" stroke="currentColor" stroke-width="2"/>
                    </svg>
                    <p>Pilih obrolan untuk mulai berdiskusi.</p>
                </div>
                @if ($selectedGrup !== null)
                <div class="grup-chat-room-content" x-show="selectedId" x-cloak>
                    {{-- Kartu Info Tugas: hanya untuk grup tugas --}}
                    @if ($tugas !== null && $isTugasKelompok)
                        <article class="grup-chat-tugas-card" x-data="{
                            deadline: {{ $tugas->tenggat_waktu?->timestamp ?? 'null' }} * 1000,
                            lewat: false,
                            teks: '',
                            hitung() {
                                if (! this.deadline) return;
                                const selisih = this.deadline - Date.now();
                                this.lewat = selisih <= 0;
                                if (this.lewat) { this.teks = 'Deadline Terlewat'; return; }
                                const totalMenit = Math.floor(selisih / 60000);
                                const hari = Math.floor(totalMenit / 1440);
                                const jam = Math.floor((totalMenit % 1440) / 60);
                                const menit = totalMenit % 60;
                                this.teks = hari > 0
                                    ? `Sisa waktu: ${hari} hari ${jam} jam`
                                    : jam > 0
                                        ? `Sisa waktu: ${jam} jam ${menit} menit`
                                        : `Sisa waktu: ${menit} menit`;
                            },
                            init() { this.hitung(); setInterval(() => this.hitung(), 60000); },
                        }">
                            <div class="grup-chat-tugas-info">
                                <span class="grup-chat-tugas-label">Tugas terkait</span>
                                <h3>{{ $tugas->judul }}</h3>
                                <p class="grup-chat-tugas-mapel">
                                    {{ $tugas->mataPelajaran?->nama_mapel ?? 'Mata pelajaran' }} ·
                                    {{ $tugas->kelas?->nama_kelas ?? '-' }} ·
                                    Deadline {{ $tugas->deadlineInLocalTimezone()->format('d M Y, H:i') }}
                                </p>
                            </div>
                            <div class="grup-chat-tugas-badges">
                                @if (auth()->user()->hasRole('siswa'))
                                    @if ($pengumpulanSaya !== null && $pengumpulanSaya->status !== 'belum_mengumpulkan')
                                        <span class="badge-status badge-status-green">Sudah Dikumpulkan</span>
                                    @else
                                        <span class="badge-status badge-status-yellow">Belum Dikumpulkan</span>
                                    @endif
                                @endif
                                <span
                                    class="badge-status"
                                    :class="lewat ? 'badge-status-red' : 'badge-status-blue'"
                                    x-text="teks"
                                ></span>
                                @if (auth()->user()->hasRole('siswa'))
                                    <a
                                        href="{{ route('siswa.pembelajaran') }}#tugas-{{ $tugas->id }}"
                                        class="grup-chat-tugas-open"
                                    >Buka Tugas</a>
                                @endif
                            </div>
                        </article>
                    @endif

                    {{-- Header ruang chat --}}
                    <div class="grup-chat-room-toolbar">
                        @if ($isPribadi && $lawan !== null)
                            <div class="grup-chat-room-toolbar-identity">
                                <span class="grup-chat-room-avatar avatar-pribadi">
                                    @if ($lawan->profile_photo_url)
                                        <img src="{{ $lawan->profile_photo_url }}" alt="" class="grup-chat-avatar-image">
                                    @else
                                        <span>{{ strtoupper($inisialNama($lawan->name)) }}</span>
                                    @endif
                                </span>
                                <span class="grup-chat-room-identity-copy">
                                    <span class="grup-chat-room-name">{{ $lawan->name }}</span>
                                    @php $lawanRole = $lawan->role?->name; @endphp
                                    @if ($lawanRole)
                                        <span class="badge-role-inline {{ 'badge-role-'.$lawanRole }}">{{ ucfirst($lawanRole) }}</span>
                                    @endif
                                </span>
                            </div>
                        @else
                            <div class="grup-chat-room-toolbar-identity">
                                <span class="grup-chat-room-avatar avatar-grup">
                                    @if ($selectedGrup->pembuat?->profile_photo_url)
                                        <img src="{{ $selectedGrup->pembuat->profile_photo_url }}" alt="" class="grup-chat-avatar-image">
                                    @else
                                        <span>{{ strtoupper($inisialNama($selectedGrup->nama_grup)) }}</span>
                                    @endif
                                </span>
                                <span class="grup-chat-room-identity-copy">
                                    <span class="grup-chat-room-name">{{ $selectedGrup->nama_grup }}</span>
                                    <span class="grup-chat-room-subtitle">{{ $selectedGrup->anggota->count() }} anggota</span>
                                </span>
                            </div>
                        @endif

                        @if ($isTugasKelompok)
                        <div class="grup-chat-toolbar-actions">
                            <span class="grup-chat-progress-chip" x-text="`${progress().selesai}/${progress().total} selesai — ${progress().persen}%`"></span>
                            <button type="button" class="grup-chat-btn-secondary" @click="checklistOpen = !checklistOpen">
                                Checklist Kelompok
                            </button>
                        </div>
                        @endif
                    </div>

                    {{-- Panel Checklist: hanya untuk grup tugas --}}
                    @if ($isTugasKelompok)
                    <div class="grup-chat-checklist-panel" x-show="checklistOpen" x-cloak x-transition>
                        <div class="grup-chat-checklist-progress">
                            <div class="grup-chat-progress-bar" aria-hidden="true">
                                <div class="grup-chat-progress-fill" :style="`width: ${progress().persen}%`"></div>
                            </div>
                            <span class="grup-chat-progress-text" x-text="`${progress().selesai}/${progress().total} selesai — ${progress().persen}%`"></span>
                        </div>

                        <ul class="grup-chat-checklist-items">
                            <template x-for="item in checklists" :key="item.id">
                                <li class="grup-chat-checklist-item" :class="item.is_selesai ? 'is-done' : ''">
                                    <label class="grup-chat-checklist-check">
                                        <input type="checkbox" :checked="item.is_selesai" @change="toggleChecklist(item)">
                                        <span x-text="item.judul_item"></span>
                                    </label>
                                    <span class="grup-chat-checklist-assignee" x-text="item.penanggung_jawab ?? 'Belum ditugaskan'"></span>
                                    @auth
                                    <button
                                        type="button"
                                        class="grup-chat-checklist-delete"
                                        x-show="item.can_delete"
                                        @click="hapusChecklist(item)"
                                        aria-label="Hapus item"
                                    >&times;</button>
                                    @endauth
                                </li>
                            </template>
                            <li x-show="checklists.length === 0" class="grup-chat-checklist-empty">
                                Belum ada item pembagian kerja.
                            </li>
                        </ul>

                        <form class="grup-chat-checklist-form" @submit.prevent="tambahChecklist">
                            <input
                                type="text"
                                x-model="newChecklistTitle"
                                placeholder="Tambah pembagian kerja baru..."
                                class="grup-chat-input"
                            >
                            <select x-model="newChecklistAssignee" class="grup-chat-input">
                                <option value="">Penanggung jawab (opsional)</option>
                                <template x-for="member in checklistMembers" :key="member.id">
                                    <option :value="member.id" x-text="member.nama"></option>
                                </template>
                            </select>
                            <button type="submit" class="grup-chat-btn-primary">Tambah</button>
                        </form>
                    </div>
                    @endif

                    {{-- Area Pesan --}}
                    <div class="grup-chat-pesans" x-ref="pesanContainer">
                        <template x-for="pesan in pesans" :key="pesan.id">
                            <div
                                class="grup-chat-pesan-row"
                                :class="pesan.user_id === currentUserId ? 'is-mine' : ''"
                            >
                                <span
                                    class="grup-chat-message-avatar"
                                    x-show="pesan.user_id !== currentUserId"
                                    aria-hidden="true"
                                >
                                    <img
                                        x-show="pesan.avatar_url"
                                        :src="pesan.avatar_url"
                                        alt=""
                                        class="grup-chat-avatar-image"
                                    >
                                    <span x-show="!pesan.avatar_url" x-text="initials(pesan.nama)"></span>
                                </span>
                                <div class="grup-chat-pesan-bubble" :class="pesan.user_id === currentUserId ? 'is-mine' : ''">
                                    <div class="grup-chat-pesan-meta">
                                        <span class="grup-chat-pesan-nama" x-text="pesan.nama"></span>
                                        <span
                                            x-show="pesan.role"
                                            class="badge-role-inline"
                                            :class="`badge-role-${pesan.role}`"
                                            x-text="roleLabelText(pesan.role)"
                                        ></span>
                                        <span class="grup-chat-pesan-waktu" x-text="pesan.created_at"></span>
                                    </div>
                                    <p class="grup-chat-pesan-teks" x-show="pesan.pesan" x-text="pesan.pesan"></p>
                                    <template x-if="pesan.lampiran_url && pesan.lampiran_is_image">
                                        <button
                                            type="button"
                                            class="grup-chat-image-button"
                                            @click="bukaPreview(pesan.lampiran_url)"
                                            :aria-label="`Lihat gambar dari ${pesan.nama} dalam ukuran penuh`"
                                        >
                                            <img
                                                :src="pesan.lampiran_url"
                                                :alt="`Gambar dari ${pesan.nama}`"
                                                class="grup-chat-message-image"
                                                loading="lazy"
                                            >
                                        </button>
                                    </template>
                                    <template x-if="pesan.lampiran_url && !pesan.lampiran_is_image">
                                        <a
                                            :href="pesan.lampiran_url"
                                            :download="pesan.lampiran_name"
                                            target="_blank"
                                            rel="noopener"
                                            class="grup-chat-file-card"
                                        >
                                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                                <path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z"/>
                                                <path d="M14 4v4h4M9 13h6M9 16h6"/>
                                            </svg>
                                            <span class="grup-chat-file-name" x-text="pesan.lampiran_name"></span>
                                            <span class="grup-chat-file-download">Unduh</span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <p x-show="pesans.length === 0" class="grup-chat-empty">
                            Belum ada pesan. Mulai obrolan sekarang.
                        </p>
                    </div>

                    {{-- Komposer --}}
                    <form class="grup-chat-composer" @submit.prevent="kirimPesan">
                        <p class="grup-chat-composer-error" x-show="sendingError" x-text="sendingError"></p>
                        <div class="grup-chat-attachment-preview" x-show="lampiranFile" x-cloak>
                            <img
                                x-show="lampiranPreviewUrl"
                                :src="lampiranPreviewUrl"
                                alt="Pratinjau lampiran"
                                class="grup-chat-attachment-thumbnail"
                            >
                            <span class="grup-chat-attachment-preview-name" x-text="lampiranFile?.name ?? ''"></span>
                            <button type="button" class="grup-chat-attachment-remove" @click="hapusLampiran" aria-label="Batalkan lampiran">&times;</button>
                        </div>
                        <div class="grup-chat-composer-row">
                            <textarea
                                x-model="draft"
                                @keydown.enter="onEnterKey($event)"
                                @paste="onPaste($event)"
                                placeholder="Tulis pesan… (Enter kirim, Shift+Enter baris baru)"
                                rows="2"
                                class="grup-chat-textarea"
                            ></textarea>
                            <label class="grup-chat-lampiran-btn" aria-label="Sertakan lampiran">
                                <input type="file" hidden x-ref="lampiranInput" @change="onLampiranChange($event)"
                                    accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt">
                                <span x-text="lampiranFile ? lampiranFile.name.slice(0, 18) + '…' : 'Lampiran'"></span>
                            </label>
                            <button type="submit" class="grup-chat-btn-primary" :disabled="sending">Kirim</button>
                        </div>
                    </form>
                </div>
                @endif
            </section>
        </div>
    </div>

    {{-- Modal Chat Pribadi Baru --}}
    <div x-data="{ open: false, search: '' }" @open-chat-pribadi.window="open = true; search = ''">
        <div class="grup-chat-modal-backdrop" x-show="open" x-cloak @click.self="open = false" @keydown.escape.window="open = false">
            <div class="grup-chat-modal" role="dialog" aria-modal="true" aria-labelledby="pribadi-modal-title">
                <div class="grup-chat-modal-header">
                    <h2 id="pribadi-modal-title">Chat Baru</h2>
                    <button type="button" class="grup-chat-modal-close" @click="open = false" aria-label="Tutup">&times;</button>
                </div>
                <p class="grup-chat-field-hint">Pilih pengguna untuk memulai obrolan pribadi.</p>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Cari nama pengguna…"
                    class="grup-chat-input"
                    style="margin-bottom: 0.75rem;"
                >
                <div class="grup-chat-kontak-list">
                    @foreach ($semuaKontak as $kontak)
                        @php $kontakRole = $kontak->role?->name; @endphp
                        <form method="POST" action="{{ route('chat.pribadi.store') }}"
                            data-nama="{{ strtolower($kontak->name) }}"
                            x-show="$el.dataset.nama.includes(search.toLowerCase())">
                            @csrf
                            <input type="hidden" name="target_user_id" value="{{ $kontak->id }}">
                            <button type="submit" class="grup-chat-kontak-item">
                                <span class="grup-chat-item-avatar avatar-pribadi">
                                    @if ($kontak->profile_photo_url)
                                        <img src="{{ $kontak->profile_photo_url }}" alt="" class="grup-chat-avatar-image">
                                    @else
                                        <span>{{ strtoupper($inisialNama($kontak->name)) }}</span>
                                    @endif
                                </span>
                                <span class="grup-chat-contact-copy">
                                    <span class="grup-chat-item-name">{{ $kontak->name }}</span>
                                    @if ($kontakRole)
                                        <span class="badge-role-inline {{ 'badge-role-'.$kontakRole }}">{{ ucfirst($kontakRole) }}</span>
                                    @endif
                                </span>
                            </button>
                        </form>
                    @endforeach
                    @if ($semuaKontak->isEmpty())
                        <p class="grup-chat-empty">Tidak ada pengguna lain.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Buat Grup Tugas --}}
    <div x-data="{ open: false }" @open-buat-grup.window="open = true">
        <div class="grup-chat-modal-backdrop" x-show="open" x-cloak @click.self="open = false" @keydown.escape.window="open = false">
            <div class="grup-chat-modal" role="dialog" aria-modal="true" aria-labelledby="grup-modal-title">
                <div class="grup-chat-modal-header">
                    <h2 id="grup-modal-title">Buat Grup Tugas</h2>
                    <button type="button" class="grup-chat-modal-close" @click="open = false" aria-label="Tutup">&times;</button>
                </div>
                <form method="POST" action="{{ route('chat.grup.store') }}">
                    @csrf
                    <div class="grup-chat-form-field">
                        <label for="nama_grup">Nama Grup</label>
                        <input id="nama_grup" name="nama_grup" type="text" required
                            placeholder="Kelompok 2 — Infografis Sejarah" class="grup-chat-input">
                        @error('nama_grup') <p class="grup-chat-field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grup-chat-form-field">
                        <label for="tugas_id">Hubungkan ke Tugas (opsional)</label>
                        <select id="tugas_id" name="tugas_id" class="grup-chat-input">
                            <option value="">— Tanpa tugas —</option>
                            @forelse ($tugasTersedia as $tugasItem)
                                <option value="{{ $tugasItem->id }}">
                                    {{ $tugasItem->judul }} · {{ $tugasItem->nama_mapel ?? '' }}
                                    (deadline {{ $tugasItem->deadlineInLocalTimezone()->format('d M Y') }})
                                </option>
                            @empty
                                <option value="" disabled>Belum ada tugas aktif</option>
                            @endforelse
                        </select>
                        @error('tugas_id') <p class="grup-chat-field-error">{{ $message }}</p> @enderror
                        <p class="grup-chat-field-hint">Jika dihubungkan ke tugas, checklist pembagian kerja awal dibuat otomatis.</p>
                    </div>

                    <div class="grup-chat-form-field">
                        <label>Pilih Anggota Grup</label>
                        <p class="grup-chat-field-hint">Anda otomatis menjadi ketua grup.</p>
                        <div class="grup-chat-member-list">
                            @forelse ($temanSekelas as $teman)
                                @php $temanRole = $teman->role?->name; @endphp
                                <label class="grup-chat-member-option">
                                    <input type="checkbox" name="anggota[]" value="{{ $teman->id }}">
                                    <span class="grup-chat-item-avatar avatar-pribadi">
                                        @if ($teman->profile_photo_url)
                                            <img src="{{ $teman->profile_photo_url }}" alt="" class="grup-chat-avatar-image">
                                        @else
                                            <span>{{ strtoupper($inisialNama($teman->name)) }}</span>
                                        @endif
                                    </span>
                                    <span class="grup-chat-contact-copy">
                                        <span class="grup-chat-item-name">{{ $teman->name }}</span>
                                        @if ($temanRole)
                                            <span class="badge-role-inline {{ 'badge-role-'.$temanRole }}">{{ ucfirst($temanRole) }}</span>
                                        @endif
                                    </span>
                                </label>
                            @empty
                                <p class="grup-chat-empty">Tidak ada anggota yang dapat diundang.</p>
                            @endforelse
                        </div>
                        @error('anggota.*') <p class="grup-chat-field-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grup-chat-modal-actions">
                        <button type="button" class="grup-chat-btn-secondary" @click="open = false">Batal</button>
                        <button type="submit" class="grup-chat-btn-primary">Buat Grup</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div
        class="grup-chat-image-preview"
        x-show="previewImageUrl"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau gambar"
        @click.self="tutupPreview"
        @keydown.escape.window="tutupPreview"
    >
        <button type="button" class="grup-chat-image-preview-close" @click="tutupPreview" aria-label="Tutup pratinjau">&times;</button>
        <img :src="previewImageUrl" alt="Gambar lampiran ukuran penuh" @click.stop>
    </div>
</div>
@endsection
