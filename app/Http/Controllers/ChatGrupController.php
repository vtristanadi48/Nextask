<?php

namespace App\Http\Controllers;

use App\Models\ChatGrup;
use App\Models\ChatGrupAnggota;
use App\Models\ChatGrupChecklist;
use App\Models\ChatGrupPesan;
use App\Models\Kelas;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ChatGrupController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $grups = ChatGrup::query()
            ->whereHas('anggota', fn ($query) => $query->where('user_id', $user->id))
            ->with(['anggota.user.role', 'pembuat', 'tugas.mataPelajaran', 'kelas', 'pesanTerakhir.pengirim'])
            ->withCount([
                'pesans',
                'checklists',
                'checklists as checklists_selesai_count' => fn ($query) => $query->where('is_selesai', true),
            ])
            ->orderByDesc('updated_at')
            ->get();

        $selected = null;

        if ($request->filled('grup')) {
            $candidate = ChatGrup::with([
                'anggota.user.role',
                'pembuat',
                'tugas.mataPelajaran',
                'tugas.kelas',
                'kelas',
                'checklists.penanggungJawab',
                'checklists.pembuat',
            ])->find($request->integer('grup'));

            if ($candidate instanceof ChatGrup && Gate::forUser($user)->allows('akses-chat-grup', $candidate)) {
                $selected = $candidate;
            }
        }

        if ($selected === null) {
            $selected = $grups->first();
        }

        if ($selected !== null && ! $selected->relationLoaded('checklists')) {
            $selected->load(['anggota.user.role', 'checklists.penanggungJawab', 'checklists.pembuat']);
        }

        if ($selected !== null) {
            $selected->anggota()
                ->where('user_id', $user->getKey())
                ->update(['last_read_message_id' => $selected->pesans()->max('id') ?? 0]);

            $selected->setRelation(
                'pesans',
                $selected->pesans()->with('pengirim.role')->reorder('id', 'desc')->limit(100)->get()->reverse()->values(),
            );
        }

        $initialPesans = $selected?->pesans
            ?->map(fn (ChatGrupPesan $pesan) => $this->formatPesan($pesan))
            ->values()
            ->all() ?? [];
        $temanSekelas = $this->daftarTemanSekelas($user);
        $tugasTersedia = $this->daftarTugasTersedia($user);
        $semuaKontak = $this->daftarSemuaKontak($user);

        return view('chat.index', [
            'grups' => $grups,
            'selected' => $selected,
            'initialPesans' => $initialPesans,
            'temanSekelas' => $temanSekelas,
            'tugasTersedia' => $tugasTersedia,
            'semuaKontak' => $semuaKontak,
            'userRole' => $user->role?->name,
        ]);
    }

    public function storePribadi(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
        ], [
            'target_user_id.required' => 'Pilih pengguna yang ingin diajak chat.',
            'target_user_id.exists' => 'Pengguna tidak ditemukan.',
        ]);

        $targetId = (int) $validated['target_user_id'];

        if ($targetId === $user->id) {
            return back()->withErrors(['target_user_id' => 'Tidak bisa memulai chat dengan diri sendiri.']);
        }

        $targetUser = User::with('role')->find($targetId);

        if ($targetUser === null) {
            return back()->withErrors(['target_user_id' => 'Pengguna tidak ditemukan.']);
        }

        if ($user->hasRole('siswa') && $targetUser->hasRole('admin')) {
            abort(403, 'Siswa tidak dapat memulai obrolan langsung dengan Admin. Gunakan menu Pusat Bantuan.');
        }

        $existing = ChatGrup::where('tipe', 'pribadi')
            ->whereHas('anggota', fn ($q) => $q->where('user_id', $user->id))
            ->whereHas('anggota', fn ($q) => $q->where('user_id', $targetId))
            ->has('anggota', '=', 2)
            ->first();

        if ($existing !== null) {
            return redirect()->route('chat.index', ['grup' => $existing->id]);
        }

        $grup = DB::transaction(function () use ($user, $targetUser) {
            $grup = ChatGrup::create([
                'nama_grup' => $user->name.' & '.$targetUser->name,
                'deskripsi' => null,
                'kelas_id' => null,
                'tugas_id' => null,
                'created_by' => $user->id,
                'tipe' => 'pribadi',
            ]);

            ChatGrupAnggota::create([
                'chat_grup_id' => $grup->id,
                'user_id' => $user->id,
                'role_grup' => 'anggota',
            ]);

            ChatGrupAnggota::create([
                'chat_grup_id' => $grup->id,
                'user_id' => $targetUser->id,
                'role_grup' => 'anggota',
            ]);

            return $grup;
        });

        return redirect()->route('chat.index', ['grup' => $grup->id]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_grup' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'tugas_id' => ['nullable', 'exists:tugas_pelajarans,id'],
            'anggota' => ['nullable', 'array'],
            'anggota.*' => ['integer', 'distinct', 'exists:users,id'],
        ], [
            'nama_grup.required' => 'Nama grup wajib diisi.',
            'tugas_id.exists' => 'Tugas yang dipilih tidak valid.',
            'anggota.*.exists' => 'Salah satu anggota tidak ditemukan.',
        ]);

        $tugas = null;

        if (! empty($validated['tugas_id'])) {
            $tugas = $this->tugasTersediaQuery($user)->whereKey($validated['tugas_id'])->first();

            if ($tugas === null) {
                return back()->withErrors(['tugas_id' => 'Tugas tidak tersedia untuk Anda.'])->withInput();
            }
        }

        $temanSekelas = $this->daftarTemanSekelas($user);
        $temanValid = $temanSekelas->pluck('id')->all();
        $anggotaIds = collect($validated['anggota'] ?? [])
            ->reject(fn (int $id) => $id === $user->id)
            ->unique()
            ->filter(fn (int $id) => in_array($id, $temanValid, true))
            ->values();

        $grup = DB::transaction(function () use ($user, $validated, $tugas, $anggotaIds) {
            $grup = ChatGrup::create([
                'nama_grup' => $validated['nama_grup'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'kelas_id' => $tugas?->kelas_id,
                'tugas_id' => $tugas?->id,
                'created_by' => $user->id,
                'tipe' => 'tugas_kelompok',
            ]);

            ChatGrupAnggota::create([
                'chat_grup_id' => $grup->id,
                'user_id' => $user->id,
                'role_grup' => 'ketua',
            ]);

            foreach ($anggotaIds as $anggotaId) {
                ChatGrupAnggota::create([
                    'chat_grup_id' => $grup->id,
                    'user_id' => $anggotaId,
                    'role_grup' => 'anggota',
                ]);
            }

            if ($tugas !== null) {
                foreach ([
                    'Pembagian materi & referensi',
                    'Penyusunan hasil tugas',
                    'Review & pengumpulan akhir',
                ] as $judul) {
                    ChatGrupChecklist::create([
                        'chat_grup_id' => $grup->id,
                        'judul_item' => $judul,
                        'created_by' => $user->id,
                    ]);
                }
            }

            return $grup;
        });

        return redirect()
            ->route('chat.index', ['grup' => $grup->id])
            ->with('chat_status', 'Grup "'.$grup->nama_grup.'" berhasil dibuat.');
    }

    public function hide(Request $request, ChatGrup $grup)
    {
        Gate::authorize('akses-chat-grup', $grup);

        $grup->anggota()
            ->where('user_id', $request->user()->id)
            ->firstOrFail()
            ->delete();

        return response()->json(['deleted' => true]);
    }

    public function pesans(Request $request, ChatGrup $grup)
    {
        Gate::authorize('akses-chat-grup', $grup);

        $afterId = max(0, $request->integer('after_id'));

        $pesans = $grup->pesans()
            ->with('pengirim.role')
            ->where('id', '>', $afterId)
            ->orderBy('id')
            ->limit(100)
            ->get();

        if ($pesans->isNotEmpty()) {
            $grup->anggota()
                ->where('user_id', $request->user()->getKey())
                ->update(['last_read_message_id' => $pesans->max('id')]);
        }

        $checklistItems = $grup->checklists()->with('penanggungJawab')->orderBy('id')->get();

        return response()->json([
            'pesans' => $pesans
                ->map(fn (ChatGrupPesan $pesan) => $this->formatPesan($pesan))
                ->values(),
            'checklists' => $checklistItems
                ->map(fn (ChatGrupChecklist $item) => [
                    'id' => $item->id,
                    'judul_item' => $item->judul_item,
                    'ditugaskan_ke' => $item->ditugaskan_ke,
                    'penanggung_jawab' => $item->penanggungJawab?->name,
                    'is_selesai' => $item->is_selesai,
                    'created_by' => $item->created_by,
                    'can_delete' => $item->created_by === $request->user()->id,
                ])
                ->values(),
        ]);
    }

    public function storePesan(Request $request, ChatGrup $grup)
    {
        Gate::authorize('akses-chat-grup', $grup);

        $validated = $request->validate([
            'pesan' => ['required_without:lampiran', 'nullable', 'string', 'max:4000'],
            'lampiran' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt'],
        ], [
            'pesan.required_without' => 'Tulis pesan atau sertakan lampiran.',
            'lampiran.max' => 'Ukuran lampiran maksimal 10 MB.',
            'lampiran.mimes' => 'Format lampiran tidak didukung.',
        ]);

        $lampiranPath = null;

        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('chat-lampiran', 'public');
        }

        $pesan = ChatGrupPesan::create([
            'chat_grup_id' => $grup->id,
            'user_id' => $request->user()->id,
            'pesan' => $validated['pesan'] ?? null,
            'lampiran' => $lampiranPath,
        ]);

        $pesan->load('pengirim.role');

        return response()->json([
            'pesan' => $this->formatPesan($pesan),
        ], 201);
    }

    public function storeChecklist(Request $request, ChatGrup $grup)
    {
        Gate::authorize('akses-chat-grup', $grup);

        $validated = $request->validate([
            'judul_item' => ['required', 'string', 'max:150'],
            'ditugaskan_ke' => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'judul_item.required' => 'Judul item checklist wajib diisi.',
        ]);

        $anggotaIds = $grup->anggota()->pluck('user_id')->all();

        $ditugaskanKe = $validated['ditugaskan_ke'] ?? null;

        if ($ditugaskanKe !== null && ! in_array($ditugaskanKe, $anggotaIds, true)) {
            return back()->withErrors(['ditugaskan_ke' => 'Penanggung jawab harus anggota grup.']);
        }

        ChatGrupChecklist::create([
            'chat_grup_id' => $grup->id,
            'judul_item' => $validated['judul_item'],
            'ditugaskan_ke' => $ditugaskanKe,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('chat_status', 'Item checklist ditambahkan.');
    }

    public function toggleChecklist(Request $request, ChatGrupChecklist $checklist)
    {
        $grup = $checklist->grup()->first();

        Gate::authorize('akses-chat-grup', $grup);

        $checklist->update(['is_selesai' => ! $checklist->is_selesai]);

        if ($request->expectsJson()) {
            $checklist->load('penanggungJawab');

            return response()->json([
                'id' => $checklist->id,
                'is_selesai' => $checklist->is_selesai,
                'checklists' => $grup->checklists()->with('penanggungJawab')->orderBy('id')->get()
                    ->map(fn (ChatGrupChecklist $item) => [
                        'id' => $item->id,
                        'judul_item' => $item->judul_item,
                        'ditugaskan_ke' => $item->ditugaskan_ke,
                        'penanggung_jawab' => $item->penanggungJawab?->name,
                        'is_selesai' => $item->is_selesai,
                        'created_by' => $item->created_by,
                        'can_delete' => $item->created_by === $request->user()->id,
                    ])->values(),
            ]);
        }

        return back();
    }

    public function destroyChecklist(Request $request, ChatGrupChecklist $checklist)
    {
        $grup = $checklist->grup()->first();

        Gate::authorize('akses-chat-grup', $grup);

        if ($checklist->created_by !== $request->user()->id) {
            abort(403, 'Anda hanya dapat menghapus item checklist yang Anda buat.');
        }

        $checklist->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('chat_status', 'Item checklist dihapus.');
    }

    protected function formatPesan(ChatGrupPesan $pesan): array
    {
        $pengirim = $pesan->pengirim;
        $lampiranUrl = $pesan->lampiran ? Storage::disk('public')->url($pesan->lampiran) : null;
        $lampiranExtension = strtolower(pathinfo($pesan->lampiran ?? '', PATHINFO_EXTENSION));

        return [
            'id' => $pesan->id,
            'user_id' => $pesan->user_id,
            'nama' => $pengirim?->name ?? 'Pengguna',
            'role' => $pengirim?->role?->name ?? null,
            'avatar_url' => $pengirim?->profile_photo_url,
            'is_guru' => $pengirim?->hasRole('guru'),
            'pesan' => $pesan->pesan,
            'lampiran_url' => $lampiranUrl,
            'lampiran' => $pesan->lampiran,
            'lampiran_name' => $pesan->lampiran ? basename($pesan->lampiran) : null,
            'lampiran_is_image' => in_array($lampiranExtension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
            'created_at' => $pesan->created_at?->copy()->setTimezone(config('app.local_timezone'))->format('H:i'),
        ];
    }

    protected function daftarSemuaKontak(User $user)
    {
        return User::query()
            ->where('id', '!=', $user->id)
            ->when(
                $user->hasRole('siswa'),
                fn ($query) => $query->whereHas('role', fn ($roleQuery) => $roleQuery->where('name', '!=', 'admin')),
            )
            ->with('role:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'profile_photo_path', 'role_id']);
    }

    protected function daftarTemanSekelas(User $user)
    {
        if ($user->hasRole('admin')) {
            return User::query()
                ->where('id', '!=', $user->id)
                ->with('role:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'profile_photo_path', 'role_id']);
        }

        if ($user->hasRole('siswa')) {
            $kelasId = $user->siswaProfile?->kelas_id;

            if ($kelasId === null) {
                return collect();
            }

            return User::query()
                ->where('users.id', '!=', $user->id)
                ->whereHas('role', fn ($query) => $query->where('name', 'siswa'))
                ->whereHas('siswaProfile', fn ($query) => $query->where('kelas_id', $kelasId))
                ->with('role:id,name')
                ->orderBy('users.name')
                ->get(['users.id', 'users.name', 'users.profile_photo_path', 'users.role_id']);
        }

        if ($user->hasRole('guru')) {
            $kelasIds = Kelas::query()->pluck('id');

            return User::query()
                ->whereHas('role', fn ($query) => $query->where('name', 'siswa'))
                ->whereHas('siswaProfile', fn ($query) => $query->whereIn('kelas_id', $kelasIds))
                ->with('role:id,name')
                ->orderBy('users.name')
                ->get(['users.id', 'users.name', 'users.profile_photo_path', 'users.role_id']);
        }

        return collect();
    }

    protected function daftarTugasTersedia(User $user)
    {
        return $this->tugasTersediaQuery($user)
            ->orderBy('tugas_pelajarans.tenggat_waktu')
            ->get([
                'tugas_pelajarans.id',
                'tugas_pelajarans.judul',
                'tugas_pelajarans.tenggat_waktu',
                'mata_pelajarans.nama_mapel',
                'kelas.nama_kelas',
            ]);
    }

    protected function tugasTersediaQuery(User $user)
    {
        $query = TugasPelajaran::query()
            ->join('mata_pelajarans', 'mata_pelajarans.id', '=', 'tugas_pelajarans.mata_pelajaran_id')
            ->join('kelas', 'kelas.id', '=', 'tugas_pelajarans.kelas_id')
            ->select('tugas_pelajarans.*');

        if ($user->hasRole('admin')) {
            return $query;
        }

        if ($user->hasRole('siswa')) {
            $kelasId = $user->siswaProfile?->kelas_id;

            return $query->where('tugas_pelajarans.kelas_id', $kelasId ?? 0);
        }

        if ($user->hasRole('guru')) {
            $guruProfileId = $user->guruProfile?->id;

            return $query->where('tugas_pelajarans.guru_profile_id', $guruProfileId ?? 0);
        }

        return $query->whereRaw('1 = 0');
    }
}
