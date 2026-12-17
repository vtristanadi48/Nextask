<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_the_forgot_password_form(): void
    {
        $this->withoutVite()
            ->get(route('login'))
            ->assertOk()
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('Lupa Password?');
    }

    public function test_registered_email_receives_a_six_digit_otp_stored_as_a_hash(): void
    {
        $user = User::factory()->withRole('siswa')->create();
        Mail::fake();

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);

        $response
            ->assertRedirect(route('password.otp'))
            ->assertSessionHas('password_reset_email', $user->email)
            ->assertSessionHas('status', 'Kode OTP telah dikirim ke email Anda.');

        $otp = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$otp, $user): bool {
            $otp = $mail->otp;

            return $mail->hasTo($user->email)
                && $mail->hasSubject('Kode OTP Reset Kata Sandi - Nextask');
        });

        $this->assertIsString($otp);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);
        $this->assertDatabaseCount('password_reset_tokens', 1);
        $this->assertTrue(Hash::check(
            $otp,
            (string) DB::table('password_reset_tokens')->where('email', $user->email)->value('token'),
        ));
    }

    public function test_unknown_email_is_rejected_without_sending_mail(): void
    {
        Mail::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors([
                'email' => 'Email tersebut tidak terdaftar di Nextask.',
            ]);

        $this->assertDatabaseCount('password_reset_tokens', 0);
        Mail::assertNothingSent();
    }

    public function test_resending_otp_replaces_the_previous_code(): void
    {
        $user = User::factory()->withRole('guru')->create();
        Mail::fake();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp'));
        $this->post(route('password.email'))
            ->assertRedirect(route('password.otp'));

        $sentOtps = [];
        Mail::assertSent(
            ResetPasswordOtpMail::class,
            function (ResetPasswordOtpMail $mail) use (&$sentOtps, $user): bool {
                $sentOtps[] = $mail->otp;

                return $mail->hasTo($user->email);
            },
        );

        $this->assertCount(2, $sentOtps);
        $storedHash = (string) DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->value('token');
        $this->assertTrue(Hash::check($sentOtps[1], $storedHash));

        $this->from(route('password.otp'))
            ->post(route('password.otp.verify'), ['otp' => $sentOtps[0]])
            ->assertRedirect(route('password.otp'))
            ->assertSessionHasErrors('otp');
    }

    public function test_user_can_verify_a_valid_otp_and_open_the_password_form(): void
    {
        $user = User::factory()->withRole('admin')->create();
        $otp = $this->requestOtp($user);

        $this->from(route('password.otp'))
            ->post(route('password.otp.verify'), ['otp' => $otp])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('password_reset_otp_verified', true);

        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('Buat Kata Sandi Baru')
            ->assertSee('action="/lupa-password/reset"', false)
            ->assertSee($user->email);
    }

    public function test_otp_form_posts_to_the_current_host_as_a_relative_url(): void
    {
        $this->withSession(['password_reset_email' => 'student@example.test'])
            ->get('/lupa-password/verifikasi-otp', ['Host' => '10.35.145.242'])
            ->assertOk()
            ->assertSee('action="/lupa-password/verifikasi-otp"', false);
    }

    public function test_invalid_otp_does_not_verify_the_session(): void
    {
        $user = User::factory()->withRole('siswa')->create();
        $this->requestOtp($user);

        $this->from(route('password.otp'))
            ->followingRedirects()
            ->post(route('password.otp.verify'), ['otp' => '000000'])
            ->assertOk()
            ->assertSee('value="000000"', false)
            ->assertSee('Kode OTP tidak valid atau telah kedaluwarsa. Minta kode OTP baru.')
            ->assertSessionMissing('password_reset_otp_verified');
    }

    public function test_expired_otp_cannot_be_verified(): void
    {
        $user = User::factory()->withRole('siswa')->create();
        $otp = $this->requestOtp($user);
        $this->travel(11)->minutes();

        $this->from(route('password.otp'))
            ->post(route('password.otp.verify'), ['otp' => $otp])
            ->assertRedirect(route('password.otp'))
            ->assertSessionHasErrors('otp')
            ->assertSessionMissing('password_reset_otp_verified');

        $this->get(route('password.otp'))
            ->assertOk()
            ->assertSee('Kode sebelumnya sudah kedaluwarsa.');
    }

    public function test_password_form_requires_a_verified_otp_session(): void
    {
        $user = User::factory()->withRole('guru')->create();
        $this->requestOtp($user);

        $this->get(route('password.reset'))
            ->assertRedirect(route('password.otp'));

        $this->post(route('password.update'), [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('password.otp'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_verified_user_can_reset_password_and_use_it_to_log_in(): void
    {
        $user = User::factory()->withRole('siswa')->create([
            'password' => 'old-password',
        ]);
        $otp = $this->requestOtp($user);
        $this->post(route('password.otp.verify'), ['otp' => $otp])
            ->assertRedirect(route('password.reset'));

        $this->from(route('password.reset'))
            ->post(route('password.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.')
            ->assertSessionMissing('password_reset_email')
            ->assertSessionMissing('password_reset_otp_verified')
            ->assertSessionMissing('password_reset_verified_token');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'new-password',
        ])->assertRedirect(route('siswa.dashboard'));
    }

    public function test_otp_expiry_is_checked_again_before_password_reset(): void
    {
        $user = User::factory()->withRole('admin')->create([
            'password' => 'old-password',
        ]);
        $otp = $this->requestOtp($user);
        $this->post(route('password.otp.verify'), ['otp' => $otp])
            ->assertRedirect(route('password.reset'));
        $this->travel(11)->minutes();

        $this->post(route('password.update'), [
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('password.otp'));

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $user = User::factory()->withRole('admin')->create([
            'password' => 'old-password',
        ]);
        $otp = $this->requestOtp($user);
        $this->post(route('password.otp.verify'), ['otp' => $otp])
            ->assertRedirect(route('password.reset'));

        $this->from(route('password.reset'))
            ->post(route('password.update'), [
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHasErrors([
                'password' => 'Kata sandi baru minimal 8 karakter.',
            ]);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_new_password_confirmation_must_match(): void
    {
        $user = User::factory()->withRole('guru')->create([
            'password' => 'old-password',
        ]);
        $otp = $this->requestOtp($user);
        $this->post(route('password.otp.verify'), ['otp' => $otp])
            ->assertRedirect(route('password.reset'));

        $this->from(route('password.reset'))
            ->post(route('password.update'), [
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHasErrors([
                'password' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_mailable_renders_the_otp_and_expiration_warning(): void
    {
        $mail = new ResetPasswordOtpMail('123456');

        $mail->assertSeeInHtml('123456');
        $mail->assertSeeInHtml('10 menit');
        $this->assertTrue($mail->hasSubject('Kode OTP Reset Kata Sandi - Nextask'));
    }

    private function requestOtp(User $user): string
    {
        Mail::fake();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.otp'));

        $otp = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$otp, $user): bool {
            $otp = $mail->otp;

            return $mail->hasTo($user->email);
        });

        $this->assertIsString($otp);

        return $otp;
    }
}
