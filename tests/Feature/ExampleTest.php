<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_homepage_redirects_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_a_user_can_open_the_login_form(): void
    {
        $this->withoutVite();

        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Akun Nextask')
            ->assertSee('<meta name="theme-color" content="#0f172a">', false)
            ->assertSee('<meta name="apple-mobile-web-app-title" content="Nextask">', false)
            ->assertSee('<link rel="manifest" href="'.asset('manifest.json').'">', false)
            ->assertSee('<link rel="apple-touch-icon" href="'.asset('icons/icon-192x192.png').'">', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js')", false)
            ->assertSee('Masukkan email dan kata sandi untuk mengakses akun Nextask Anda.')
            ->assertSee('name="email"', false)
            ->assertSee('placeholder="nama@gmail.com"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('login.post').'"', false)
            ->assertSee('Masuk ke Akun')
            ->assertDontSee('Kembali ke pilihan peran')
            ->assertDontSee('name="nisn"', false)
            ->assertDontSee('name="login_role"', false);
    }

    public function test_login_form_is_the_same_for_every_selected_role(): void
    {
        $this->withoutVite();

        foreach (['siswa', 'guru', 'admin'] as $role) {
            $this->get(route('login', ['role' => $role]))
                ->assertOk()
                ->assertSee('Akun Nextask')
                ->assertSee('name="email"', false)
                ->assertDontSee('name="nisn"', false)
                ->assertDontSee('name="login_role"', false);
        }
    }

    public function test_an_invalid_role_query_still_uses_the_shared_email_form(): void
    {
        $this->withoutVite();

        $this->get('/login?role%5B%5D=siswa')
            ->assertOk()
            ->assertSee('Akun Nextask')
            ->assertSee('name="email"', false)
            ->assertDontSee('name="nisn"', false)
            ->assertDontSee('name="login_role"', false);
    }

    public function test_a_role_specific_login_url_is_not_available(): void
    {
        $this->get('/login/siswa')->assertNotFound();
    }
}
