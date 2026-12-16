<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CredentialActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_temporary_account_is_blocked_from_features_and_shows_a_required_update_modal(): void
    {
        $student = User::factory()->withRole('siswa')->create([
            'email' => 'temporary.student@example.test',
            'must_change_credentials' => true,
        ]);

        $this->actingAs($student)
            ->get(route('chat.index'))
            ->assertRedirect(route('siswa.dashboard'));

        $this->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Perbarui kredensial Anda')
            ->assertSee('Email (Gmail Aktif)')
            ->assertSee('temporary.student@example.test')
            ->assertSee('Password Baru')
            ->assertSee('Konfirmasi Password Baru')
            ->assertSee('aria-modal="true"', false)
            ->assertDontSee('aria-label="Tutup"', false);
    }

    public function test_a_student_can_update_to_a_new_gmail_and_password_and_continue_using_features(): void
    {
        $student = User::factory()->withRole('siswa')->create([
            'email' => 'temporary.student@example.test',
            'password' => 'temporary-password',
            'must_change_credentials' => true,
        ]);

        $this->actingAs($student)
            ->post(route('account.credentials.update'), [
                'email' => 'active.student@gmail.com',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertRedirect(route('siswa.dashboard'))
            ->assertSessionHas('status', 'Email dan password berhasil diperbarui! Akun Anda kini siap digunakan.');

        $student->refresh();
        $this->assertSame('active.student@gmail.com', $student->email);
        $this->assertFalse($student->must_change_credentials);
        $this->assertTrue(Hash::check('new-secure-password', $student->password));

        $this->get(route('chat.index'))->assertOk();
    }

    public function test_credential_activation_rejects_an_unchanged_non_gmail_or_duplicate_email(): void
    {
        $student = User::factory()->withRole('siswa')->create([
            'email' => 'temporary.student@example.test',
            'must_change_credentials' => true,
        ]);
        User::factory()->withRole('guru')->create([
            'email' => 'already.used@gmail.com',
        ]);

        $payload = [
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ];

        $this->actingAs($student)
            ->from(route('siswa.dashboard'))
            ->post(route('account.credentials.update'), $payload + [
                'email' => 'temporary.student@example.test',
            ])
            ->assertRedirect(route('siswa.dashboard'))
            ->assertSessionHasErrors('email');

        $this->post(route('account.credentials.update'), $payload + [
            'email' => 'student@outlook.com',
        ])->assertSessionHasErrors('email');

        $this->post(route('account.credentials.update'), $payload + [
            'email' => 'already.used@gmail.com',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('users', [
            'id' => $student->getKey(),
            'email' => 'temporary.student@example.test',
            'must_change_credentials' => true,
        ]);
    }

    public function test_credential_activation_rejects_short_or_unconfirmed_passwords(): void
    {
        $student = User::factory()->withRole('siswa')->create([
            'must_change_credentials' => true,
        ]);

        $this->actingAs($student)
            ->post(route('account.credentials.update'), [
                'email' => 'student.new@gmail.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->post(route('account.credentials.update'), [
            'email' => 'student.new@gmail.com',
            'password' => 'new-secure-password',
            'password_confirmation' => 'different-secure-password',
        ])->assertSessionHasErrors('password');

        $this->assertTrue($student->fresh()->must_change_credentials);
    }

    public function test_an_account_without_a_required_update_cannot_use_the_activation_endpoint(): void
    {
        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->post(route('account.credentials.update'), [
                'email' => 'student.new@gmail.com',
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $student->getKey(),
            'must_change_credentials' => false,
        ]);
    }
}
