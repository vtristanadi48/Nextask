<?php

use App\Http\Controllers\AccountSettingsController;
use App\Http\Controllers\AdminAdministrasiController;
use App\Http\Controllers\AdminAkademikController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminJadwalPelajaranController;
use App\Http\Controllers\AdminMasterDataController;
use App\Http\Controllers\AdminPusatBantuanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BantuanTokenPesanController;
use App\Http\Controllers\ChatGrupController;
use App\Http\Controllers\CredentialActivationController;
use App\Http\Controllers\DashboardNotificationController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GuruDashboardController;
use App\Http\Controllers\GuruKontenMengajarController;
use App\Http\Controllers\PusatBantuanController;
use App\Http\Controllers\SiswaDashboardController;
use App\Http\Controllers\SiswaJadwalController;
use App\Http\Controllers\SiswaPembelajaranController;
use App\Http\Controllers\SiswaUjianController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.post');

    Route::get('/lupa-password', [ForgotPasswordController::class, 'showRequestForm'])
        ->name('password.request');
    Route::post('/lupa-password/kirim-otp', [ForgotPasswordController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/lupa-password/verifikasi-otp', [ForgotPasswordController::class, 'showOtpForm'])
        ->name('password.otp');
    Route::post('/lupa-password/verifikasi-otp', [ForgotPasswordController::class, 'verifyOtp'])
        ->middleware('throttle:6,1')
        ->name('password.otp.verify');
    Route::get('/lupa-password/reset', [ForgotPasswordController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/lupa-password/reset', [ForgotPasswordController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'force.credentials.change'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/akun/aktivasi-kredensial', [CredentialActivationController::class, 'update'])
        ->name('account.credentials.update');
    Route::post('/dashboard/notifications/read', [DashboardNotificationController::class, 'markAllRead'])
        ->name('dashboard.notifications.read');
    Route::get('/pengaturan-akun', [AccountSettingsController::class, 'index'])->name('account.settings');
    Route::patch('/pengaturan-akun/foto', [AccountSettingsController::class, 'updateProfilePhoto'])
        ->name('account.settings.photo');
    Route::patch('/pengaturan-akun/profil', [AccountSettingsController::class, 'updateProfile'])
        ->name('account.settings.profile');
    Route::patch('/pengaturan-akun/password', [AccountSettingsController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('account.settings.password');
    Route::get('/bantuan-pesan/{bantuanTokenPesan}/lampiran', [BantuanTokenPesanController::class, 'download'])
        ->whereNumber('bantuanTokenPesan')
        ->name('bantuan-pesan.lampiran');
    Route::get('/pusat-bantuan/token/{bantuanToken}/pesan', [PusatBantuanController::class, 'messages'])
        ->whereNumber('bantuanToken')
        ->name('pusat-bantuan.token.messages');
    Route::post('/pusat-bantuan/token/{bantuanToken}/pesan', [PusatBantuanController::class, 'storeMessage'])
        ->whereNumber('bantuanToken')
        ->name('pusat-bantuan.token.messages.store');

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
            Route::get('/pusat-bantuan', [AdminPusatBantuanController::class, 'index'])->name('pusat-bantuan');
            Route::post('/pusat-bantuan/faq', [AdminPusatBantuanController::class, 'storeFaq'])->name('pusat-bantuan.faq.store');
            Route::put('/pusat-bantuan/faq/{faq}', [AdminPusatBantuanController::class, 'updateFaq'])
                ->whereNumber('faq')
                ->name('pusat-bantuan.faq.update');
            Route::patch('/pusat-bantuan/faq/{faq}/status', [AdminPusatBantuanController::class, 'toggleFaq'])
                ->whereNumber('faq')
                ->name('pusat-bantuan.faq.toggle');
            Route::delete('/pusat-bantuan/faq/{faq}', [AdminPusatBantuanController::class, 'destroyFaq'])
                ->whereNumber('faq')
                ->name('pusat-bantuan.faq.destroy');
            Route::post('/pusat-bantuan/token/{bantuanToken}/selesai', [AdminPusatBantuanController::class, 'closeToken'])
                ->whereNumber('bantuanToken')
                ->name('pusat-bantuan.token.close');
            Route::get('/administrasi/kelas/{kelas}', [AdminAdministrasiController::class, 'showClass'])
                ->whereNumber('kelas')
                ->name('administrasi.kelas.show');
            Route::get('/administrasi', [AdminAdministrasiController::class, 'index'])->name('administrasi');
            Route::get('/akademik', [AdminAkademikController::class, 'index'])->name('akademik');
            Route::post('/akademik/jadwal/pengaturan', [AdminJadwalPelajaranController::class, 'storeSettings'])
                ->name('akademik.jadwal.settings');
            Route::put('/akademik/jadwal', [AdminJadwalPelajaranController::class, 'store'])
                ->name('akademik.jadwal.store');
            Route::post('/akademik/jadwal/reset', [AdminJadwalPelajaranController::class, 'reset'])
                ->name('akademik.jadwal.reset');
            Route::get('/akademik/jadwal/{kelas}/cetak', [AdminJadwalPelajaranController::class, 'print'])
                ->whereNumber('kelas')
                ->name('akademik.jadwal.print');
            Route::post('/akademik/tahun-akademik', [AdminAkademikController::class, 'store'])
                ->name('akademik.store');
            Route::post('/akademik/semester/{semester}/aktifkan', [AdminAkademikController::class, 'activateSemester'])
                ->whereNumber('semester')
                ->name('akademik.semester.activate');
            Route::patch('/akademik/semester/{semester}/tanggal', [AdminAkademikController::class, 'updateSemesterDates'])
                ->whereNumber('semester')
                ->name('akademik.semester.dates');
            Route::delete('/akademik/tahun-akademik/{tahunAkademik}', [AdminAkademikController::class, 'destroy'])
                ->whereNumber('tahunAkademik')
                ->name('akademik.destroy');
            Route::post('/administrasi/{kelas}/siswa', [AdminAdministrasiController::class, 'assignSiswa'])
                ->name('administrasi.siswa.assign');
            Route::delete('/administrasi/{kelas}/siswa/{siswaProfile}', [AdminAdministrasiController::class, 'removeSiswa'])
                ->name('administrasi.siswa.remove');
            Route::post('/administrasi/{kelas}/mapel', [AdminAdministrasiController::class, 'syncMapelGuru'])
                ->name('administrasi.mapel.sync');
            Route::get('/master-data/nama-berikutnya', [AdminMasterDataController::class, 'previewClassName'])
                ->name('master-data.next-name');
            Route::get('/master-data', [AdminMasterDataController::class, 'index'])->name('master-data');
            Route::post('/master-data/{tab}', [AdminMasterDataController::class, 'store'])
                ->whereIn('tab', ['guru', 'siswa', 'kelas', 'jurusan', 'mapel'])
                ->name('master-data.store');
            Route::put('/master-data/{tab}/{id}', [AdminMasterDataController::class, 'update'])
                ->whereIn('tab', ['guru', 'siswa', 'kelas', 'jurusan', 'mapel'])
                ->whereNumber('id')
                ->name('master-data.update');
            Route::delete('/master-data/{tab}/{id}', [AdminMasterDataController::class, 'destroy'])
                ->whereIn('tab', ['guru', 'siswa', 'kelas', 'jurusan', 'mapel'])
                ->whereNumber('id')
                ->name('master-data.destroy');
        });

    Route::prefix('guru')
        ->name('guru.')
        ->middleware('role:guru')
        ->group(function () {
            Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
            Route::get('/pusat-bantuan', [PusatBantuanController::class, 'index'])->name('pusat-bantuan');
            Route::post('/pusat-bantuan/token', [PusatBantuanController::class, 'storeToken'])
                ->name('pusat-bantuan.token.store');
            Route::get('/konten-mengajar', [GuruKontenMengajarController::class, 'index'])
                ->name('konten-mengajar');

            Route::prefix('konten-mengajar')
                ->name('konten-mengajar.')
                ->controller(GuruKontenMengajarController::class)
                ->group(function () {
                    Route::post('/materi', 'storeMateri')->name('materi.store');
                    Route::put('/materi/{materiAjar}', 'updateMateri')->whereNumber('materiAjar')->name('materi.update');
                    Route::delete('/materi/{materiAjar}', 'destroyMateri')->whereNumber('materiAjar')->name('materi.destroy');

                    Route::post('/tugas/{jenis}', 'storeTugas')
                        ->whereIn('jenis', ['individu', 'kelompok'])
                        ->name('tugas.store');
                    Route::get('/tugas/{tugasPelajaran}', 'showTugas')
                        ->whereNumber('tugasPelajaran')
                        ->name('tugas.show');
                    Route::put('/tugas/{tugasPelajaran}', 'updateTugas')
                        ->whereNumber('tugasPelajaran')
                        ->name('tugas.update');
                    Route::delete('/tugas/{tugasPelajaran}', 'destroyTugas')
                        ->whereNumber('tugasPelajaran')
                        ->name('tugas.destroy');

                    Route::get('/evaluasi/buat', 'createEvaluasi')->name('evaluasi.create');
                    Route::post('/evaluasi/{kategori}', 'storeEvaluasi')
                        ->whereIn('kategori', ['ujian'])
                        ->name('evaluasi.store');
                    Route::get('/evaluasi/{evaluasi}/edit', 'editEvaluasi')
                        ->whereNumber('evaluasi')
                        ->name('evaluasi.edit');
                    Route::put('/evaluasi/{evaluasi}', 'updateEvaluasi')
                        ->whereNumber('evaluasi')
                        ->name('evaluasi.update');
                    Route::delete('/evaluasi/{evaluasi}', 'destroyEvaluasi')
                        ->whereNumber('evaluasi')
                        ->name('evaluasi.destroy');
                    Route::patch('/evaluasi/{evaluasi}/hasil/{hasilEvaluasi}/koreksi', 'gradeEvaluasiAttempt')
                        ->whereNumber('evaluasi')
                        ->whereNumber('hasilEvaluasi')
                        ->name('evaluasi.koreksi');
                    Route::post('/evaluasi/{evaluasi}/soal', 'storeSoal')
                        ->whereNumber('evaluasi')
                        ->name('soal.store');
                    Route::delete('/evaluasi/{evaluasi}/soal/{soalEvaluasi}', 'destroySoal')
                        ->whereNumber('evaluasi')
                        ->whereNumber('soalEvaluasi')
                        ->name('soal.destroy');

                    Route::patch('/pengumpulan/{pengumpulanTugas}/nilai', 'gradeSubmission')
                        ->whereNumber('pengumpulanTugas')
                        ->name('pengumpulan.grade');
                    Route::patch('/pengumpulan/{pengumpulanTugas}/revisi', 'requestRevision')
                        ->whereNumber('pengumpulanTugas')
                        ->name('pengumpulan.revision');
                });
        });

    Route::prefix('siswa')
        ->name('siswa.')
        ->middleware('role:siswa')
        ->group(function () {
            Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');
            Route::get('/pusat-bantuan', [PusatBantuanController::class, 'index'])->name('pusat-bantuan');
            Route::post('/pusat-bantuan/token', [PusatBantuanController::class, 'storeToken'])
                ->name('pusat-bantuan.token.store');
            Route::get('/pembelajaran', [SiswaPembelajaranController::class, 'index'])->name('pembelajaran');
            Route::get('/pembelajaran/materi/{materiAjar}/unduh', [SiswaPembelajaranController::class, 'downloadMaterial'])
                ->whereNumber('materiAjar')
                ->name('pembelajaran.materi.download');
            Route::get('/pembelajaran/tugas/{tugasPelajaran}/lampiran', [SiswaPembelajaranController::class, 'downloadTaskAttachment'])
                ->whereNumber('tugasPelajaran')
                ->name('pembelajaran.tugas.attachment');
            Route::put('/pembelajaran/tugas/{tugasPelajaran}/pin', [SiswaPembelajaranController::class, 'pinTask'])
                ->whereNumber('tugasPelajaran')
                ->name('pembelajaran.tugas.pin.store');
            Route::delete('/pembelajaran/tugas/{tugasPelajaran}/pin', [SiswaPembelajaranController::class, 'unpinTask'])
                ->whereNumber('tugasPelajaran')
                ->name('pembelajaran.tugas.pin.destroy');
            Route::post('/pembelajaran/tugas/{tugasPelajaran}/pengumpulan', [SiswaPembelajaranController::class, 'submitTask'])
                ->whereNumber('tugasPelajaran')
                ->name('pembelajaran.tugas.submit');
            Route::get('/pembelajaran/ujian/{evaluasi}/kerjakan', [SiswaUjianController::class, 'show'])
                ->whereNumber('evaluasi')
                ->name('ujian.kerjakan');
            Route::patch('/pembelajaran/ujian/{evaluasi}/jawaban', [SiswaUjianController::class, 'autosave'])
                ->whereNumber('evaluasi')
                ->name('ujian.autosave');
            Route::post('/pembelajaran/ujian/{evaluasi}/pindah-tab', [SiswaUjianController::class, 'tabSwitch'])
                ->whereNumber('evaluasi')
                ->name('ujian.tab-switch');
            Route::post('/pembelajaran/ujian/{evaluasi}/kumpulkan', [SiswaUjianController::class, 'submit'])
                ->whereNumber('evaluasi')
                ->name('ujian.submit');
            Route::get('/pembelajaran/ujian/{evaluasi}/hasil', [SiswaUjianController::class, 'result'])
                ->whereNumber('evaluasi')
                ->name('ujian.hasil');
            Route::get('/jadwal', [SiswaJadwalController::class, 'index'])->name('jadwal');
            Route::get('/jadwal/cetak', [SiswaJadwalController::class, 'print'])->name('jadwal.print');
        });

    Route::prefix('chat')
        ->name('chat.')
        ->middleware('role:admin,guru,siswa')
        ->group(function () {
            Route::get('/', [ChatGrupController::class, 'index'])->name('index');
            Route::post('/pribadi', [ChatGrupController::class, 'storePribadi'])->name('pribadi.store');
            Route::post('/grup', [ChatGrupController::class, 'store'])->name('grup.store');

            Route::get('/grup/{grup}/pesan', [ChatGrupController::class, 'pesans'])
                ->whereNumber('grup')
                ->name('grup.pesans');
            Route::post('/grup/{grup}/pesan', [ChatGrupController::class, 'storePesan'])
                ->whereNumber('grup')
                ->name('grup.pesan.store');
            Route::delete('/grup/{grup}/sembunyikan', [ChatGrupController::class, 'hide'])
                ->whereNumber('grup')
                ->name('grup.hide');

            Route::post('/grup/{grup}/checklist', [ChatGrupController::class, 'storeChecklist'])
                ->whereNumber('grup')
                ->name('checklist.store');
            Route::patch('/checklist/{checklist}/toggle', [ChatGrupController::class, 'toggleChecklist'])
                ->whereNumber('checklist')
                ->name('checklist.toggle');
            Route::delete('/checklist/{checklist}', [ChatGrupController::class, 'destroyChecklist'])
                ->whereNumber('checklist')
                ->name('checklist.destroy');
        });
});
