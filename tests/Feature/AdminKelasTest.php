<?php

namespace Tests\Feature;

use App\Models\GuruKelasMapel;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminKelasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public static function masterDataTabs(): array
    {
        return [
            'guru' => ['guru', 'List Data Guru'],
            'siswa' => ['siswa', 'List Data Siswa'],
            'kelas' => ['kelas', 'List Data Kelas'],
            'jurusan' => ['jurusan', 'List Data Jurusan'],
            'mata pelajaran' => ['mapel', 'List Data Mata Pelajaran'],
        ];
    }

    #[DataProvider('masterDataTabs')]
    public function test_admin_can_open_each_master_data_tab(string $tab, string $heading): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.master-data', ['tab' => $tab]))
            ->assertOk()
            ->assertSee('Pusat Master Data')
            ->assertSee($heading)
            ->assertSee('Tambah Data')
            ->assertSee('aria-current="page"', false);
    }

    public function test_master_data_success_message_is_rendered_once(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $response = $this->actingAs($admin)
            ->withSession(['status' => 'Data berhasil ditambahkan.'])
            ->get(route('admin.master-data', ['tab' => 'siswa']))
            ->assertOk();

        $content = $response->getContent();
        $statusPosition = strpos($content, 'Data berhasil ditambahkan.');
        $this->assertSame(1, substr_count($content, 'Data berhasil ditambahkan.'));
        $this->assertNotFalse($statusPosition);
        $this->assertLessThan($statusPosition, strpos($content, 'Pusat Master Data'));
        $this->assertLessThan(strpos($content, 'aria-label="Kategori master data"'), $statusPosition);
    }

    public function test_master_data_sorts_records_using_the_selected_whitelisted_column(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $jurusanRpl = Jurusan::query()->create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $jurusanTjkt = Jurusan::query()->create([
            'kode_jurusan' => 'TJKT',
            'nama_jurusan' => 'Teknik Jaringan Komputer',
        ]);
        $classX = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusanRpl->getKey(),
        ]);
        $classXii = Kelas::query()->create([
            'nama_kelas' => 'XII TJKT 1',
            'tingkat' => 'XII',
            'jurusan_id' => $jurusanTjkt->getKey(),
        ]);

        $teacherZulu = User::factory()->withRole('guru')->create(['name' => 'Guru Zulu']);
        $teacherZulu->guruProfile()->create(['nip' => '198501012010011002']);
        $teacherAlpha = User::factory()->withRole('guru')->create(['name' => 'Guru Alpha']);
        $teacherAlpha->guruProfile()->create(['nip' => '198501012010011001']);

        $studentZulu = User::factory()->withRole('siswa')->create(['name' => 'Siswa Zulu']);
        $studentZulu->siswaProfile()->create([
            'nisn' => '0000000002',
            'kelas_id' => $classXii->getKey(),
        ]);
        $studentAlpha = User::factory()->withRole('siswa')->create(['name' => 'Siswa Alpha']);
        $studentAlpha->siswaProfile()->create([
            'nisn' => '0000000001',
            'kelas_id' => $classX->getKey(),
        ]);

        $mapelZulu = MataPelajaran::query()->create([
            'kode_mapel' => 'ZULU',
            'nama_mapel' => 'Zulu Studies',
        ]);
        $mapelAlpha = MataPelajaran::query()->create([
            'kode_mapel' => 'ALPHA',
            'nama_mapel' => 'Algebra',
        ]);

        $this->actingAs($admin);

        $teacherResponse = $this->get(route('admin.master-data', [
            'tab' => 'guru',
            'sort' => 'nip',
            'direction' => 'desc',
        ]))->assertOk();
        $this->assertSame(
            [$teacherZulu->getKey(), $teacherAlpha->getKey()],
            $teacherResponse->viewData('records')->getCollection()->modelKeys(),
        );

        $studentResponse = $this->get(route('admin.master-data', [
            'tab' => 'siswa',
            'sort' => 'kelas',
            'direction' => 'asc',
        ]))->assertOk();
        $this->assertSame(
            [$studentAlpha->getKey(), $studentZulu->getKey()],
            $studentResponse->viewData('records')->getCollection()->modelKeys(),
        );

        $classResponse = $this->get(route('admin.master-data', [
            'tab' => 'kelas',
            'sort' => 'tingkat',
            'direction' => 'desc',
        ]))->assertOk();
        $this->assertSame(
            [$classXii->getKey(), $classX->getKey()],
            $classResponse->viewData('records')->getCollection()->modelKeys(),
        );

        $jurusanResponse = $this->get(route('admin.master-data', [
            'tab' => 'jurusan',
            'sort' => 'kode_jurusan',
            'direction' => 'desc',
        ]))->assertOk();
        $this->assertSame(
            [$jurusanTjkt->getKey(), $jurusanRpl->getKey()],
            $jurusanResponse->viewData('records')->getCollection()->modelKeys(),
        );

        $subjectResponse = $this->get(route('admin.master-data', [
            'tab' => 'mapel',
            'sort' => 'nama_mapel',
            'direction' => 'asc',
        ]))->assertOk();
        $this->assertSame(
            [$mapelAlpha->getKey(), $mapelZulu->getKey()],
            $subjectResponse->viewData('records')->getCollection()->modelKeys(),
        );
    }

    public function test_master_data_sort_controls_keep_search_and_tab_parameters(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.master-data', [
                'tab' => 'guru',
                'search' => 'Guru',
                'sort' => 'name',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertSee('Urutkan')
            ->assertSee('Nama Guru')
            ->assertSee('search=Guru', false)
            ->assertSee('sort=name&amp;direction=desc', false)
            ->assertSee('sort=created_at&amp;direction=desc', false)
            ->assertSee('Nama A-Z')
            ->assertSee('Nama Z-A');
    }

    public function test_master_data_created_at_sort_supports_latest_and_oldest_ordering(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $olderSubject = MataPelajaran::query()->create([
            'kode_mapel' => 'OLD',
            'nama_mapel' => 'Older Subject',
        ]);
        $olderSubject->created_at = now()->subDays(2)->startOfDay();
        $olderSubject->save();
        $newerSubject = MataPelajaran::query()->create([
            'kode_mapel' => 'NEW',
            'nama_mapel' => 'Newer Subject',
        ]);
        $newerSubject->created_at = now()->startOfDay();
        $newerSubject->save();

        $this->actingAs($admin);

        $latestResponse = $this->get(route('admin.master-data', [
            'tab' => 'mapel',
            'sort' => 'created_at',
            'direction' => 'desc',
        ]))->assertOk();
        $this->assertSame(
            [$newerSubject->getKey(), $olderSubject->getKey()],
            $latestResponse->viewData('records')->getCollection()->modelKeys(),
        );

        $oldestResponse = $this->get(route('admin.master-data', [
            'tab' => 'mapel',
            'sort' => 'created_at',
            'direction' => 'asc',
        ]))->assertOk();
        $this->assertSame(
            [$olderSubject->getKey(), $newerSubject->getKey()],
            $oldestResponse->viewData('records')->getCollection()->modelKeys(),
        );

        $defaultDirectionResponse = $this->get(route('admin.master-data', [
            'tab' => 'mapel',
            'sort' => 'created_at',
        ]))->assertOk();
        $this->assertSame(
            [$newerSubject->getKey(), $olderSubject->getKey()],
            $defaultDirectionResponse->viewData('records')->getCollection()->modelKeys(),
        );
    }

    public function test_master_data_rejects_sort_columns_outside_the_active_tab_whitelist(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'guru']))
            ->get(route('admin.master-data', [
                'tab' => 'guru',
                'sort' => 'name; DROP TABLE users',
                'direction' => 'asc',
            ]))
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors('sort');

        $this->assertDatabaseHas('users', ['id' => $admin->getKey()]);
    }

    public function test_only_admins_can_open_the_master_data_page(): void
    {
        $this->get(route('admin.master-data'))
            ->assertRedirect(route('login'));

        $student = User::factory()->withRole('siswa')->create();

        $this->actingAs($student)
            ->get(route('admin.master-data'))
            ->assertForbidden();

        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get('/admin/kelas')
            ->assertNotFound();

        $this->actingAs($student)
            ->getJson(route('admin.master-data.next-name', [
                'tingkat' => 'X',
                'jurusan_id' => 1,
            ]))->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_a_teacher_account_with_its_profile(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $math = MataPelajaran::query()->create([
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
        ]);
        $english = MataPelajaran::query()->create([
            'kode_mapel' => 'BING',
            'nama_mapel' => 'Bahasa Inggris',
        ]);
        $class = Kelas::query()->create([
            'nama_kelas' => 'X RPL Mapel',
            'tingkat' => 'X',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru Pertama',
                'email' => 'guru.pertama@example.test',
                'nip' => '198501012010011001',
                'no_hp' => '081234567890',
                'password' => 'secret-password',
                'mata_pelajaran_ids' => [$math->getKey(), $english->getKey()],
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasNoErrors();

        $teacher = User::query()->where('email', 'guru.pertama@example.test')->firstOrFail();
        $this->assertTrue($teacher->hasRole('guru'));
        $this->assertTrue($teacher->must_change_credentials);
        $this->assertDatabaseHas('guru_profiles', [
            'user_id' => $teacher->getKey(),
            'nip' => '198501012010011001',
            'no_hp' => '081234567890',
        ]);
        $profile = $teacher->guruProfile()->firstOrFail();
        $this->assertDatabaseHas('guru_kelas_mapels', [
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => null,
            'mata_pelajaran_id' => $math->getKey(),
        ]);
        $this->assertDatabaseHas('guru_kelas_mapels', [
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => null,
            'mata_pelajaran_id' => $english->getKey(),
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $class->getKey(),
            'mata_pelajaran_id' => $math->getKey(),
        ]);

        $this->put(route('admin.master-data.update', ['tab' => 'guru', 'id' => $teacher->getKey()]), [
            'name' => 'Guru Diperbarui',
            'email' => 'guru.pertama@example.test',
            'nip' => '198501012010011001',
            'no_hp' => '081234567891',
            'password' => '',
            'mata_pelajaran_ids' => [$english->getKey()],
        ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $teacher->getKey(),
            'name' => 'Guru Diperbarui',
        ]);
        $this->assertDatabaseHas('guru_profiles', [
            'user_id' => $teacher->getKey(),
            'nip' => '198501012010011001',
        ]);
        $this->assertDatabaseMissing('guru_kelas_mapels', [
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => null,
            'mata_pelajaran_id' => $math->getKey(),
        ]);
        $this->assertDatabaseHas('guru_kelas_mapels', [
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => null,
            'mata_pelajaran_id' => $english->getKey(),
        ]);
        $this->assertDatabaseHas('guru_kelas_mapels', [
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $class->getKey(),
            'mata_pelajaran_id' => $math->getKey(),
        ]);

        $this->get(route('admin.master-data', ['tab' => 'guru']))
            ->assertOk()
            ->assertSee('NIP')
            ->assertSee('name="nip"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('minlength="18"', false)
            ->assertSee('maxlength="18"', false)
            ->assertSee('placeholder="18 digit NIP"', false)
            ->assertSee('required', false);

        $otherTeacher = User::factory()->withRole('guru')->create();
        $otherTeacher->guruProfile()->create(['nip' => '198601012010011002']);

        $this->from(route('admin.master-data', ['tab' => 'guru']))
            ->put(route('admin.master-data.update', ['tab' => 'guru', 'id' => $teacher->getKey()]), [
                'name' => 'Guru Diperbarui',
                'email' => 'guru.pertama@example.test',
                'nip' => '198601012010011002',
                'no_hp' => '081234567891',
                'password' => '',
                'editing_id' => (string) $teacher->getKey(),
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors([
                'nip' => 'NIP ini sudah terdaftar pada guru lain.',
            ]);

        $this->get(route('admin.master-data', ['tab' => 'guru']))
            ->assertOk()
            ->assertSee('data-failed-edit-id="'.$teacher->getKey().'"', false)
            ->assertSee('Guru Diperbarui', false);

        $this->assertDatabaseHas('guru_profiles', [
            'user_id' => $teacher->getKey(),
            'nip' => '198501012010011001',
        ]);

        $this->delete(route('admin.master-data.destroy', ['tab' => 'guru', 'id' => $teacher->getKey()]))
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']));

        $this->assertDatabaseMissing('users', ['id' => $teacher->getKey()]);
        $this->assertDatabaseMissing('guru_profiles', ['user_id' => $teacher->getKey()]);
    }

    public function test_teacher_account_rejects_subject_ids_not_in_the_database(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'guru']))
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru Mapel Tidak Valid',
                'email' => 'invalid.subject@example.test',
                'nip' => '198501012010011001',
                'password' => 'secret-password',
                'mata_pelajaran_ids' => [999999],
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors([
                'mata_pelajaran_ids.0' => 'Mata pelajaran yang dipilih tidak tersedia.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'invalid.subject@example.test']);
    }

    public function test_teacher_account_rejects_duplicate_subject_ids(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'guru']))
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru Mapel Duplikat',
                'email' => 'duplicate.subject@example.test',
                'nip' => '198501012010011001',
                'password' => 'secret-password',
                'mata_pelajaran_ids' => [$subject->getKey(), $subject->getKey()],
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors([
                'mata_pelajaran_ids.1' => 'Mata pelajaran tidak boleh dipilih lebih dari sekali.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'duplicate.subject@example.test']);
    }

    public function test_teacher_form_lists_database_subjects_and_explains_when_none_exist(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->get(route('admin.master-data', ['tab' => 'guru']))
            ->assertOk()
            ->assertSee('Belum ada mata pelajaran tersedia.');

        MataPelajaran::query()->create([
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika dari database',
        ]);

        $this->get(route('admin.master-data', ['tab' => 'guru']))
            ->assertOk()
            ->assertSee('Matematika dari database')
            ->assertSee('data-subject-search', false)
            ->assertSee('name="mata_pelajaran_ids[]"', false);
    }

    public function test_teacher_account_can_be_created_without_subject_assignments(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru Tanpa Mapel',
                'email' => 'teacher.without.subjects@example.test',
                'nip' => '198501012010011001',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasNoErrors();

        $teacher = User::query()->where('email', 'teacher.without.subjects@example.test')->firstOrFail();
        $this->assertModelExists($teacher->guruProfile()->firstOrFail());
        $this->assertDatabaseCount('guru_kelas_mapels', 0);
    }

    public function test_teacher_account_requires_an_eighteen_digit_nip(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'guru']))
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru NIP Tidak Valid',
                'email' => 'invalid.nip@example.test',
                'nip' => '19870001',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors([
                'nip' => 'NIP harus terdiri dari 18 digit angka.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'invalid.nip@example.test']);
    }

    public function test_teacher_account_requires_a_nip(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'guru']))
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru Tanpa NIP',
                'email' => 'missing.nip@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors([
                'nip' => 'NIP wajib diisi.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'missing.nip@example.test']);
    }

    public function test_teacher_account_rejects_an_already_registered_nip(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $existingTeacher = User::factory()->withRole('guru')->create();
        $existingTeacher->guruProfile()->create(['nip' => '198501012010011001']);

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'guru']))
            ->post(route('admin.master-data.store', ['tab' => 'guru']), [
                'name' => 'Guru Duplikat',
                'email' => 'duplicate.nip@example.test',
                'nip' => '198501012010011001',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'guru']))
            ->assertSessionHasErrors([
                'nip' => 'NIP ini sudah terdaftar pada guru lain.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'duplicate.nip@example.test']);
    }

    public function test_admin_can_create_update_and_delete_a_student_account_with_its_profile(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->post(route('admin.master-data.store', ['tab' => 'siswa']), [
                'name' => 'Siswa Pertama',
                'email' => 'siswa.pertama@example.test',
                'nisn' => '0012345678',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']))
            ->assertSessionHasNoErrors();

        $student = User::query()->where('email', 'siswa.pertama@example.test')->firstOrFail();
        $this->assertTrue($student->hasRole('siswa'));
        $this->assertTrue($student->must_change_credentials);
        $this->assertDatabaseHas('siswa_profiles', [
            'user_id' => $student->getKey(),
            'nisn' => '0012345678',
            'kelas_id' => null,
        ]);

        $this->put(route('admin.master-data.update', ['tab' => 'siswa', 'id' => $student->getKey()]), [
            'name' => 'Siswa Diperbarui',
            'email' => 'siswa.pertama@example.test',
            'nisn' => '0012345678',
            'password' => '',
        ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $student->getKey(),
            'name' => 'Siswa Diperbarui',
        ]);
        $this->assertDatabaseHas('siswa_profiles', [
            'user_id' => $student->getKey(),
            'nisn' => '0012345678',
            'kelas_id' => null,
        ]);

        $otherStudent = User::factory()->withRole('siswa')->create();
        $otherStudent->siswaProfile()->create(['nisn' => '0098765432']);

        $this->from(route('admin.master-data', ['tab' => 'siswa']))
            ->put(route('admin.master-data.update', ['tab' => 'siswa', 'id' => $student->getKey()]), [
                'name' => 'Siswa Diperbarui',
                'email' => 'siswa.pertama@example.test',
                'nisn' => '0098765432',
                'password' => '',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']))
            ->assertSessionHasErrors([
                'nisn' => 'NISN ini sudah terdaftar pada siswa lain.',
            ]);

        $this->assertDatabaseHas('siswa_profiles', [
            'user_id' => $student->getKey(),
            'nisn' => '0012345678',
        ]);

        $this->get(route('admin.master-data', ['tab' => 'siswa']))
            ->assertOk()
            ->assertSee('Belum ditempatkan')
            ->assertSee('NISN')
            ->assertSee('name="nisn"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('maxlength="10"', false)
            ->assertSee('placeholder="10 digit"', false)
            ->assertSee('required', false)
            ->assertDontSee('name="kelas_id"', false);

        $this->delete(route('admin.master-data.destroy', ['tab' => 'siswa', 'id' => $student->getKey()]))
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']));

        $this->assertDatabaseMissing('users', ['id' => $student->getKey()]);
        $this->assertDatabaseMissing('siswa_profiles', ['user_id' => $student->getKey()]);
    }

    public function test_student_account_requires_a_ten_digit_nisn(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'siswa']))
            ->post(route('admin.master-data.store', ['tab' => 'siswa']), [
                'name' => 'Siswa Tidak Valid',
                'email' => 'invalid.student@example.test',
                'nisn' => '1234',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']))
            ->assertSessionHasErrors([
                'nisn' => 'NISN harus terdiri dari 10 digit angka.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'invalid.student@example.test']);
    }

    public function test_student_account_requires_a_nisn(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'siswa']))
            ->post(route('admin.master-data.store', ['tab' => 'siswa']), [
                'name' => 'Siswa Tanpa NISN',
                'email' => 'missing.nisn@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']))
            ->assertSessionHasErrors([
                'nisn' => 'NISN wajib diisi.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'missing.nisn@example.test']);
    }

    public function test_student_account_rejects_an_already_registered_nisn(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $existingStudent = User::factory()->withRole('siswa')->create();
        $existingStudent->siswaProfile()->create(['nisn' => '0012345678']);

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'siswa']))
            ->post(route('admin.master-data.store', ['tab' => 'siswa']), [
                'name' => 'Siswa Duplikat',
                'email' => 'duplicate.nisn@example.test',
                'nisn' => '0012345678',
                'password' => 'secret-password',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'siswa']))
            ->assertSessionHasErrors([
                'nisn' => 'NISN ini sudah terdaftar pada siswa lain.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'duplicate.nisn@example.test']);
    }

    public function test_admin_can_manage_jurusan_classes_and_subjects(): void
    {
        $admin = User::factory()->withRole('admin')->create();

        $this->actingAs($admin)
            ->post(route('admin.master-data.store', ['tab' => 'jurusan']), [
                'kode_jurusan' => 'RPL',
                'nama_jurusan' => 'Rekayasa Perangkat Lunak',
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'jurusan']));

        $jurusan = Jurusan::query()->where('kode_jurusan', 'RPL')->firstOrFail();

        $this->post(route('admin.master-data.store', ['tab' => 'mapel']), [
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika',
        ])->assertRedirect(route('admin.master-data', ['tab' => 'mapel']));

        $subject = MataPelajaran::query()->where('kode_mapel', 'MTK')->firstOrFail();

        $this->post(route('admin.master-data.store', ['tab' => 'kelas']), [
            'nama_kelas' => 'Nama yang dikirim tidak digunakan',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ])->assertRedirect(route('admin.master-data', ['tab' => 'kelas']));

        $class = Kelas::query()->where('nama_kelas', 'X RPL 1')->firstOrFail();
        $this->assertDatabaseHas('kelas', [
            'id' => $class->getKey(),
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => null,
        ]);

        $this->put(route('admin.master-data.update', ['tab' => 'kelas', 'id' => $class->getKey()]), [
            'nama_kelas' => 'Nama yang dikirim tidak digunakan',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
        ])->assertRedirect(route('admin.master-data', ['tab' => 'kelas']));

        $this->assertDatabaseHas('kelas', [
            'id' => $class->getKey(),
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => null,
        ]);

        $this->get(route('admin.master-data', ['tab' => 'kelas']))
            ->assertOk()
            ->assertSee('name="jurusan_id"', false)
            ->assertSee('name="wali_kelas_id"', false)
            ->assertSee('Nama kelas dibuat secara otomatis berdasarkan tingkat dan jurusan yang dipilih.')
            ->assertSee('Jumlah Siswa');
        $this->get(route('admin.master-data', ['tab' => 'jurusan']))
            ->assertOk()
            ->assertSee('Jumlah Kelas')
            ->assertSee('<td class="px-4 py-4 text-slate-600">1</td>', false);

        $this->put(route('admin.master-data.update', ['tab' => 'mapel', 'id' => $subject->getKey()]), [
            'kode_mapel' => 'MTK',
            'nama_mapel' => 'Matematika Lanjutan',
        ])->assertRedirect(route('admin.master-data', ['tab' => 'mapel']));

        $this->assertDatabaseHas('mata_pelajarans', [
            'id' => $subject->getKey(),
            'nama_mapel' => 'Matematika Lanjutan',
        ]);

        $this->delete(route('admin.master-data.destroy', ['tab' => 'kelas', 'id' => $class->getKey()]));
        $this->delete(route('admin.master-data.destroy', ['tab' => 'mapel', 'id' => $subject->getKey()]));
        $this->delete(route('admin.master-data.destroy', ['tab' => 'jurusan', 'id' => $jurusan->getKey()]));

        $this->assertDatabaseMissing('kelas', ['id' => $class->getKey()]);
        $this->assertDatabaseMissing('mata_pelajarans', ['id' => $subject->getKey()]);
        $this->assertDatabaseMissing('jurusans', ['id' => $jurusan->getKey()]);
    }

    public function test_class_names_are_generated_and_jurusan_homeroom_and_student_count_are_connected(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $adminProfile = $admin->guruProfile()->create([
            'nip' => '198701012010011002',
        ]);
        $teacher = User::factory()->withRole('guru')->create(['name' => 'Guru Wali']);
        $teacherProfile = $teacher->guruProfile()->create([
            'nip' => '198701012010011003',
        ]);
        $anotherTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Kedua']);
        $anotherTeacherProfile = $anotherTeacher->guruProfile()->create([
            'nip' => '198701012010011004',
        ]);
        $thirdTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Ketiga']);
        $thirdTeacherProfile = $thirdTeacher->guruProfile()->create([
            'nip' => '198701012010011009',
        ]);
        $jurusan = $this->createJurusan();
        $otherJurusan = Jurusan::query()->create([
            'kode_jurusan' => 'TJKT',
            'nama_jurusan' => 'Teknik Jaringan Komputer dan Telekomunikasi',
        ]);
        $firstClass = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
        $thirdClass = Kelas::query()->create([
            'nama_kelas' => 'X RPL 3',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'kelas']))
            ->post(route('admin.master-data.store', ['tab' => 'kelas']), [
                'tingkat' => 'X',
                'jurusan_id' => $jurusan->getKey(),
                'wali_kelas_id' => $adminProfile->getKey(),
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasErrors([
                'wali_kelas_id' => 'Wali kelas yang dipilih tidak tersedia.',
            ]);

        $this->assertDatabaseCount('kelas', 2);

        $this->actingAs($admin)
            ->post(route('admin.master-data.store', ['tab' => 'kelas']), [
                'nama_kelas' => 'X RPL 1',
                'tingkat' => 'X',
                'jurusan_id' => $jurusan->getKey(),
                'wali_kelas_id' => $teacherProfile->getKey(),
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasNoErrors();

        $class = Kelas::query()->where('nama_kelas', 'X RPL 4')->firstOrFail();
        $this->assertDatabaseHas('kelas', [
            'id' => $class->getKey(),
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $teacherProfile->getKey(),
        ]);
        $student = User::factory()->withRole('siswa')->create();
        $student->siswaProfile()->create([
            'nisn' => '0012345678',
            'kelas_id' => $class->getKey(),
        ]);

        $this->post(route('admin.master-data.store', ['tab' => 'kelas']), [
            'nama_kelas' => 'X RPL 4',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ])->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasNoErrors();

        $classWithoutHomeroom = Kelas::query()->where('nama_kelas', 'X RPL 5')->firstOrFail();
        $this->assertNull($classWithoutHomeroom->wali_kelas_id);

        $this->put(route('admin.master-data.update', ['tab' => 'kelas', 'id' => $classWithoutHomeroom->getKey()]), [
            'nama_kelas' => 'Nama edit tidak digunakan',
            'tingkat' => 'XII',
            'jurusan_id' => $otherJurusan->getKey(),
            'wali_kelas_id' => $anotherTeacherProfile->getKey(),
        ])->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kelas', [
            'id' => $classWithoutHomeroom->getKey(),
            'nama_kelas' => 'XII TJKT 1',
            'tingkat' => 'XII',
            'jurusan_id' => $otherJurusan->getKey(),
            'wali_kelas_id' => $anotherTeacherProfile->getKey(),
        ]);

        $this->put(route('admin.master-data.update', ['tab' => 'kelas', 'id' => $classWithoutHomeroom->getKey()]), [
            'nama_kelas' => 'Nama edit tidak digunakan',
            'tingkat' => 'XII',
            'jurusan_id' => $otherJurusan->getKey(),
            'wali_kelas_id' => $thirdTeacherProfile->getKey(),
        ])->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kelas', [
            'id' => $classWithoutHomeroom->getKey(),
            'nama_kelas' => 'XII TJKT 1',
            'wali_kelas_id' => $thirdTeacherProfile->getKey(),
        ]);
        $this->assertModelExists($firstClass);
        $this->assertModelExists($thirdClass);

        $this->get(route('admin.master-data', ['tab' => 'kelas']))
            ->assertOk()
            ->assertSee('X RPL 4')
            ->assertSee('XII TJKT 1')
            ->assertSee('Guru Wali')
            ->assertSee('198701012010011003')
            ->assertSee('RPL - Rekayasa Perangkat Lunak')
            ->assertSee('Guru Wali - NIP 198701012010011003')
            ->assertSee('readonly data-class-name-input', false)
            ->assertSee('Teknik Jaringan Komputer dan Telekomunikasi')
            ->assertSee('Jumlah Siswa')
            ->assertSee('<td class="px-4 py-4 text-slate-600">1</td>', false);

        $this->get(route('admin.master-data', ['tab' => 'jurusan']))
            ->assertOk()
            ->assertSee('<td class="px-4 py-4 text-slate-600">3</td>', false)
            ->assertSee('<td class="px-4 py-4 text-slate-600">1</td>', false);
    }

    public function test_class_form_only_lists_unassigned_teachers_and_keeps_current_wali_for_editing(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $assignedTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Sudah Jadi Wali']);
        $assignedProfile = $assignedTeacher->guruProfile()->create([
            'nip' => '198701012010011005',
        ]);
        $availableTeacher = User::factory()->withRole('guru')->create(['name' => 'Guru Belum Jadi Wali']);
        $availableProfile = $availableTeacher->guruProfile()->create([
            'nip' => '198701012010011006',
        ]);
        $jurusan = $this->createJurusan();
        Kelas::query()->create([
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $assignedProfile->getKey(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.master-data', ['tab' => 'kelas']))
            ->assertOk()
            ->assertSee(
                '<option value="'.$availableProfile->getKey().'" >Guru Belum Jadi Wali - NIP 198701012010011006</option>',
                false,
            )
            ->assertDontSee(
                '<option value="'.$assignedProfile->getKey().'" >Guru Sudah Jadi Wali - NIP 198701012010011005</option>',
                false,
            )
            ->assertSee('wali_kelas_label', false)
            ->assertSee('Guru Sudah Jadi Wali - NIP 198701012010011005');
    }

    public function test_class_store_and_update_reject_a_wali_already_assigned_to_another_class(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $teacher = User::factory()->withRole('guru')->create(['name' => 'Guru Wali']);
        $profile = $teacher->guruProfile()->create([
            'nip' => '198701012010011007',
        ]);
        $jurusan = $this->createJurusan();
        Kelas::query()->create([
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $profile->getKey(),
        ]);
        $classWithoutWali = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.master-data', ['tab' => 'kelas']))
            ->post(route('admin.master-data.store', ['tab' => 'kelas']), [
                'tingkat' => 'XII',
                'jurusan_id' => $jurusan->getKey(),
                'wali_kelas_id' => $profile->getKey(),
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasErrors([
                'wali_kelas_id' => 'Guru ini sudah menjadi wali kelas di kelas lain.',
            ]);

        $this->put(route('admin.master-data.update', ['tab' => 'kelas', 'id' => $classWithoutWali->getKey()]), [
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $profile->getKey(),
        ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasErrors([
                'wali_kelas_id' => 'Guru ini sudah menjadi wali kelas di kelas lain.',
            ]);

        $this->assertDatabaseCount('kelas', 2);
        $this->assertDatabaseHas('kelas', [
            'id' => $classWithoutWali->getKey(),
            'wali_kelas_id' => null,
        ]);
    }

    public function test_class_edit_can_keep_its_existing_wali_even_if_legacy_data_repeats_the_assignment(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $teacher = User::factory()->withRole('guru')->create();
        $profile = $teacher->guruProfile()->create([
            'nip' => '198701012010011008',
        ]);
        $jurusan = $this->createJurusan();
        $class = Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $profile->getKey(),
        ]);
        Kelas::query()->create([
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $profile->getKey(),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.master-data.update', ['tab' => 'kelas', 'id' => $class->getKey()]), [
                'tingkat' => 'X',
                'jurusan_id' => $jurusan->getKey(),
                'wali_kelas_id' => $profile->getKey(),
            ])
            ->assertRedirect(route('admin.master-data', ['tab' => 'kelas']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kelas', [
            'id' => $class->getKey(),
            'wali_kelas_id' => $profile->getKey(),
        ]);
    }

    public function test_class_name_preview_uses_the_highest_number_per_tingkat_and_jurusan(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $jurusan = $this->createJurusan();
        $otherJurusan = Jurusan::query()->create([
            'kode_jurusan' => 'TJKT',
            'nama_jurusan' => 'Teknik Jaringan Komputer dan Telekomunikasi',
        ]);

        Kelas::query()->create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
        Kelas::query()->create([
            'nama_kelas' => 'X RPL 3',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
        ]);
        Kelas::query()->create([
            'nama_kelas' => 'XI RPL 9',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
        ]);
        Kelas::query()->create([
            'nama_kelas' => 'X TJKT 4',
            'tingkat' => 'X',
            'jurusan_id' => $otherJurusan->getKey(),
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.master-data.next-name', [
                'tingkat' => 'X',
                'jurusan_id' => $jurusan->getKey(),
            ]))
            ->assertOk()
            ->assertExactJson(['nama_kelas' => 'X RPL 4']);

        $this->getJson(route('admin.master-data.next-name', [
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
        ]))
            ->assertOk()
            ->assertExactJson(['nama_kelas' => 'XI RPL 10']);

        $this->getJson(route('admin.master-data.next-name', [
            'tingkat' => 'X',
            'jurusan_id' => $otherJurusan->getKey(),
        ]))
            ->assertOk()
            ->assertExactJson(['nama_kelas' => 'X TJKT 5']);
    }

    public function test_jurusan_in_use_cannot_be_deleted(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $jurusan = $this->createJurusan();
        $class = Kelas::query()->create([
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 'XI',
            'jurusan_id' => $jurusan->getKey(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.master-data.destroy', ['tab' => 'jurusan', 'id' => $jurusan->getKey()]))
            ->assertRedirect(route('admin.master-data', ['tab' => 'jurusan']))
            ->assertSessionHasErrors('delete');

        $this->assertModelExists($jurusan);
        $this->assertModelExists($class);
    }

    public function test_teacher_detail_shows_homeroom_status_and_teaching_assignments(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        $teacher = User::factory()->withRole('guru')->create([
            'name' => 'Guru Detail',
            'email' => 'guru.detail@example.test',
        ]);
        $profile = $teacher->guruProfile()->create([
            'nip' => '198701012010011004',
            'no_hp' => '081234567892',
        ]);
        $jurusan = $this->createJurusan();
        $class = Kelas::query()->create([
            'nama_kelas' => 'X RPL Detail',
            'tingkat' => 'X',
            'jurusan_id' => $jurusan->getKey(),
            'wali_kelas_id' => $profile->getKey(),
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'IPA',
            'nama_mapel' => 'Ilmu Pengetahuan Alam',
        ]);
        GuruKelasMapel::query()->create([
            'guru_profile_id' => $profile->getKey(),
            'kelas_id' => $class->getKey(),
            'mata_pelajaran_id' => $subject->getKey(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.master-data', ['tab' => 'guru']))
            ->assertOk()
            ->assertSee('Lihat Detail')
            ->assertSee('Guru Detail')
            ->assertSee('X RPL Detail')
            ->assertSee('Ilmu Pengetahuan Alam')
            ->assertSee('Belum ada penugasan kelas');
    }

    public function test_search_keeps_the_selected_tab_and_filters_its_records(): void
    {
        $admin = User::factory()->withRole('admin')->create();
        User::factory()->withRole('guru')->create([
            'name' => 'Guru Dicari',
            'email' => 'needle.teacher@example.test',
        ]);
        User::factory()->withRole('guru')->create([
            'name' => 'Guru Lain',
            'email' => 'other.teacher@example.test',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.master-data', ['tab' => 'guru', 'search' => 'needle']))
            ->assertOk()
            ->assertSee('Guru Dicari')
            ->assertDontSee('Guru Lain')
            ->assertSee('name="tab" value="guru"', false)
            ->assertSee('name="search"', false);
    }

    private function createJurusan(): Jurusan
    {
        return Jurusan::query()->create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
    }
}
