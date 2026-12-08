<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public static function supportedRoles(): array
    {
        return [
            'administrator' => ['admin', 'Administrator'],
            'teacher' => ['guru', 'Guru'],
            'student' => ['siswa', 'Siswa'],
        ];
    }

    #[DataProvider('supportedRoles')]
    public function test_authenticated_roles_can_view_their_account_settings(
        string $roleName,
        string $roleLabel,
    ): void {
        $user = User::factory()->withRole($roleName)->create();

        if ($roleName === 'guru') {
            $profile = $user->guruProfile()->create([
                'nip' => '198501012010011001',
                'no_hp' => '081234567890',
            ]);

            Kelas::query()->create([
                'nama_kelas' => 'X PPLG 1',
                'tingkat' => 'X',
                'wali_kelas_id' => $profile->getKey(),
            ]);
        }

        if ($roleName === 'siswa') {
            $kelas = Kelas::query()->create([
                'nama_kelas' => 'XI PPLG 1',
                'tingkat' => 'XI',
            ]);

            $user->siswaProfile()->create([
                'nisn' => '0012345678',
                'kelas_id' => $kelas->getKey(),
            ]);
        }

        $response = $this->actingAs($user)->get(route('account.settings'));

        $response
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($roleLabel)
            ->assertSee('href="'.route('account.settings').'"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password_confirmation"', false);

        if ($roleName === 'guru') {
            $response
                ->assertSee('198501012010011001')
                ->assertSee('X PPLG 1')
                ->assertSee('name="no_hp"', false);
        }

        if ($roleName === 'siswa') {
            $response
                ->assertSee('0012345678')
                ->assertSee('XI PPLG 1')
                ->assertDontSee('name="no_hp"', false);
        }
    }

    public function test_guest_is_redirected_to_login_from_account_settings(): void
    {
        $this->get(route('account.settings'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_cannot_update_profile_or_password(): void
    {
        $this->patch(route('account.settings.profile'), [
            'name' => 'Nama Baru',
            'email' => 'new@example.test',
        ])->assertRedirect(route('login'));

        $this->patch(route('account.settings.password'), [
            'current_password' => 'current-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('login'));
    }

    public function test_settings_page_handles_missing_role_profile_data(): void
    {
        $teacher = User::factory()->withRole('guru')->create();

        $this->actingAs($teacher)
            ->get(route('account.settings'))
            ->assertOk()
            ->assertSee('Data profil belum tersedia')
            ->assertSee('Belum menjadi wali kelas')
            ->assertDontSee('name="no_hp"', false);
    }

    public function test_settings_page_handles_a_student_without_a_profile(): void
    {
        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->get(route('account.settings'))
            ->assertOk()
            ->assertSee('Data profil belum tersedia')
            ->assertSee('Belum memiliki kelas')
            ->assertDontSee('name="no_hp"', false);
    }

    public function test_user_can_update_their_name_email_and_available_phone_number(): void
    {
        $teacher = User::factory()->withRole('guru')->create([
            'email' => 'teacher@example.test',
        ]);
        $teacher->guruProfile()->create([
            'nip' => '198501012010011001',
            'no_hp' => '081234567890',
        ]);

        $this->actingAs($teacher)
            ->from(route('account.settings'))
            ->patch(route('account.settings.profile'), [
                'name' => 'Nama Guru Baru',
                'email' => 'teacher@example.test',
                'no_hp' => '081298765432',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHas('status', 'Informasi profil berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $teacher->getKey(),
            'name' => 'Nama Guru Baru',
            'email' => 'teacher@example.test',
        ]);
        $this->assertDatabaseHas('guru_profiles', [
            'user_id' => $teacher->getKey(),
            'no_hp' => '081298765432',
        ]);
    }

    public function test_profile_update_rejects_an_email_used_by_another_account(): void
    {
        $teacher = User::factory()->withRole('guru')->create();
        $anotherUser = User::factory()->withRole('siswa')->create([
            'email' => 'already-used@example.test',
        ]);

        $this->actingAs($teacher)
            ->from(route('account.settings'))
            ->patch(route('account.settings.profile'), [
                'name' => 'Nama Tidak Berubah',
                'email' => $anotherUser->email,
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors([
                'email' => 'Email login tersebut sudah digunakan.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $teacher->getKey(),
            'email' => $teacher->email,
        ]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->withRole('siswa')->create([
            'password' => 'current-password',
        ]);

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->patch(route('account.settings.password'), [
                'current_password' => 'incorrect-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_password_change_rejects_a_mismatched_confirmation(): void
    {
        $user = User::factory()->withRole('guru')->create([
            'password' => 'current-password',
        ]);

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->patch(route('account.settings.password'), [
                'current_password' => 'current-password',
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors([
                'password' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_password_change_rejects_a_password_shorter_than_eight_characters(): void
    {
        $user = User::factory()->withRole('admin')->create([
            'password' => 'current-password',
        ]);

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->patch(route('account.settings.password'), [
                'current_password' => 'current-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHasErrors([
                'password' => 'Kata sandi baru minimal 8 karakter.',
            ]);

        $this->assertTrue(Hash::check('current-password', $user->fresh()->password));
    }

    public function test_user_can_change_their_password_with_a_valid_confirmation(): void
    {
        $user = User::factory()->withRole('admin')->create([
            'password' => 'current-password',
        ]);

        $this->actingAs($user)
            ->from(route('account.settings'))
            ->patch(route('account.settings.password'), [
                'current_password' => 'current-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirect(route('account.settings'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
