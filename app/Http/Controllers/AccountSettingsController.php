<?php

namespace App\Http\Controllers;

use App\Models\GuruProfile;
use App\Models\SiswaProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AccountSettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load([
            'role',
            'guruProfile.waliKelas',
            'siswaProfile.kelas',
        ]);

        return view('profile.settings', [
            'user' => $user,
            'guruProfile' => $user->guruProfile,
            'siswaProfile' => $user->siswaProfile,
            'phoneField' => $this->phoneField($user),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $phoneField = $this->phoneField($user);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
        ];

        if ($phoneField !== null) {
            $rules[$phoneField] = ['nullable', 'string', 'max:30'];
        }

        $validated = $request->validate($rules, [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',
            'email.required' => 'Email login wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Email login maksimal 255 karakter.',
            'email.unique' => 'Email login tersebut sudah digunakan.',
            'no_hp.string' => 'Nomor HP harus berupa teks.',
            'no_hp.max' => 'Nomor HP maksimal 30 karakter.',
        ], [
            'name' => 'nama lengkap',
            'email' => 'email login',
            'no_hp' => 'nomor HP',
        ]);

        DB::transaction(function () use ($user, $phoneField, $validated): void {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            if ($phoneField !== null && array_key_exists($phoneField, $validated)) {
                $profile = $this->profileFor($user);

                if ($profile !== null) {
                    $profile->setAttribute($phoneField, $validated[$phoneField]);
                    $profile->save();
                }
            }
        });

        return back()->with('status', 'Informasi profil berhasil diperbarui.');
    }

    public function updateProfilePhoto(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'profile_photo.required' => 'Silakan pilih foto profil terlebih dahulu.',
            'profile_photo.image' => 'File harus berupa gambar.',
            'profile_photo.mimes' => 'Foto profil hanya boleh berformat JPG, PNG, atau WebP.',
            'profile_photo.extensions' => 'Nama file harus menggunakan format JPG, PNG, atau WebP.',
            'profile_photo.max' => 'Ukuran foto profil maksimal 5 MB.',
        ], [
            'profile_photo' => 'foto profil',
        ]);

        $user = $request->user();
        $disk = Storage::disk('public');
        $previousPath = $user->profile_photo_path;
        $photoPath = $validated['profile_photo']->storePublicly('profile-photos', 'public');

        if (! is_string($photoPath)) {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        if (! $user->update(['profile_photo_path' => $photoPath])) {
            if (! $disk->delete($photoPath)) {
                Log::error('Failed to clean up an unsaved profile photo.', [
                    'user_id' => $user->getKey(),
                    'path' => $photoPath,
                ]);
            }

            throw new RuntimeException('Foto profil gagal diperbarui.');
        }

        if ($previousPath !== null && $previousPath !== $photoPath && ! $disk->delete($previousPath)) {
            Log::warning('Failed to remove a replaced profile photo.', [
                'user_id' => $user->getKey(),
                'path' => $previousPath,
            ]);
        }

        return back()->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.string' => 'Kata sandi baru harus berupa teks.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ], [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'Kata sandi berhasil diperbarui.');
    }

    private function phoneField(User $user): ?string
    {
        $table = match ($user->role?->name) {
            'guru' => 'guru_profiles',
            'siswa' => 'siswa_profiles',
            default => null,
        };

        if ($table === null || $this->profileFor($user) === null || ! Schema::hasColumn($table, 'no_hp')) {
            return null;
        }

        return 'no_hp';
    }

    private function profileFor(User $user): GuruProfile|SiswaProfile|null
    {
        return match ($user->role?->name) {
            'guru' => $user->guruProfile,
            'siswa' => $user->siswaProfile,
            default => null,
        };
    }
}
