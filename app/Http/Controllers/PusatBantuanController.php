<?php

namespace App\Http\Controllers;

use App\Http\Resources\BantuanTokenPesanResource;
use App\Models\BantuanToken;
use App\Models\BantuanTokenPesan;
use App\Models\PusatBantuanFaq;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class PusatBantuanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeTokenQuery = $user->bantuanTokens()
            ->with([
                'pesans' => fn (HasMany $query) => $query
                    ->with('user')
                    ->orderBy('created_at')
                    ->orderBy('id'),
            ])
            ->whereIn('status', ['menunggu', 'dibalas']);
        $activeToken = $request->filled('token')
            ? $activeTokenQuery->whereKey($request->integer('token'))->first()
            : $activeTokenQuery->latest('created_at')->first();
        $faqs = PusatBantuanFaq::query()
            ->where('is_aktif', true)
            ->whereIn('target_role', [$user->role->name, 'keduanya'])
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('pusat-bantuan.user', [
            'activeToken' => $activeToken,
            'chatMessages' => $activeToken
                ? BantuanTokenPesanResource::collection($activeToken->pesans)->resolve($request)
                : [],
            'faqs' => $faqs,
            'helpRoute' => $user->hasRole('guru') ? 'guru.pusat-bantuan' : 'siswa.pusat-bantuan',
        ]);
    }

    public function messages(Request $request, BantuanToken $bantuanToken): JsonResponse
    {
        $user = $request->user();
        $canAccessToken = $user->hasRole('admin')
            || (int) $bantuanToken->user_id === (int) $user->getKey();

        abort_unless($canAccessToken, 404);

        $validated = $request->validate([
            'after_id' => ['sometimes', 'integer', 'min:0'],
        ]);
        $messagesQuery = $bantuanToken->pesans()
            ->with('user')
            ->orderBy('id');

        if (isset($validated['after_id'])) {
            $messagesQuery->where('id', '>', $validated['after_id']);
        }

        return response()->json([
            'messages' => BantuanTokenPesanResource::collection($messagesQuery->get())->resolve($request),
            'status_token' => $bantuanToken->status,
        ]);
    }

    public function storeMessage(Request $request, BantuanToken $bantuanToken): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $canAccessToken = $isAdmin
            || (int) $bantuanToken->user_id === (int) $user->getKey();

        abort_unless($canAccessToken, 404);

        $validated = $request->validate([
            'pesan' => ['nullable', 'required_without:lampiran', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'image', 'mimes:jpg,png,webp', 'max:2048'],
        ]);
        $tokenId = $bantuanToken->getKey();

        /** @var array{message: BantuanTokenPesan, status_token: string} $result */
        $result = DB::transaction(function () use ($request, $tokenId, $user, $isAdmin, $validated): array {
            $activeToken = BantuanToken::query()
                ->whereKey($tokenId)
                ->lockForUpdate()
                ->firstOrFail();
            $canAccessToken = $isAdmin
                || (int) $activeToken->user_id === (int) $user->getKey();

            abort_unless($canAccessToken, 404);
            abort_if($activeToken->status === 'selesai', 404);

            $attachmentPath = $this->storeAttachment($request);
            $activeToken->update(['status' => $isAdmin ? 'dibalas' : 'menunggu']);
            $message = $activeToken->pesans()->create([
                'user_id' => $user->getKey(),
                'pesan' => trim((string) ($validated['pesan'] ?? '')),
                'lampiran' => $attachmentPath,
                'is_admin' => $isAdmin,
            ]);

            return [
                'message' => $message->load('user'),
                'status_token' => $activeToken->status,
            ];
        });

        return response()->json([
            'message' => (new BantuanTokenPesanResource($result['message']))->resolve($request),
            'status_token' => $result['status_token'],
        ], 201);
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:100'],
            'subjek' => ['required', 'string', 'max:255'],
            'pesan' => ['required', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'image', 'mimes:jpg,png,webp', 'max:2048'],
        ]);
        $user = $request->user();

        /** @var array{token: BantuanToken, created: bool} $result */
        $result = DB::transaction(function () use ($request, $user, $validated): array {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $activeToken = $lockedUser->bantuanTokens()
                ->whereIn('status', ['menunggu', 'dibalas'])
                ->latest('created_at')
                ->first();

            if ($activeToken !== null) {
                return ['token' => $activeToken, 'created' => false];
            }

            $year = now(config('app.local_timezone'))->format('Y');
            $token = BantuanToken::query()->create([
                'kode_token' => 'TKN-'.$year.'-PENDING-'.Str::uuid(),
                'user_id' => $lockedUser->getKey(),
                'role_pengirim' => $user->role->name,
                'subjek' => $validated['subjek'],
                'kategori' => $validated['kategori'],
                'status' => 'menunggu',
            ]);
            $token->update([
                'kode_token' => 'TKN-'.$year.'-'.str_pad((string) $token->getKey(), 4, '0', STR_PAD_LEFT),
            ]);

            $attachmentPath = $this->storeAttachment($request);
            $token->pesans()->create([
                'user_id' => $lockedUser->getKey(),
                'pesan' => $validated['pesan'],
                'lampiran' => $attachmentPath,
                'is_admin' => false,
            ]);

            return ['token' => $token, 'created' => true];
        });
        $token = $result['token'];
        $statusMessage = $result['created']
            ? 'Token bantuan berhasil dibuat.'
            : 'Anda sudah memiliki token aktif. Ruang chat dibuka kembali.';

        return redirect()
            ->route($user->hasRole('guru') ? 'guru.pusat-bantuan' : 'siswa.pusat-bantuan')
            ->with('status', $statusMessage);
    }

    private function storeAttachment(Request $request): ?string
    {
        $attachment = $request->file('lampiran');

        if ($attachment === null) {
            return null;
        }

        $path = $attachment->store('bantuan-token-lampiran', 'local');

        if ($path === false) {
            throw new RuntimeException('Lampiran pesan bantuan tidak dapat disimpan.');
        }

        return $path;
    }
}
