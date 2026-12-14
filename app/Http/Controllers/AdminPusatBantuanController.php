<?php

namespace App\Http\Controllers;

use App\Http\Resources\BantuanTokenPesanResource;
use App\Models\BantuanToken;
use App\Models\PusatBantuanFaq;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminPusatBantuanController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'faq' ? 'faq' : 'tokens';
        $tokens = BantuanToken::query()
            ->with('user')
            ->whereIn('status', ['menunggu', 'dibalas'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
        $selectedToken = null;

        if ($request->filled('token')) {
            $selectedToken = BantuanToken::query()
                ->with([
                    'user',
                    'pesans' => fn (HasMany $query) => $query
                        ->with('user')
                        ->orderBy('created_at')
                        ->orderBy('id'),
                ])
                ->whereIn('status', ['menunggu', 'dibalas'])
                ->whereKey($request->integer('token'))
                ->firstOrFail();
        }

        $faqs = PusatBantuanFaq::query()
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $chatMessages = $selectedToken
            ? BantuanTokenPesanResource::collection($selectedToken->pesans)->resolve($request)
            : [];

        return view('admin.pusat-bantuan', compact('chatMessages', 'faqs', 'selectedToken', 'tab', 'tokens'));
    }

    public function closeToken(BantuanToken $bantuanToken): RedirectResponse
    {
        DB::transaction(function () use ($bantuanToken): void {
            $activeToken = BantuanToken::query()
                ->whereKey($bantuanToken->getKey())
                ->whereIn('status', ['menunggu', 'dibalas'])
                ->lockForUpdate()
                ->firstOrFail();

            $activeToken->update([
                'status' => 'selesai',
                'closed_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.pusat-bantuan', ['tab' => 'tokens'])
            ->with('status', 'Token bantuan telah ditandai selesai.');
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:100'],
            'target_role' => ['required', 'in:guru,siswa,keduanya'],
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string', 'max:10000'],
            'urutan' => ['required', 'integer', 'min:0'],
        ]);

        PusatBantuanFaq::query()->create($validated);

        return redirect()
            ->route('admin.pusat-bantuan', ['tab' => 'faq'])
            ->with('status', 'Pertanyaan umum berhasil ditambahkan.');
    }

    public function updateFaq(Request $request, PusatBantuanFaq $faq): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'string', 'max:100'],
            'target_role' => ['required', 'in:guru,siswa,keduanya'],
            'pertanyaan' => ['required', 'string', 'max:255'],
            'jawaban' => ['required', 'string', 'max:10000'],
            'urutan' => ['required', 'integer', 'min:0'],
        ]);

        $faq->update($validated);

        return redirect()
            ->route('admin.pusat-bantuan', ['tab' => 'faq'])
            ->with('status', 'Pertanyaan umum berhasil diperbarui.');
    }

    public function toggleFaq(PusatBantuanFaq $faq): RedirectResponse
    {
        $faq->is_aktif = ! $faq->is_aktif;
        $faq->save();

        return redirect()
            ->route('admin.pusat-bantuan', ['tab' => 'faq'])
            ->with('status', 'Status pertanyaan umum berhasil diperbarui.');
    }

    public function destroyFaq(PusatBantuanFaq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()
            ->route('admin.pusat-bantuan', ['tab' => 'faq'])
            ->with('status', 'Pertanyaan umum berhasil dihapus.');
    }
}
