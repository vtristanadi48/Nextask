<?php

namespace Tests\Feature;

use App\Models\BantuanToken;
use App\Models\BantuanTokenPesan;
use App\Models\PusatBantuanFaq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PusatBantuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public static function userRoutes(): array
    {
        return [
            'guru' => ['guru', 'guru.pusat-bantuan'],
            'siswa' => ['siswa', 'siswa.pusat-bantuan'],
        ];
    }

    #[DataProvider('userRoutes')]
    public function test_teacher_and_student_can_see_only_active_faqs(string $role, string $route): void
    {
        $user = User::factory()->withRole($role)->create();
        PusatBantuanFaq::query()->create([
            'kategori' => 'Umum',
            'pertanyaan' => 'Pertanyaan yang tersedia',
            'jawaban' => 'Jawaban yang tersedia',
            'target_role' => 'keduanya',
            'urutan' => 0,
            'is_aktif' => true,
        ]);
        PusatBantuanFaq::query()->create([
            'kategori' => 'Umum',
            'pertanyaan' => 'Pertanyaan khusus Guru',
            'jawaban' => 'Jawaban untuk Guru',
            'target_role' => 'guru',
            'urutan' => 1,
            'is_aktif' => true,
        ]);
        PusatBantuanFaq::query()->create([
            'kategori' => 'Umum',
            'pertanyaan' => 'Pertanyaan khusus Siswa',
            'jawaban' => 'Jawaban untuk Siswa',
            'target_role' => 'siswa',
            'urutan' => 2,
            'is_aktif' => true,
        ]);
        PusatBantuanFaq::query()->create([
            'kategori' => 'Umum',
            'pertanyaan' => 'Pertanyaan yang disembunyikan',
            'jawaban' => 'Jawaban nonaktif',
            'target_role' => 'keduanya',
            'urutan' => 3,
            'is_aktif' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route($route))
            ->assertOk()
            ->assertSee('Pertanyaan yang tersedia')
            ->assertDontSee('Pertanyaan yang disembunyikan')
            ->assertSee('Buka Token Bantuan Baru');

        if ($role === 'guru') {
            $response->assertSee('Pertanyaan khusus Guru')
                ->assertDontSee('Pertanyaan khusus Siswa');
        } else {
            $response->assertSee('Pertanyaan khusus Siswa')
                ->assertDontSee('Pertanyaan khusus Guru');
        }
    }

    public function test_user_can_open_one_active_token_and_submit_its_initial_message(): void
    {
        $this->travelTo('2026-12-14 08:00:00');
        $teacher = User::factory()->withRole('guru')->create();
        $payload = [
            'kategori' => 'Akun & Login',
            'subjek' => 'Tidak bisa masuk',
            'pesan' => 'Saya tidak dapat masuk ke akun.',
        ];

        $this->actingAs($teacher)
            ->post(route('guru.pusat-bantuan.token.store'), $payload)
            ->assertRedirect(route('guru.pusat-bantuan'))
            ->assertSessionHas('status', 'Token bantuan berhasil dibuat.');

        $this->assertDatabaseHas('bantuan_tokens', [
            'kode_token' => 'TKN-2026-0001',
            'user_id' => $teacher->getKey(),
            'role_pengirim' => 'guru',
            'subjek' => 'Tidak bisa masuk',
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('bantuan_token_pesans', [
            'user_id' => $teacher->getKey(),
            'pesan' => 'Saya tidak dapat masuk ke akun.',
            'is_admin' => false,
        ]);

        $this->post(route('guru.pusat-bantuan.token.store'), $payload)
            ->assertRedirect(route('guru.pusat-bantuan'))
            ->assertSessionHas('status', 'Anda sudah memiliki token aktif. Ruang chat dibuka kembali.');

        $this->assertDatabaseCount('bantuan_tokens', 1);
        $this->assertDatabaseCount('bantuan_token_pesans', 1);
    }

    public function test_support_token_code_uses_local_year_at_utc_year_boundary(): void
    {
        $this->travelTo('2026-12-31 17:30:00');
        $teacher = User::factory()->withRole('guru')->create();

        $this->actingAs($teacher)
            ->post(route('guru.pusat-bantuan.token.store'), [
                'kategori' => 'Akun & Login',
                'subjek' => 'Tidak bisa masuk',
                'pesan' => 'Saya tidak dapat masuk ke akun.',
            ])
            ->assertRedirect(route('guru.pusat-bantuan'));

        $this->assertDatabaseHas('bantuan_tokens', [
            'kode_token' => 'TKN-2027-0001',
            'user_id' => $teacher->getKey(),
        ]);
    }

    public function test_user_cannot_read_or_reply_to_another_users_token(): void
    {
        $owner = User::factory()->withRole('siswa')->create();
        $anotherStudent = User::factory()->withRole('siswa')->create();
        $token = $this->createToken($owner);

        $this->actingAs($anotherStudent)
            ->getJson(route('pusat-bantuan.token.messages', $token))
            ->assertNotFound();

        $this->postJson(route('pusat-bantuan.token.messages.store', $token), [
            'pesan' => 'Pesan yang tidak berhak dikirim.',
        ])
            ->assertNotFound();

        $this->assertDatabaseCount('bantuan_token_pesans', 1);
    }

    public function test_chat_endpoints_require_authentication(): void
    {
        $student = User::factory()->withRole('siswa')->create();
        $token = $this->createToken($student);

        $this->getJson(route('pusat-bantuan.token.messages', $token))
            ->assertUnauthorized();

        $this->postJson(route('pusat-bantuan.token.messages.store', $token), [
            'pesan' => 'Belum masuk.',
        ])->assertUnauthorized();
    }

    public function test_chat_endpoints_return_only_new_messages_and_set_status_from_the_sender(): void
    {
        $this->travelTo('2026-12-17 09:00:00');
        $admin = User::factory()->withRole('admin')->create();
        $student = User::factory()->withRole('siswa')->create();
        $token = $this->createToken($student);
        $initialMessage = $token->pesans()->firstOrFail();

        $this->actingAs($student)
            ->getJson(route('pusat-bantuan.token.messages', $token).'?after_id='.$initialMessage->getKey())
            ->assertOk()
            ->assertJsonPath('messages', [])
            ->assertJsonPath('status_token', 'menunggu');

        $adminReply = $this->actingAs($admin)
            ->postJson(route('pusat-bantuan.token.messages.store', $token), [
                'pesan' => 'Silakan coba masuk kembali sekarang.',
            ])
            ->assertCreated()
            ->assertJsonPath('message.is_admin', true)
            ->assertJsonPath('message.nama_pengirim', $admin->name)
            ->assertJsonPath('message.waktu_formatted', '17 Dec 2026, 16:00')
            ->assertJsonPath('status_token', 'dibalas');

        $adminMessageId = $adminReply->json('message.id');
        $this->assertDatabaseHas('bantuan_tokens', [
            'id' => $token->getKey(),
            'status' => 'dibalas',
        ]);

        $this->actingAs($student)
            ->getJson(route('pusat-bantuan.token.messages', $token).'?after_id='.$initialMessage->getKey())
            ->assertOk()
            ->assertJsonPath('messages.0.id', $adminMessageId)
            ->assertJsonPath('messages.0.pesan', 'Silakan coba masuk kembali sekarang.')
            ->assertJsonPath('messages.0.is_admin', true)
            ->assertJsonStructure([
                'messages' => [
                    ['id', 'pesan', 'lampiran_url', 'is_admin', 'nama_pengirim', 'waktu_formatted'],
                ],
                'status_token',
            ])
            ->assertJsonPath('status_token', 'dibalas');

        $this->postJson(route('pusat-bantuan.token.messages.store', $token), [
            'pesan' => 'Saya sudah dapat masuk.',
            'is_admin' => true,
            'user_id' => $admin->getKey(),
            'status' => 'selesai',
        ])
            ->assertCreated()
            ->assertJsonPath('message.is_admin', false)
            ->assertJsonPath('status_token', 'menunggu');

        $this->assertDatabaseHas('bantuan_token_pesans', [
            'bantuan_token_id' => $token->getKey(),
            'user_id' => $student->getKey(),
            'pesan' => 'Saya sudah dapat masuk.',
            'is_admin' => false,
        ]);
        $this->assertDatabaseHas('bantuan_tokens', [
            'id' => $token->getKey(),
            'status' => 'menunggu',
        ]);
    }

    public function test_owner_can_poll_a_closed_token_but_cannot_send_another_message(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $student = User::factory()->withRole('siswa')->create();
        $token = $this->createToken($student);

        $this->actingAs($admin)
            ->post(route('admin.pusat-bantuan.token.close', $token))
            ->assertRedirect();

        $this->actingAs($student)
            ->getJson(route('pusat-bantuan.token.messages', $token))
            ->assertOk()
            ->assertJsonPath('status_token', 'selesai');

        $this->postJson(route('pusat-bantuan.token.messages.store', $token), [
            'pesan' => 'Saya ingin menulis lagi.',
        ])->assertNotFound();

        $this->assertDatabaseCount('bantuan_token_pesans', 1);
    }

    public function test_chat_messages_require_text_or_a_valid_attachment_and_reject_attachments_over_two_megabytes(): void
    {
        Storage::fake('local');
        $student = User::factory()->withRole('siswa')->create();
        $token = $this->createToken($student);
        $pngContents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true,
        );
        $this->assertIsString($pngContents);

        $this->actingAs($student)
            ->postJson(route('pusat-bantuan.token.messages.store', $token), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pesan']);

        $atLimitUploadResponse = $this->post(route('pusat-bantuan.token.messages.store', $token), [
            'lampiran' => UploadedFile::fake()->createWithContent(
                'limit.png',
                str_pad($pngContents, 2 * 1024 * 1024, 'x'),
            ),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('message.pesan', '')
            ->assertJsonPath('message.is_admin', false)
            ->assertJsonPath('status_token', 'menunggu');
        $attachmentMessage = BantuanTokenPesan::query()->findOrFail($atLimitUploadResponse->json('message.id'));
        Storage::disk('local')->assertExists($attachmentMessage->lampiran);

        $this->post(route('pusat-bantuan.token.messages.store', $token), [
            'lampiran' => UploadedFile::fake()->createWithContent(
                'unsupported.gif',
                base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', true),
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lampiran']);

        $oversizedUploadResponse = $this->post(route('pusat-bantuan.token.messages.store', $token), [
            'lampiran' => UploadedFile::fake()->createWithContent(
                'oversized.png',
                $pngContents.str_repeat('x', 2 * 1024 * 1024),
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lampiran']);
        $this->assertStringContainsString('2048', implode(' ', $oversizedUploadResponse->json('errors.lampiran')));

        $this->assertDatabaseCount('bantuan_token_pesans', 2);
    }

    public function test_admin_can_reply_and_close_a_token_that_then_disappears_from_active_views(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $student = User::factory()->withRole('siswa')->create();
        $token = $this->createToken($student);

        $this->actingAs($admin)
            ->get(route('admin.pusat-bantuan'))
            ->assertOk()
            ->assertSee('1 token menunggu', false)
            ->assertSee($token->kode_token);

        $this->postJson(route('pusat-bantuan.token.messages.store', $token), [
            'pesan' => 'Silakan coba masuk kembali sekarang.',
        ])->assertCreated()
            ->assertJsonPath('message.pesan', 'Silakan coba masuk kembali sekarang.')
            ->assertJsonPath('status_token', 'dibalas');

        $this->assertDatabaseHas('bantuan_tokens', [
            'id' => $token->getKey(),
            'status' => 'dibalas',
        ]);
        $this->assertDatabaseHas('bantuan_token_pesans', [
            'bantuan_token_id' => $token->getKey(),
            'user_id' => $admin->getKey(),
            'pesan' => 'Silakan coba masuk kembali sekarang.',
            'is_admin' => true,
        ]);

        $this->get(route('admin.pusat-bantuan', ['tab' => 'tokens', 'token' => $token->getKey()]))
            ->assertOk()
            ->assertSee('Admin')
            ->assertSee('tokenChat(')
            ->assertSee('Tulis pesan...');
        $this->get(route('admin.pusat-bantuan'))
            ->assertOk()
            ->assertDontSee('1 token menunggu', false);

        $this->post(route('admin.pusat-bantuan.token.close', $token))
            ->assertRedirect(route('admin.pusat-bantuan', ['tab' => 'tokens']));

        $this->assertSame('selesai', $token->fresh()->status);
        $this->assertNotNull($token->fresh()->closed_at);
        $this->actingAs($student)
            ->get(route('siswa.pusat-bantuan'))
            ->assertOk()
            ->assertDontSee($token->kode_token)
            ->assertSee('Buka Token Bantuan Baru');
        $this->actingAs($admin)
            ->get(route('admin.pusat-bantuan'))
            ->assertOk()
            ->assertDontSee($token->kode_token);
    }

    public function test_admin_can_create_update_deactivate_and_delete_faqs(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($admin)
            ->post(route('admin.pusat-bantuan.faq.store'), [
                'kategori' => 'Jadwal',
                'target_role' => 'guru',
                'pertanyaan' => 'Kapan jadwal diperbarui?',
                'jawaban' => 'Jadwal ditampilkan pada menu Jadwal.',
                'urutan' => 2,
            ])
            ->assertRedirect(route('admin.pusat-bantuan', ['tab' => 'faq']));

        $faq = PusatBantuanFaq::query()->firstOrFail();
        $this->assertSame(true, $faq->is_aktif);

        $this->put(route('admin.pusat-bantuan.faq.update', $faq), [
            'kategori' => 'Akun & Login',
            'target_role' => 'siswa',
            'pertanyaan' => 'Bagaimana masuk ke akun?',
            'jawaban' => 'Gunakan email dan kata sandi Anda.',
            'urutan' => 1,
        ])->assertRedirect(route('admin.pusat-bantuan', ['tab' => 'faq']));

        $this->assertDatabaseHas('pusat_bantuan_faqs', [
            'id' => $faq->getKey(),
            'kategori' => 'Akun & Login',
            'target_role' => 'siswa',
            'pertanyaan' => 'Bagaimana masuk ke akun?',
            'urutan' => 1,
        ]);

        $this->patch(route('admin.pusat-bantuan.faq.toggle', $faq))
            ->assertRedirect(route('admin.pusat-bantuan', ['tab' => 'faq']));
        $this->assertSame(false, $faq->fresh()->is_aktif);
        $this->actingAs($student)
            ->get(route('siswa.pusat-bantuan'))
            ->assertOk()
            ->assertDontSee('Bagaimana masuk ke akun?');

        $this->actingAs($admin)
            ->delete(route('admin.pusat-bantuan.faq.destroy', $faq))
            ->assertRedirect(route('admin.pusat-bantuan', ['tab' => 'faq']));
        $this->assertDatabaseMissing('pusat_bantuan_faqs', ['id' => $faq->getKey()]);
    }

    public function test_admin_cannot_assign_a_faq_to_an_unsupported_role(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.pusat-bantuan', ['tab' => 'faq']))
            ->post(route('admin.pusat-bantuan.faq.store'), [
                'kategori' => 'Umum',
                'target_role' => 'admin',
                'pertanyaan' => 'Pertanyaan admin',
                'jawaban' => 'Jawaban admin',
                'urutan' => 0,
            ])
            ->assertRedirect(route('admin.pusat-bantuan', ['tab' => 'faq']))
            ->assertSessionHasErrors('target_role');

        $this->assertDatabaseCount('pusat_bantuan_faqs', 0);
    }

    public function test_attachment_is_private_and_only_the_ticket_owner_can_download_it(): void
    {
        Storage::fake('local');
        $student = User::factory()->withRole('siswa')->create();
        $anotherStudent = User::factory()->withRole('siswa')->create();
        $pngContents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true,
        );
        $this->assertIsString($pngContents);

        $this->actingAs($student)
            ->post(route('siswa.pusat-bantuan.token.store'), [
                'kategori' => 'Umum',
                'subjek' => 'Lampiran kendala',
                'pesan' => 'Terlampir tangkapan layar.',
                'lampiran' => UploadedFile::fake()->createWithContent('error.png', $pngContents),
            ])
            ->assertRedirect(route('siswa.pusat-bantuan'));

        $message = BantuanTokenPesan::query()->firstOrFail();
        $this->assertNotNull($message->lampiran);
        Storage::disk('local')->assertExists($message->lampiran);

        $messageAttachmentUrl = route('bantuan-pesan.lampiran', [
            'bantuanTokenPesan' => $message,
            'inline' => true,
        ]);
        $this->actingAs($student)
            ->getJson(route('pusat-bantuan.token.messages', $message->bantuanToken))
            ->assertOk()
            ->assertJsonPath('messages.0.lampiran_url', $messageAttachmentUrl);

        $inlineAttachmentResponse = $this->get($messageAttachmentUrl)->assertOk();
        $this->assertStringContainsString('inline', $inlineAttachmentResponse->headers->get('Content-Disposition'));

        $this->get(route('bantuan-pesan.lampiran', $message))->assertOk();
        $this->actingAs($anotherStudent)
            ->get(route('bantuan-pesan.lampiran', $message))
            ->assertNotFound();
    }

    public function test_pusat_bantuan_requires_authentication_and_the_correct_role(): void
    {
        $this->get(route('admin.pusat-bantuan'))
            ->assertRedirect(route('login'));

        $teacher = User::factory()->withRole('guru')->create();
        $this->actingAs($teacher)
            ->get(route('admin.pusat-bantuan'))
            ->assertForbidden();

        $this->get(route('siswa.pusat-bantuan'))
            ->assertForbidden();
    }

    public function test_token_creation_requires_a_valid_initial_message(): void
    {
        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->from(route('siswa.pusat-bantuan'))
            ->post(route('siswa.pusat-bantuan.token.store'), [
                'kategori' => 'Umum',
                'subjek' => 'Kendala masuk',
            ])
            ->assertRedirect(route('siswa.pusat-bantuan'))
            ->assertSessionHasErrors('pesan');

        $this->assertDatabaseCount('bantuan_tokens', 0);
        $this->assertDatabaseCount('bantuan_token_pesans', 0);
    }

    public function test_initial_token_attachment_is_limited_to_two_megabytes(): void
    {
        Storage::fake('local');
        $teacher = User::factory()->withRole('guru')->create();
        $pngContents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC',
            true,
        );
        $this->assertIsString($pngContents);

        $this->actingAs($teacher)
            ->post(route('guru.pusat-bantuan.token.store'), [
                'kategori' => 'Umum',
                'subjek' => 'Lampiran besar',
                'pesan' => 'Terlampir tangkapan layar.',
                'lampiran' => UploadedFile::fake()->createWithContent(
                    'oversized.png',
                    str_pad($pngContents, 2 * 1024 * 1024 + 1, 'x'),
                ),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lampiran']);

        $this->assertDatabaseCount('bantuan_tokens', 0);
        Storage::disk('local')->assertEmpty();
    }

    private function createToken(User $owner): BantuanToken
    {
        $token = BantuanToken::query()->create([
            'kode_token' => 'TKN-2026-'.str_pad((string) $owner->getKey(), 4, '0', STR_PAD_LEFT),
            'user_id' => $owner->getKey(),
            'role_pengirim' => $owner->role->name,
            'subjek' => 'Kendala akun',
            'kategori' => 'Akun & Login',
            'status' => 'menunggu',
        ]);
        $token->pesans()->create([
            'user_id' => $owner->getKey(),
            'pesan' => 'Saya memerlukan bantuan.',
            'is_admin' => false,
        ]);

        return $token;
    }
}
