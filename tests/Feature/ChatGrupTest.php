<?php

namespace Tests\Feature;

use App\Models\ChatGrup;
use App\Models\ChatGrupAnggota;
use App\Models\ChatGrupPesan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChatGrupTest extends TestCase
{
    use RefreshDatabase;

    public static function supportedRoles(): array
    {
        return [
            'admin' => ['admin'],
            'guru' => ['guru'],
            'siswa' => ['siswa'],
        ];
    }

    #[DataProvider('supportedRoles')]
    public function test_each_supported_role_can_open_chat_with_no_conversations(string $roleName): void
    {
        $this->withoutVite();
        $user = User::factory()->withRole($roleName)->create();

        $this->actingAs($user)
            ->get(route('chat.index'))
            ->assertOk()
            ->assertSee('Belum ada obrolan.')
            ->assertSee('Chat Baru')
            ->assertSee('Buat Grup')
            ->assertSee('Pilih obrolan untuk mulai berdiskusi.')
            ->assertSee('href="'.route('chat.index').'"', false);

        $targetRole = [
            'admin' => 'guru',
            'guru' => 'siswa',
            'siswa' => 'guru',
        ][$roleName];
        $target = User::factory()->withRole($targetRole)->create();

        $response = $this->post(route('chat.pribadi.store'), ['target_user_id' => $target->id])
            ->assertRedirect();

        $grup = ChatGrup::query()->sole();

        $response->assertRedirect(route('chat.index', ['grup' => $grup->id]));
        $this->assertSame('pribadi', $grup->tipe);
    }

    public function test_private_chat_contacts_hide_admins_from_students_but_remain_visible_to_admins_and_teachers(): void
    {
        $this->withoutVite();
        $student = User::factory()->withRole('siswa')->create();
        $classmate = User::factory()->withRole('siswa')->create();
        $teacher = User::factory()->withRole('guru')->create();
        $admin = User::factory()->withRole('admin')->create();

        $studentResponse = $this->actingAs($student)->get(route('chat.index'));
        $studentContactIds = $studentResponse->viewData('semuaKontak')->modelKeys();
        $expectedStudentContactIds = [$classmate->id, $teacher->id];
        sort($studentContactIds);
        sort($expectedStudentContactIds);
        $this->assertSame($expectedStudentContactIds, $studentContactIds);

        $teacherResponse = $this->actingAs($teacher)->get(route('chat.index'));
        $teacherContactIds = $teacherResponse->viewData('semuaKontak')->modelKeys();
        $expectedTeacherContactIds = [$student->id, $classmate->id, $admin->id];
        sort($teacherContactIds);
        sort($expectedTeacherContactIds);
        $this->assertSame($expectedTeacherContactIds, $teacherContactIds);

        $adminResponse = $this->actingAs($admin)->get(route('chat.index'));
        $adminContactIds = $adminResponse->viewData('semuaKontak')->modelKeys();
        $expectedAdminContactIds = [$student->id, $classmate->id, $teacher->id];
        sort($adminContactIds);
        sort($expectedAdminContactIds);
        $this->assertSame($expectedAdminContactIds, $adminContactIds);
    }

    public function test_students_receive_403_when_starting_private_chats_with_admins(): void
    {
        $student = User::factory()->withRole('siswa')->create();
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($student)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $admin->id])
            ->assertForbidden()
            ->assertSeeText('Siswa tidak dapat memulai obrolan langsung dengan Admin. Gunakan menu Pusat Bantuan.');

        $this->assertDatabaseCount('chat_grups', 0);

        $this->actingAs($admin)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $student->id])
            ->assertRedirect();

        $this->actingAs($student)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $admin->id])
            ->assertForbidden();
        $this->assertDatabaseCount('chat_grups', 1);
    }

    public function test_students_can_reply_to_private_chats_started_by_admins(): void
    {
        $student = User::factory()->withRole('siswa')->create();
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $student->id])
            ->assertRedirect();

        $grup = ChatGrup::query()->sole();

        $this->actingAs($student)
            ->postJson(route('chat.grup.pesan.store', $grup), ['pesan' => 'Balasan siswa'])
            ->assertCreated()
            ->assertJsonPath('pesan.pesan', 'Balasan siswa');

        $this->assertDatabaseHas('chat_grup_pesans', [
            'chat_grup_id' => $grup->id,
            'user_id' => $student->id,
            'pesan' => 'Balasan siswa',
        ]);
    }

    public function test_users_can_create_and_reuse_a_private_chat(): void
    {
        $this->withoutVite();
        $guru = User::factory()->withRole('guru')->create();
        $siswa = User::factory()->withRole('siswa')->create([
            'profile_photo_path' => 'profile-photos/siswa.png',
        ]);

        $response = $this->actingAs($guru)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $siswa->id])
            ->assertRedirect();

        $grup = ChatGrup::query()->sole();

        $response->assertRedirect(route('chat.index', ['grup' => $grup->id]));
        $this->assertSame('pribadi', $grup->tipe);
        $this->assertDatabaseCount('chat_grup_anggotas', 2);

        $this->actingAs($siswa)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $guru->id])
            ->assertRedirect(route('chat.index', ['grup' => $grup->id]));

        $this->assertDatabaseCount('chat_grups', 1);

        $this->actingAs($guru)
            ->get(route('chat.index', ['grup' => $grup->id]))
            ->assertOk()
            ->assertSee($siswa->name)
            ->assertSee('Siswa')
            ->assertSee($siswa->profile_photo_url, false)
            ->assertDontSee('grup-chat-tugas-card')
            ->assertDontSee('Checklist Kelompok');
    }

    public function test_private_chat_does_not_reuse_a_room_with_more_than_two_members(): void
    {
        $guru = User::factory()->withRole('guru')->create();
        $siswa = User::factory()->withRole('siswa')->create();
        $admin = User::factory()->withRole('admin')->create();

        $roomDenganAnggotaTambahan = ChatGrup::query()->create([
            'nama_grup' => 'Room tidak valid',
            'created_by' => $guru->id,
            'tipe' => 'pribadi',
        ]);

        foreach ([$guru, $siswa, $admin] as $anggota) {
            ChatGrupAnggota::query()->create([
                'chat_grup_id' => $roomDenganAnggotaTambahan->id,
                'user_id' => $anggota->id,
            ]);
        }

        $response = $this->actingAs($guru)
            ->post(route('chat.pribadi.store'), ['target_user_id' => $siswa->id])
            ->assertRedirect();

        $roomBaru = ChatGrup::query()
            ->where('id', '!=', $roomDenganAnggotaTambahan->id)
            ->sole();

        $response->assertRedirect(route('chat.index', ['grup' => $roomBaru->id]));
        $this->assertDatabaseCount('chat_grups', 2);
    }

    public function test_user_can_hide_a_chat_without_removing_it_for_the_other_member(): void
    {
        $user = User::factory()->withRole('guru')->create();
        $otherUser = User::factory()->withRole('siswa')->create();
        $grup = ChatGrup::query()->create([
            'nama_grup' => 'Diskusi bersama',
            'created_by' => $user->id,
            'tipe' => 'pribadi',
        ]);

        foreach ([$user, $otherUser] as $anggota) {
            ChatGrupAnggota::query()->create([
                'chat_grup_id' => $grup->id,
                'user_id' => $anggota->id,
            ]);
        }

        $this->actingAs($user)
            ->deleteJson(route('chat.grup.hide', $grup))
            ->assertOk()
            ->assertExactJson(['deleted' => true]);

        $this->assertDatabaseMissing('chat_grup_anggotas', [
            'chat_grup_id' => $grup->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('chat_grup_anggotas', [
            'chat_grup_id' => $grup->id,
            'user_id' => $otherUser->id,
        ]);

        $this->get(route('chat.index'))
            ->assertOk()
            ->assertDontSee('Diskusi bersama');
    }

    public function test_a_non_member_cannot_hide_someone_elses_chat(): void
    {
        $owner = User::factory()->withRole('guru')->create();
        $member = User::factory()->withRole('siswa')->create();
        $outsider = User::factory()->withRole('admin')->create();
        $grup = ChatGrup::query()->create([
            'nama_grup' => 'Diskusi terbatas',
            'created_by' => $owner->id,
            'tipe' => 'pribadi',
        ]);

        foreach ([$owner, $member] as $anggota) {
            ChatGrupAnggota::query()->create([
                'chat_grup_id' => $grup->id,
                'user_id' => $anggota->id,
            ]);
        }

        $this->actingAs($outsider)
            ->deleteJson(route('chat.grup.hide', $grup))
            ->assertForbidden();

        $this->assertDatabaseCount('chat_grup_anggotas', 2);
    }

    public function test_message_payload_includes_sender_photo_and_image_attachment_type(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/sender.png', 'profile');
        Storage::disk('public')->put('chat-lampiran/photo.png', 'image');
        $sender = User::factory()->withRole('guru')->create([
            'profile_photo_path' => 'profile-photos/sender.png',
        ]);
        $viewer = User::factory()->withRole('siswa')->create();
        $grup = ChatGrup::query()->create([
            'nama_grup' => 'Pesan bergambar',
            'created_by' => $sender->id,
            'tipe' => 'pribadi',
        ]);

        foreach ([$sender, $viewer] as $anggota) {
            ChatGrupAnggota::query()->create([
                'chat_grup_id' => $grup->id,
                'user_id' => $anggota->id,
            ]);
        }

        ChatGrupPesan::query()->create([
            'chat_grup_id' => $grup->id,
            'user_id' => $sender->id,
            'pesan' => 'Lihat gambar ini',
            'lampiran' => 'chat-lampiran/photo.png',
        ]);

        $this->actingAs($viewer)
            ->getJson(route('chat.grup.pesans', $grup))
            ->assertOk()
            ->assertJsonPath('pesans.0.avatar_url', $sender->profile_photo_url)
            ->assertJsonPath('pesans.0.lampiran_is_image', true)
            ->assertJsonPath('pesans.0.lampiran_name', 'photo.png');
    }

    public function test_chat_history_is_rendered_from_oldest_to_newest(): void
    {
        $this->travelTo('2026-12-17 09:00:00');
        $this->withoutVite();
        $guru = User::factory()->withRole('guru')->create();
        $siswa = User::factory()->withRole('siswa')->create();
        $grup = ChatGrup::query()->create([
            'nama_grup' => 'Urutan pesan',
            'created_by' => $guru->id,
            'tipe' => 'pribadi',
        ]);

        foreach ([$guru, $siswa] as $anggota) {
            ChatGrupAnggota::query()->create([
                'chat_grup_id' => $grup->id,
                'user_id' => $anggota->id,
            ]);
        }

        foreach (['Pesan pertama', 'Pesan kedua', 'Balasan siswa'] as $isiPesan) {
            ChatGrupPesan::query()->create([
                'chat_grup_id' => $grup->id,
                'user_id' => $siswa->id,
                'pesan' => $isiPesan,
            ]);
        }

        $response = $this->actingAs($siswa)
            ->get(route('chat.index', ['grup' => $grup->id]));

        $response->assertOk();
        $this->assertSame(
            ['Pesan pertama', 'Pesan kedua', 'Balasan siswa'],
            array_column($response->viewData('initialPesans'), 'pesan'),
        );
        $this->assertSame(
            ['16:00', '16:00', '16:00'],
            array_column($response->viewData('initialPesans'), 'created_at'),
        );
    }
}
