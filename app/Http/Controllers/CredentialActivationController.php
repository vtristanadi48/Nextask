<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;

class CredentialActivationController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->must_change_credentials, 403);

        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
                Rule::notIn([mb_strtolower($user->email)]),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $domain = mb_strtolower(substr(strrchr((string) $value, '@') ?: '', 1));

                    if (! \in_array($domain, ['gmail.com', 'googlemail.com'], true)) {
                        $fail("Gunakan alamat Gmail aktif yang belum pernah digunakan pada kolom {$attribute}.");
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat Gmail aktif wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Alamat email tersebut sudah digunakan.',
            'email.not_in' => 'Alamat email harus berbeda dari email sementara Anda.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->forceFill([
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'must_change_credentials' => false,
        ])->save();

        $dashboardRoute = match ($user->role?->name) {
            'admin' => 'admin.dashboard',
            'guru' => 'guru.dashboard',
            'siswa' => 'siswa.dashboard',
            default => abort(403),
        };

        return Redirect::route($dashboardRoute)
            ->with('status', 'Email dan password berhasil diperbarui! Akun Anda kini siap digunakan.');
    }
}
