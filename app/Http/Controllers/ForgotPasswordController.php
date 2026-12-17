<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use RuntimeException;

class ForgotPasswordController extends Controller
{
    private const EMAIL_SESSION_KEY = 'password_reset_email';

    private const VERIFIED_SESSION_KEY = 'password_reset_otp_verified';

    private const VERIFIED_TOKEN_SESSION_KEY = 'password_reset_verified_token';

    private const TOKEN_LIFETIME_MINUTES = 10;

    public function showRequestForm(Request $request): View
    {
        $request->session()->forget([
            self::EMAIL_SESSION_KEY,
            self::VERIFIED_SESSION_KEY,
            self::VERIFIED_TOKEN_SESSION_KEY,
        ]);

        return view('auth.forgot-password', [
            'step' => 'email',
            'email' => null,
            'otpExpired' => false,
        ]);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email)) {
            $validated = $request->validate([
                'email' => ['required', 'email', 'exists:users,email'],
            ], [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Masukkan alamat email yang valid.',
                'email.exists' => 'Email tersebut tidak terdaftar di Nextask.',
            ]);

            $email = $validated['email'];
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $request->session()->forget([
                self::EMAIL_SESSION_KEY,
                self::VERIFIED_SESSION_KEY,
                self::VERIFIED_TOKEN_SESSION_KEY,
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Email tersebut tidak terdaftar di Nextask.']);
        }

        $email = $user->email;
        $otp = (string) random_int(100000, 999999);

        $tokenWasStored = DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($otp),
                'created_at' => now(),
            ],
        );

        if (! $tokenWasStored) {
            throw new RuntimeException('Kode OTP gagal disimpan.');
        }

        $request->session()->put(self::EMAIL_SESSION_KEY, $email);
        $request->session()->forget([
            self::VERIFIED_SESSION_KEY,
            self::VERIFIED_TOKEN_SESSION_KEY,
        ]);

        Mail::to($email)->send(new ResetPasswordOtpMail($otp));

        return redirect()
            ->route('password.otp')
            ->with('status', 'Kode OTP telah dikirim ke email Anda.');
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        return view('auth.forgot-password', [
            'step' => 'otp',
            'email' => $email,
            'otpExpired' => $this->activeToken($email) === null,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        $resetToken = $this->activeToken($email);

        if ($resetToken === null || ! Hash::check($validated['otp'], $resetToken->token)) {
            return back()
                ->withInput($request->only('otp'))
                ->withErrors([
                    'otp' => 'Kode OTP tidak valid atau telah kedaluwarsa. Minta kode OTP baru.',
                ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            self::VERIFIED_SESSION_KEY => true,
            self::VERIFIED_TOKEN_SESSION_KEY => $resetToken->token,
        ]);

        return redirect()->route('password.reset');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        if (! $this->hasVerifiedActiveToken($request)) {
            return $this->redirectToOtpStep($request);
        }

        return view('auth.forgot-password', [
            'step' => 'reset',
            'email' => $request->session()->get(self::EMAIL_SESSION_KEY),
            'otpExpired' => false,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        if (! $this->hasVerifiedActiveToken($request)) {
            return $this->redirectToOtpStep($request);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.string' => 'Kata sandi baru harus berupa teks.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ], [
            'password' => 'kata sandi baru',
        ]);

        $email = $request->session()->get(self::EMAIL_SESSION_KEY);
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $request->session()->forget([
                self::EMAIL_SESSION_KEY,
                self::VERIFIED_SESSION_KEY,
                self::VERIFIED_TOKEN_SESSION_KEY,
            ]);

            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Email tersebut tidak terdaftar di Nextask.']);
        }

        $passwordWasReset = DB::transaction(function () use ($email, $request, $user, $validated): bool {
            $resetToken = $this->activeToken($email, lockForUpdate: true);

            if (
                $resetToken === null
                || ! hash_equals(
                    (string) $request->session()->get(self::VERIFIED_TOKEN_SESSION_KEY),
                    $resetToken->token,
                )
            ) {
                return false;
            }

            if (! $user->update([
                'password' => Hash::make($validated['password']),
            ])) {
                throw new RuntimeException('Kata sandi gagal diperbarui.');
            }

            DB::table('password_reset_tokens')
                ->where('email', $email)
                ->delete();

            return true;
        });

        if (! $passwordWasReset) {
            return $this->redirectToOtpStep($request);
        }

        $request->session()->forget([
            self::EMAIL_SESSION_KEY,
            self::VERIFIED_SESSION_KEY,
            self::VERIFIED_TOKEN_SESSION_KEY,
        ]);

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
    }

    private function activeToken(string $email, bool $lockForUpdate = false): ?object
    {
        $query = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->whereNotNull('created_at')
            ->where('created_at', '>=', now()->subMinutes(self::TOKEN_LIFETIME_MINUTES));

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function hasVerifiedActiveToken(Request $request): bool
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);
        $verifiedToken = $request->session()->get(self::VERIFIED_TOKEN_SESSION_KEY);
        $activeToken = is_string($email) ? $this->activeToken($email) : null;

        return $request->session()->get(self::VERIFIED_SESSION_KEY) === true
            && is_string($verifiedToken)
            && $activeToken !== null
            && hash_equals($verifiedToken, $activeToken->token);
    }

    private function redirectToOtpStep(Request $request): RedirectResponse
    {
        if (! is_string($request->session()->get(self::EMAIL_SESSION_KEY))) {
            return redirect()->route('password.request');
        }

        $request->session()->forget([
            self::VERIFIED_SESSION_KEY,
            self::VERIFIED_TOKEN_SESSION_KEY,
        ]);

        return redirect()
            ->route('password.otp')
            ->withErrors(['otp' => 'Verifikasi OTP tidak ada atau telah kedaluwarsa. Minta kode OTP baru.']);
    }
}
