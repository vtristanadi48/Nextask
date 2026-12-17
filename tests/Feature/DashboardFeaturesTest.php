<?php

namespace Tests\Feature;

use App\Models\BantuanToken;
use App\Models\BantuanTokenPesan;
use App\Models\ChatGrup;
use App\Models\ChatGrupAnggota;
use App\Models\ChatGrupPesan;
use App\Models\GuruKelasMapel;
use App\Models\GuruProfile;
use App\Models\JadwalPelajaran;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PengumpulanTugas;
use App\Models\SiswaProfile;
use App\Models\TugasPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_student_dashboard_uses_the_nearest_unsubmitted_task_and_real_statistics(): void
    {
        $this->travelTo('2026-12-17 18:00:00');
        $kelas = $this->createClass('X RPL 1');
        $otherClass = $this->createClass('X RPL 2');
        [$guru, $guruProfile, $subject] = $this->createTeacherAndSubject();
        [$student, $studentProfile] = $this->createStudent($kelas, 'Siswa Dashboard');
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);

        $nearestTask = $this->createTask($guruProfile, $kelas, $subject, 'Tugas terdekat', now()->addHours(2));
        $submittedTask = $this->createTask($guruProfile, $kelas, $subject, 'Tugas sudah dikumpulkan', now()->addDay());
        $this->createTask($guruProfile, $otherClass, $subject, 'Tugas kelas lain', now()->addHour());

        PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $submittedTask->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'waktu_kumpul' => now()->subMinutes(10),
            'status' => 'dikumpulkan',
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => $this->todayName(),
            'sesi_ke' => 1,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '08:45:00',
            'mata_pelajaran_id' => $subject->getKey(),
            'guru_profile_id' => $guruProfile->getKey(),
        ]);
        $discussion = ChatGrup::query()->create([
            'nama_grup' => 'Diskusi kelas',
            'created_by' => $student->getKey(),
            'tipe' => 'tugas_kelompok',
        ]);
        ChatGrupAnggota::query()->create([
            'chat_grup_id' => $discussion->getKey(),
            'user_id' => $student->getKey(),
        ]);

        $response = $this->actingAs($student)->get(route('siswa.dashboard'));

        $response->assertOk()
            ->assertViewHas('nextTask', fn (TugasPelajaran $task): bool => $task->is($nearestTask))
            ->assertViewHas('totalActiveTasks', 2)
            ->assertViewHas('unsubmittedTaskCount', 1)
            ->assertViewHas('submittedTaskCount', 1)
            ->assertViewHas('discussionGroupCount', 1)
            ->assertViewHas('todayScheduleCount', 1)
            ->assertSee('Tugas terdekat')
            ->assertSee('Matematika')
            ->assertSee('Kerjakan / Lihat Tugas')
            ->assertDontSee('Tugas kelas lain');

        $response = $this->get(route('siswa.pembelajaran', [
            'tab' => 'tugas',
            'tugas_id' => $nearestTask->getKey(),
        ]));

        $response->assertOk()
            ->assertSee('id="tugas-'.$nearestTask->getKey().'"', false)
            ->assertSee('Tenggat:', false);
    }

    public function test_teacher_dashboard_shows_owned_class_task_and_recent_submission_statistics(): void
    {
        $this->travelTo('2026-12-17 18:00:00');
        $kelas = $this->createClass('XI RPL 1');
        [$teacher, $guruProfile, $subject] = $this->createTeacherAndSubject();
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);
        JadwalPelajaran::query()->create([
            'kelas_id' => $kelas->getKey(),
            'hari' => $this->todayName(),
            'sesi_ke' => 1,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '08:45:00',
            'mata_pelajaran_id' => $subject->getKey(),
            'guru_profile_id' => $guruProfile->getKey(),
        ]);
        [$student, $studentProfile] = $this->createStudent($kelas, 'Siswa Pengumpul');
        $task = $this->createTask($guruProfile, $kelas, $subject, 'Tugas yang perlu dinilai', now()->addDay());
        PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'waktu_kumpul' => now()->subMinutes(5),
            'status' => 'dikumpulkan',
        ]);

        $response = $this->actingAs($teacher)->get(route('guru.dashboard'));

        $response->assertOk()
            ->assertViewHas('todaySchedule', fn (JadwalPelajaran $schedule): bool => $schedule->hari === $this->todayName())
            ->assertViewHas('totalClassCount', 1)
            ->assertViewHas('activeTaskCount', 1)
            ->assertViewHas('pendingGradingCount', 1)
            ->assertViewHas('activeChatCount', 0)
            ->assertSee('Dashboard Guru')
            ->assertSee('Konten Mengajar')
            ->assertSee('Diskusi & Chat')
            ->assertDontSee('Aksi cepat')
            ->assertDontSee('Buka Konten Mengajar')
            ->assertDontSee('Buka Diskusi & Chat')
            ->assertSee('Pengumpulan tugas terbaru')
            ->assertSee('Tugas yang perlu dinilai')
            ->assertSee('Siswa Pengumpul')
            ->assertSee('Detail Tugas')
            ->assertSee(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]));
    }

    public function test_system_notifications_are_scoped_by_role_and_can_be_marked_read(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $kelas = $this->createClass('XII RPL 1');
        [$teacher, $guruProfile, $subject] = $this->createTeacherAndSubject();
        [$student, $studentProfile] = $this->createStudent($kelas, 'Siswa Notifikasi');
        $admin = User::factory()->withRole('admin')->create();
        $task = $this->createTask($guruProfile, $kelas, $subject, 'Tugas notifikasi siswa', now()->addDays(2));

        PengumpulanTugas::query()->create([
            'tugas_pelajaran_id' => $task->getKey(),
            'siswa_profile_id' => $studentProfile->getKey(),
            'waktu_kumpul' => now()->subMinutes(8),
            'feedback_guru' => 'Perbaiki kesimpulan.',
            'status' => 'revisi',
        ]);

        $token = BantuanToken::query()->create([
            'kode_token' => 'NX-'.Str::upper(Str::random(8)),
            'user_id' => $student->getKey(),
            'role_pengirim' => 'siswa',
            'subjek' => 'Bantuan akun siswa',
            'kategori' => 'Akun',
            'status' => 'menunggu',
        ]);
        BantuanTokenPesan::query()->create([
            'bantuan_token_id' => $token->getKey(),
            'user_id' => $admin->getKey(),
            'pesan' => 'Admin sudah membalas.',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Tiket bantuan baru')
            ->assertDontSee('Pengumpulan tugas baru')
            ->assertSee(e(route('admin.pusat-bantuan', ['tab' => 'tokens', 'token' => $token->getKey()])), false);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Pengumpulan tugas baru')
            ->assertSee(route('guru.konten-mengajar.tugas.show', [
                'tugasPelajaran' => $task,
            ]))
            ->assertDontSee('Tiket bantuan baru');

        $this->actingAs($student)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Tugas baru: Tugas notifikasi siswa')
            ->assertSee('Revisi tugas diminta')
            ->assertSee('Perbaiki kesimpulan.')
            ->assertSee('Balasan Admin di Pusat Bantuan')
            ->assertDontSee('Tiket bantuan baru')
            ->assertSee(route('siswa.pusat-bantuan', ['token' => $token->getKey()]), false);

        $this->from(route('siswa.dashboard'))
            ->post(route('dashboard.notifications.read'))
            ->assertRedirect(route('siswa.dashboard'));

        $this->assertNotNull($student->fresh()->last_read_notif_at);
        $this->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('Tenggat tugas mendekat')
            ->assertDontSee('notifikasi belum dibaca');
    }

    public function test_inbox_counts_incoming_messages_until_the_conversation_is_opened(): void
    {
        $student = User::factory()->withRole('siswa')->create();
        $guru = User::factory()->withRole('guru')->create();
        $grup = ChatGrup::query()->create([
            'nama_grup' => 'Chat siswa dan guru',
            'created_by' => $guru->getKey(),
            'tipe' => 'pribadi',
        ]);

        foreach ([$student, $guru] as $member) {
            ChatGrupAnggota::query()->create([
                'chat_grup_id' => $grup->getKey(),
                'user_id' => $member->getKey(),
            ]);
        }

        $message = ChatGrupPesan::query()->create([
            'chat_grup_id' => $grup->getKey(),
            'user_id' => $guru->getKey(),
            'pesan' => 'Pesan baru untuk siswa',
        ]);

        $this->actingAs($student)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('1 pesan belum dibaca')
            ->assertSee('Pesan baru untuk siswa')
            ->assertSee(route('chat.index', ['grup' => $grup->getKey()]), false);

        $this->get(route('chat.index', ['grup' => $grup->getKey()]))
            ->assertOk();

        $this->assertDatabaseHas('chat_grup_anggotas', [
            'chat_grup_id' => $grup->getKey(),
            'user_id' => $student->getKey(),
            'last_read_message_id' => $message->getKey(),
        ]);

        $newMessage = ChatGrupPesan::query()->create([
            'chat_grup_id' => $grup->getKey(),
            'user_id' => $guru->getKey(),
            'pesan' => 'Pesan baru saat chat terbuka',
        ]);
        $this->getJson(route('chat.grup.pesans', [
            'grup' => $grup->getKey(),
            'after_id' => $message->getKey(),
        ]))->assertOk();

        $this->assertDatabaseHas('chat_grup_anggotas', [
            'chat_grup_id' => $grup->getKey(),
            'user_id' => $student->getKey(),
            'last_read_message_id' => $newMessage->getKey(),
        ]);

        $this->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertDontSee('pesan belum dibaca');
    }

    private function createClass(string $name): Kelas
    {
        $jurusan = Jurusan::query()->create([
            'kode_jurusan' => 'RPL'.random_int(100, 999),
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);

        return Kelas::query()->create([
            'nama_kelas' => $name,
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
    }

    /**
     * @return array{User, GuruProfile, MataPelajaran}
     */
    private function createTeacherAndSubject(): array
    {
        $teacher = User::factory()->withRole('guru')->create();
        $guruProfile = $teacher->guruProfile()->create([
            'nip' => 'NIP'.random_int(100000, 999999),
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT'.random_int(100, 999),
            'nama_mapel' => 'Matematika',
        ]);

        return [$teacher, $guruProfile, $subject];
    }

    /**
     * @return array{User, SiswaProfile}
     */
    private function createStudent(Kelas $kelas, string $name): array
    {
        $student = User::factory()->withRole('siswa')->create(['name' => $name]);
        $studentProfile = $student->siswaProfile()->create([
            'nisn' => (string) random_int(1000000000, 9999999999),
            'kelas_id' => $kelas->getKey(),
        ]);

        return [$student, $studentProfile];
    }

    private function createTask(
        GuruProfile $guruProfile,
        Kelas $kelas,
        MataPelajaran $subject,
        string $title,
        \DateTimeInterface $deadline,
    ): TugasPelajaran {
        return TugasPelajaran::query()->create([
            'guru_profile_id' => $guruProfile->getKey(),
            'kelas_id' => $kelas->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
            'jenis' => 'individu',
            'judul' => $title,
            'instruksi' => 'Kerjakan tugas.',
            'tenggat_waktu' => $deadline,
        ]);
    }

    private function todayName(): string
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ][now(config('app.local_timezone'))->dayOfWeekIso];
    }
}
