<?php

namespace App\Http\Controllers;

use App\Models\BantuanTokenPesan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BantuanTokenPesanController extends Controller
{
    public function download(Request $request, BantuanTokenPesan $bantuanTokenPesan): StreamedResponse
    {
        $user = $request->user();
        $token = $bantuanTokenPesan->bantuanToken;
        $canDownload = $user->hasRole('admin')
            || ((int) $token->user_id === (int) $user->getKey() && $token->status !== 'selesai');

        abort_unless($canDownload, 404);
        abort_if(
            $bantuanTokenPesan->lampiran === null
                || ! Storage::disk('local')->exists($bantuanTokenPesan->lampiran),
            404,
        );

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response($bantuanTokenPesan->lampiran);
        }

        return Storage::disk('local')->download($bantuanTokenPesan->lampiran);
    }
}
