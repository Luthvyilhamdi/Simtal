<?php

use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HistoryJabatanController;
use App\Http\Controllers\HistoryKaryawanController;
use App\Http\Controllers\HistoryAssessmentController;
use App\Http\Controllers\HistoryAssessmentAllController;
use App\Http\Controllers\HistoryAssessmentKompetensiController;
use App\Http\Controllers\RiwayatPendidikanController;
use App\Http\Controllers\RiwayatPendidikanAllController;
use App\Http\Controllers\ToeflController;
use App\Http\Controllers\ToeflAllController;
use App\Http\Controllers\ImportAssessmentController;
use App\Http\Controllers\ImportHistoryJabatanController;
use App\Http\Controllers\PgsPjsController;
use App\Http\Controllers\HistoryPejabatController;
use App\Http\Controllers\HistoryPenilaianKalibrasiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\SuratPentingController;
use App\Http\Controllers\MasterJabatanController;
use App\Http\Controllers\MasterDirektoratController;
use App\Http\Controllers\MasterKompartemenController;
use App\Http\Controllers\MasterDepartemenController;
use App\Http\Controllers\MasterJobGradeController;
use App\Http\Controllers\MasterPersonGradeController;
use App\Http\Controllers\MasterKodeStrukturController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\TalentPoolController;
use App\Http\Controllers\SuksesorController;
use App\Http\Controllers\PenilaianKaryawanController;
use App\Http\Controllers\KalibrasiKaryawanController;
use App\Http\Controllers\UsulanPromosiController;
use App\Http\Controllers\ReminderPjsController;
use App\Http\Controllers\ReminderPromosiController;
use App\Http\Controllers\UsulanMutasiController;
use App\Http\Controllers\JobFamilyController;
use App\Http\Controllers\JobProfileController;
use App\Http\Controllers\KompetensiTeknisController;
use App\Http\Controllers\KompetensiTeknisImportController;
use App\Http\Controllers\StrukturOrganisasiController;
use App\Http\Controllers\StrukturOrganisasiVersiController;
use App\Http\Controllers\ExportBuilderController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/kebijakan-privasi', function () {
    return view('kebijakan-privasi');
})->name('kebijakan-privasi');

Route::middleware('auth')->group(function () {

    // Halaman "belum ada akses" — landing admin yang belum diberi menu apa pun.
    Route::get('/no-access', fn () => view('no-access'))->name('no-access');

    // ===== PROFILE (semua role) =====
    Route::get('/profile',           [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',         [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password',[ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile',        [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ===== DASHBOARD (redirect user → struktur organisasi) =====
    Route::get('/dashboard', function () {
        /** @var User $user */
        $user = Auth::user();
        if ($user->isUser()) {
            return redirect()->route('struktur-organisasi.index');
        }
        return app(DashboardController::class)->index();
    })->middleware('verified')->name('dashboard');

    // Daftar di balik angka kecil pada kartu KPI dashboard (dibuka sebagai
    // modal saat lencananya diklik). Role 'user' tidak pernah sampai ke
    // dashboard, jadi penjagaannya cukup ikut 'verified' seperti di atas.
    Route::get('/dashboard/rincian', [DashboardController::class, 'rincian'])
        ->middleware('verified')->name('dashboard.rincian');

    // ===== STRUKTUR ORGANISASI (semua role bisa akses) =====
    Route::prefix('struktur-organisasi')->name('struktur-organisasi.')->group(function () {
        Route::get('/',       [StrukturOrganisasiController::class, 'index'])->name('index');
        Route::get('/export', [StrukturOrganisasiController::class, 'export'])->name('export');

        Route::middleware('not_user_role')->group(function () {
            Route::get('/template-jobs',    [StrukturOrganisasiController::class, 'templateJobs'])->name('template-jobs');
            Route::post('/import-jobs',      [StrukturOrganisasiController::class, 'importJobs'])->name('import-jobs');
            Route::post('/',               [StrukturOrganisasiController::class, 'store'])->name('store');
            Route::post('/salin-periode',   [StrukturOrganisasiController::class, 'salinPeriode'])->name('salin-periode');
            Route::delete('/hapus-periode',  [StrukturOrganisasiController::class, 'hapusPeriode'])->name('hapus-periode');
            Route::post('/rename-group',    [StrukturOrganisasiController::class, 'renameGroup'])->name('rename-group');
            Route::delete('/delete-group',  [StrukturOrganisasiController::class, 'deleteGroup'])->name('delete-group');
            Route::patch('/{so}',          [StrukturOrganisasiController::class, 'update'])->name('update');
            Route::put('/{so}',            [StrukturOrganisasiController::class, 'update'])->name('update.put');
            Route::delete('/{so}',         [StrukturOrganisasiController::class, 'destroy'])->name('destroy');
            Route::patch('/{so}/posisi',   [StrukturOrganisasiController::class, 'editPosisi'])->name('editPosisi');
        });
    });

    Route::get('karyawan',              [KaryawanController::class, 'index'])->name('karyawan.index');
    Route::get('karyawan/{karyawan}',   [KaryawanController::class, 'show'])->name('karyawan.show')->whereNumber('karyawan');
    Route::get('api/karyawan/{id}/profile', [StrukturOrganisasiController::class, 'getKaryawanProfile'])->name('api.karyawan.profile');

    // ===== NOTIFIKASI (semua role) =====
    Route::prefix('notifikasi')->name('notifikasi.')->group(function () {
        Route::get('/',                   [NotifikasiController::class, 'index'])->name('index');
        Route::get('/fetch',              [NotifikasiController::class, 'fetch'])->name('fetch');
        Route::post('/read-all',          [NotifikasiController::class, 'readAll'])->name('readAll');
        Route::post('/{notifikasi}/read', [NotifikasiController::class, 'read'])->name('read');
        Route::delete('/{notifikasi}',    [NotifikasiController::class, 'destroy'])->name('destroy');
    });

    // Keluar dari mode "masuk sebagai" - harus di grup auth.
    Route::post('/impersonate/leave', [ImpersonationController::class, 'leave'])->name('impersonate.leave');

    // ===== SEMUA ROUTE BERIKUT: HANYA ADMIN & SUPER ADMIN =====
    Route::middleware('not_user_role')->group(function () {

        // Karyawan
        Route::get('karyawan/export',            [KaryawanController::class, 'export'])->name('karyawan.export');
        Route::post('karyawan/import',           [KaryawanController::class, 'import'])->name('karyawan.import.store');
        Route::get('karyawan/template-download', [KaryawanController::class, 'downloadTemplate'])->name('karyawan.template');
        Route::post('karyawan/import-tmt',         [KaryawanController::class, 'importTmt'])->name('karyawan.import-tmt.store');
        Route::get('karyawan/import-tmt/template', [KaryawanController::class, 'templateTmt'])->name('karyawan.import-tmt.template');
        // Tambah/ubah/hapus tetap tertutup untuk role 'user'.
        Route::resource('karyawan', KaryawanController::class)->except(['index', 'show']);

        // History Jabatan
        Route::prefix('karyawan/{karyawan}/history-jabatan')->name('history_jabatan.')->group(function () {
            Route::get('/',                    [HistoryJabatanController::class, 'index'])->name('index');
            Route::get('/create',              [HistoryJabatanController::class, 'create'])->name('create');
            Route::post('/',                   [HistoryJabatanController::class, 'store'])->name('store');
            Route::get('/{historyJabatan}/edit', [HistoryJabatanController::class, 'edit'])->name('edit');
            Route::put('/{historyJabatan}',    [HistoryJabatanController::class, 'update'])->name('update');
            Route::delete('/{historyJabatan}', [HistoryJabatanController::class, 'destroy'])->name('destroy');
        });

        // History Karyawan
        Route::prefix('history-karyawan')->name('history_karyawan.')->group(function () {
            Route::get('/',       [HistoryKaryawanController::class, 'index'])->name('index');
            Route::get('/export', [HistoryKaryawanController::class, 'export'])->name('export');
            Route::middleware('super_admin')->group(function () {
                Route::post('/import',         [ImportHistoryJabatanController::class, 'import'])->name('import.store');
                Route::get('/import/template', [ImportHistoryJabatanController::class, 'downloadTemplate'])->name('import.template');
            });
            Route::get('/{karyawan}', [HistoryKaryawanController::class, 'show'])->name('show');
        });

        // History Assessment per Karyawan
        Route::prefix('karyawan/{karyawan}/history-assessment')->name('history_assessment.')->group(function () {
            Route::get('/',                       [HistoryAssessmentController::class, 'index'])->name('index');
            Route::get('/create',                 [HistoryAssessmentController::class, 'create'])->name('create');
            Route::post('/',                      [HistoryAssessmentController::class, 'store'])->name('store');
            Route::get('/{historyAssessment}/edit',[HistoryAssessmentController::class, 'edit'])->name('edit');
            Route::put('/{historyAssessment}',    [HistoryAssessmentController::class, 'update'])->name('update');
            Route::delete('/{historyAssessment}', [HistoryAssessmentController::class, 'destroy'])->name('destroy');
        });

        // Assessment Kompetensi per Karyawan
        Route::prefix('karyawan/{karyawan}/assessment-kompetensi')->name('assessment_kompetensi.')->group(function () {
            Route::get('/create',          [HistoryAssessmentKompetensiController::class, 'create'])->name('create');
            Route::post('/',               [HistoryAssessmentKompetensiController::class, 'store'])->name('store');
            Route::get('/{kompetensi}/edit',[HistoryAssessmentKompetensiController::class, 'edit'])->name('edit');
            Route::put('/{kompetensi}',    [HistoryAssessmentKompetensiController::class, 'update'])->name('update');
            Route::delete('/{kompetensi}', [HistoryAssessmentKompetensiController::class, 'destroy'])->name('destroy');
        });

        // Riwayat Pendidikan per Karyawan
        Route::prefix('karyawan/{karyawan}/riwayat-pendidikan')->name('riwayat_pendidikan.')->group(function () {
            Route::get('/',                        [RiwayatPendidikanController::class, 'index'])->name('index');
            Route::post('/',                       [RiwayatPendidikanController::class, 'store'])->name('store');
            Route::put('/{riwayatPendidikan}',     [RiwayatPendidikanController::class, 'update'])->name('update');
            Route::delete('/{riwayatPendidikan}',  [RiwayatPendidikanController::class, 'destroy'])->name('destroy');
        });

        // History Pendidikan GLOBAL (semua karyawan) — khusus Super Admin
        Route::prefix('riwayat-pendidikan')->name('riwayat_pendidikan_all.')->group(function () {
            Route::get('/',                       [RiwayatPendidikanAllController::class, 'index'])->name('index');
            Route::get('/export',                 [RiwayatPendidikanAllController::class, 'export'])->name('export');
            Route::post('/import',                [RiwayatPendidikanAllController::class, 'import'])->name('import.store');
            Route::get('/import/template',        [RiwayatPendidikanAllController::class, 'downloadTemplate'])->name('import.template');
            Route::delete('/{riwayatPendidikan}', [RiwayatPendidikanAllController::class, 'destroy'])->name('destroy');
        });

        // TOEFL per Karyawan
        Route::prefix('karyawan/{karyawan}/toefl')->name('toefl.')->group(function () {
            Route::get('/',              [ToeflController::class, 'index'])->name('index');
            Route::post('/',             [ToeflController::class, 'store'])->name('store');
            Route::put('/{toefl}',       [ToeflController::class, 'update'])->name('update');
            Route::delete('/{toefl}',    [ToeflController::class, 'destroy'])->name('destroy');
        });

        // TOEFL GLOBAL (semua karyawan)
        Route::prefix('toefl')->name('toefl_all.')->group(function () {
            Route::get('/',                  [ToeflAllController::class, 'index'])->name('index');
            Route::get('/export',            [ToeflAllController::class, 'export'])->name('export');
            Route::post('/import',           [ToeflAllController::class, 'import'])->name('import.store');
            Route::get('/template-download', [ToeflAllController::class, 'downloadTemplate'])->name('template');
        });

        // History Assessment All
        Route::prefix('history-assessment')->name('history_assessment_all.')->group(function () {
            Route::get('/',                           [HistoryAssessmentAllController::class, 'index'])->name('index');
            Route::get('/export',                     [HistoryAssessmentAllController::class, 'export'])->name('export');
            Route::get('/export/kompetensi',          [HistoryAssessmentAllController::class, 'exportKompetensi'])->name('export.kompetensi');
            Route::delete('/{assessment}',            [HistoryAssessmentAllController::class, 'destroy'])->name('destroy');
            Route::get('/import',                     [ImportAssessmentController::class, 'page'])->name('import');
            Route::post('/import',                    [ImportAssessmentController::class, 'import'])->name('import.store');
            Route::get('/import/template',            [ImportAssessmentController::class, 'downloadTemplate'])->name('import.template');
            Route::post('/import/kompetensi',         [ImportAssessmentController::class, 'importKompetensi'])->name('import.store.kompetensi');
            Route::get('/import/template/kompetensi', [ImportAssessmentController::class, 'downloadTemplateKompetensi'])->name('import.template.kompetensi');
        });

        // Assessment Kompetensi All
        Route::delete('/history-assessment/kompetensi/{kompetensi}',
            [HistoryAssessmentAllController::class, 'destroyKompetensi'])
            ->name('assessment_kompetensi_all.destroy');

        // PGS & PJS
        Route::prefix('pgs-pjs')->name('pgs_pjs.')->group(function () {
            Route::get('/',                  [PgsPjsController::class, 'index'])->name('index');
            Route::get('/create',            [PgsPjsController::class, 'create'])->name('create');
            Route::post('/',                 [PgsPjsController::class, 'store'])->name('store');
            Route::get('/export',            [PgsPjsController::class, 'export'])->name('export');
            Route::patch('/{pgsPjs}/akhiri', [PgsPjsController::class, 'akhiri'])->name('akhiri');
            Route::delete('/{pgsPjs}',       [PgsPjsController::class, 'destroy'])->name('destroy');
        });

        // History Pejabat
        Route::prefix('history-pejabat')->name('history_pejabat.')->group(function () {
            Route::get('/',       [HistoryPejabatController::class, 'index'])->name('index');
            Route::get('/export', [HistoryPejabatController::class, 'export'])->name('export');
            Route::delete('/{historyPejabat}', [HistoryPejabatController::class, 'destroy'])->name('destroy');
        });

        // History Penilaian & Kalibrasi
        Route::prefix('history-penilaian-kalibrasi')->name('history_penilaian_kalibrasi.')->group(function () {
            Route::get('/',                 [HistoryPenilaianKalibrasiController::class, 'index'])->name('index');
            Route::get('/export/penilaian', [HistoryPenilaianKalibrasiController::class, 'exportPenilaian'])->name('export.penilaian');
            Route::get('/export/kalibrasi', [HistoryPenilaianKalibrasiController::class, 'exportKalibrasi'])->name('export.kalibrasi');
            Route::delete('/penilaian/{penilaian}', [HistoryPenilaianKalibrasiController::class, 'destroyPenilaian'])->name('penilaian.destroy');
            Route::delete('/kalibrasi/{kalibrasi}', [HistoryPenilaianKalibrasiController::class, 'destroyKalibrasi'])->name('kalibrasi.destroy');

            Route::middleware('super_admin')->group(function () {
                Route::post('/import/penilaian',         [HistoryPenilaianKalibrasiController::class, 'importPenilaian'])->name('import.penilaian');
                Route::get('/import/penilaian/template', [HistoryPenilaianKalibrasiController::class, 'templatePenilaian'])->name('template.penilaian');
                Route::post('/import/kalibrasi',         [HistoryPenilaianKalibrasiController::class, 'importKalibrasi'])->name('import.kalibrasi');
                Route::get('/import/kalibrasi/template', [HistoryPenilaianKalibrasiController::class, 'templateKalibrasi'])->name('template.kalibrasi');
            });
        });

        // Surat Penting
        Route::prefix('surat-penting')->name('surat_penting.')->group(function () {
            Route::get('/',                        [SuratPentingController::class, 'index'])->name('index');
            Route::get('/create',                  [SuratPentingController::class, 'create'])->name('create');
            Route::post('/',                       [SuratPentingController::class, 'store'])->name('store');
            Route::get('/{suratPenting}',          [SuratPentingController::class, 'show'])->name('show');
            Route::get('/{suratPenting}/download', [SuratPentingController::class, 'download'])->name('download');
            Route::delete('/{suratPenting}',       [SuratPentingController::class, 'destroy'])->name('destroy');
        });

        // Talent Pool
        Route::prefix('talent-pool')->name('talent_pool.')->group(function () {
            Route::get('/',                [TalentPoolController::class, 'index'])->name('index');
            Route::get('/create',          [TalentPoolController::class, 'create'])->name('create');
            Route::post('/',               [TalentPoolController::class, 'store'])->name('store');
            Route::put('/{talentPool}',    [TalentPoolController::class, 'update'])->name('update');
            Route::delete('/{talentPool}', [TalentPoolController::class, 'destroy'])->name('destroy');
            Route::get('/export',        [TalentPoolController::class, 'export'])->name('export');
            Route::get('/import',        [TalentPoolController::class, 'importPage'])->name('import');
            Route::post('/import',       [TalentPoolController::class, 'import'])->name('import.store');
            Route::get('/import/template',[TalentPoolController::class, 'downloadTemplate'])->name('import.template');
        });

        // Rencana Suksesi jabatan SVP & VP.
        // '/sinkron' didaftarkan SEBELUM '/{suksesiJabatan}' karena keduanya
        // POST — kalau dibalik, kata "sinkron" akan ditelan sebagai id jabatan.
        Route::prefix('suksesor')->name('suksesor.')->group(function () {
            Route::get('/',                       [SuksesorController::class, 'index'])->name('index');
            Route::post('/sinkron',               [SuksesorController::class, 'sinkron'])->name('sinkron');
            Route::get('/export',                 [SuksesorController::class, 'export'])->name('export');
            Route::get('/kandidat/{karyawan}/profil', [SuksesorController::class, 'profilKandidat'])->name('profil');
            Route::get('/{suksesiJabatan}',       [SuksesorController::class, 'show'])->name('show');
            Route::post('/{suksesiJabatan}',      [SuksesorController::class, 'store'])->name('store');
            Route::put('/kandidat/{suksesor}',    [SuksesorController::class, 'update'])->name('update');
            Route::delete('/kandidat/{suksesor}', [SuksesorController::class, 'destroy'])->name('destroy');
        });

        // Penilaian Karyawan (scopeBindings: {penilaian} wajib milik {karyawan})
        Route::prefix('karyawan/{karyawan}/penilaian')->name('penilaian_karyawan.')->scopeBindings()->group(function () {
            Route::get('/',               [PenilaianKaryawanController::class, 'index'])->name('index');
            Route::get('/create',         [PenilaianKaryawanController::class, 'create'])->name('create');
            Route::post('/',              [PenilaianKaryawanController::class, 'store'])->name('store');
            Route::delete('/{penilaian}', [PenilaianKaryawanController::class, 'destroy'])->name('destroy');
        });

        // Kalibrasi Karyawan (scopeBindings: {kalibrasi} wajib milik {karyawan})
        Route::prefix('karyawan/{karyawan}/kalibrasi')->name('kalibrasi_karyawan.')->scopeBindings()->group(function () {
            Route::get('/',               [KalibrasiKaryawanController::class, 'index'])->name('index');
            Route::get('/create',         [KalibrasiKaryawanController::class, 'create'])->name('create');
            Route::post('/',              [KalibrasiKaryawanController::class, 'store'])->name('store');
            Route::get('/{kalibrasi}/edit', [KalibrasiKaryawanController::class, 'edit'])->name('edit');
            Route::put('/{kalibrasi}',    [KalibrasiKaryawanController::class, 'update'])->name('update');
            Route::delete('/{kalibrasi}', [KalibrasiKaryawanController::class, 'destroy'])->name('destroy');
        });

        // Usulan Promosi
        Route::prefix('usulan-promosi')->name('usulan_promosi.')->group(function () {
            Route::get('/',                        [UsulanPromosiController::class, 'index'])->name('index');
            Route::get('/create',                  [UsulanPromosiController::class, 'create'])->name('create');
            Route::post('/',                       [UsulanPromosiController::class, 'store'])->name('store');
            Route::get('/{usulanPromosi}',         [UsulanPromosiController::class, 'show'])->name('show');
            Route::patch('/{usulanPromosi}/status',[UsulanPromosiController::class, 'updateStatus'])->name('update_status');
            Route::patch('/{usulanPromosi}/terbitkan-sk',  [UsulanPromosiController::class, 'terbitkanSk'])->name('terbitkan_sk');
            Route::delete('/{usulanPromosi}',      [UsulanPromosiController::class, 'destroy'])->name('destroy');
        });
        // Reminder Promosi (read-only) — daftar karyawan yang akan/segera eligible naik grade
        Route::get('reminder-promosi', [ReminderPromosiController::class, 'index'])->name('reminder_promosi.index');

        // Reminder PJS (read-only) — pemegang PJS berjalan & status syarat pengangkatan tetap
        Route::get('reminder-pjs', [ReminderPjsController::class, 'index'])->name('reminder_pjs.index');

        // ===== ORGANIZATION & HC STRATEGY =====
        Route::prefix('organisasi')->name('organisasi.')->group(function () {
            Route::prefix('struktur')->name('struktur.')->group(function () {
                Route::get('/',            [StrukturOrganisasiVersiController::class, 'index'])->name('index');
                Route::get('/create',      [StrukturOrganisasiVersiController::class, 'create'])->name('create');
                Route::post('/',           [StrukturOrganisasiVersiController::class, 'store'])->name('store');
                Route::get('/compare',     [StrukturOrganisasiVersiController::class, 'compare'])->name('compare');
                Route::get('/search',      [StrukturOrganisasiVersiController::class, 'search'])->name('search');
                Route::get('/import',         [StrukturOrganisasiVersiController::class, 'importForm'])->name('import');
                Route::post('/import',        [StrukturOrganisasiVersiController::class, 'importUpload'])->name('import.upload');
                Route::get('/import/preview', [StrukturOrganisasiVersiController::class, 'importPreview'])->name('import.preview');
                Route::post('/import/confirm',[StrukturOrganisasiVersiController::class, 'importConfirm'])->name('import.confirm');
                Route::get('/import-lanjutan',         [StrukturOrganisasiVersiController::class, 'importLanjutanForm'])->name('import-lanjutan');
                Route::post('/import-lanjutan',        [StrukturOrganisasiVersiController::class, 'importLanjutanUpload'])->name('import-lanjutan.upload');
                Route::get('/import-lanjutan/preview', [StrukturOrganisasiVersiController::class, 'importLanjutanPreview'])->name('import-lanjutan.preview');
                Route::post('/import-lanjutan/confirm',[StrukturOrganisasiVersiController::class, 'importLanjutanConfirm'])->name('import-lanjutan.confirm');
                Route::get('/{versi}',     [StrukturOrganisasiVersiController::class, 'show'])->name('show');
                Route::get('/{versi}/tree',[StrukturOrganisasiVersiController::class, 'tree'])->name('tree');
                Route::get('/{versi}/export-excel', [StrukturOrganisasiVersiController::class, 'exportExcel'])->name('export-excel');
                Route::get('/{versi}/export-pdf',   [StrukturOrganisasiVersiController::class, 'exportPdf'])->name('export-pdf');
                Route::get('/{versi}/edit',[StrukturOrganisasiVersiController::class, 'edit'])->name('edit');
                Route::put('/{versi}',     [StrukturOrganisasiVersiController::class, 'update'])->name('update');
                Route::patch('/{versi}/finalize', [StrukturOrganisasiVersiController::class, 'finalize'])->name('finalize');
            });

            Route::prefix('unit')->name('unit.')->group(function () {
                Route::get('/{unit}/timeline', [StrukturOrganisasiVersiController::class, 'unitTimeline'])->name('timeline');
                Route::get('/{unit}/riwayat-overlay', [StrukturOrganisasiVersiController::class, 'unitRiwayatOverlay'])->name('riwayat-overlay');
                Route::get('/{unit}/kompetensi-teknis-overlay', [KompetensiTeknisController::class, 'unitOverlay'])->name('kompetensi-teknis-overlay');
            });

            Route::prefix('job-profile')->name('job-profile.')->group(function () {
                Route::get('/',            [JobProfileController::class, 'index'])->name('index');
                Route::get('/{versi}',     [JobProfileController::class, 'show'])->name('show');
                Route::get('/{versi}/edit',[JobProfileController::class, 'edit'])->name('edit');
                Route::post('/{versi}',    [JobProfileController::class, 'store'])->name('store');
                Route::post('/{versi}/batch', [JobProfileController::class, 'storeBatch'])->name('storeBatch');
                Route::delete('/{jobProfile}', [JobProfileController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('kompetensi-teknis')->name('kompetensi-teknis.')->group(function () {
                Route::get('/', [KompetensiTeknisController::class, 'index'])->name('index');
                Route::get('/{unit}/posisi-overlay', [KompetensiTeknisController::class, 'posisiOverlay'])->name('posisi-overlay');

                // STEP 1 alur import: upload -> parse -> preview mentah.
                Route::prefix('import')->name('import.')->group(function () {
                    Route::get('/',               [KompetensiTeknisImportController::class, 'create'])->name('create');
                    Route::post('/',              [KompetensiTeknisImportController::class, 'store'])->name('store');
                    Route::get('/{token}/preview',[KompetensiTeknisImportController::class, 'preview'])->name('preview');
                    Route::get('/{token}/mapping',[KompetensiTeknisImportController::class, 'mapping'])->name('mapping');
                    Route::post('/{token}/mapping',[KompetensiTeknisImportController::class, 'mappingStore'])->name('mapping.store');
                    Route::get('/{token}/primary',[KompetensiTeknisImportController::class, 'primary'])->name('primary');
                    Route::post('/{token}/primary',[KompetensiTeknisImportController::class, 'primaryStore'])->name('primary.store');
                    Route::get('/{token}/review', [KompetensiTeknisImportController::class, 'review'])->name('review');
                    Route::post('/{token}/review',[KompetensiTeknisImportController::class, 'reviewCommit'])->name('review.commit');
                });
            });

            Route::prefix('job-family')->name('job-family.')->group(function () {
                Route::get('/', [JobFamilyController::class, 'index'])->name('index');
                Route::post('/', [JobFamilyController::class, 'store'])->name('store');
            });
        });

        Route::get('api/usulan-promosi/karyawan',  [UsulanPromosiController::class, 'getKaryawanData'])->name('usulan_promosi.karyawan_data');
        Route::get('api/usulan-promosi/assessments',[UsulanPromosiController::class, 'getAssessments'])->name('usulan_promosi.assessments');
        Route::get('api/karyawan/{karyawan_id}/talent-kpi-preview',[UsulanPromosiController::class, 'getTalentKpiPreview'])->name('usulan_promosi.talent_kpi_preview');

        Route::prefix('usulan-mutasi')->name('usulan_mutasi.')->group(function () {
            Route::get('/',                             [UsulanMutasiController::class, 'index'])->name('index');
            Route::get('/create',                       [UsulanMutasiController::class, 'create'])->name('create');
            Route::post('/',                            [UsulanMutasiController::class, 'store'])->name('store');
            Route::patch('/{usulanMutasi}/terbitkan-sk',[UsulanMutasiController::class, 'terbitkanSk'])->name('terbitkan_sk');
            Route::delete('/{usulanMutasi}',            [UsulanMutasiController::class, 'destroy'])->name('destroy');
        });
        // API AJAX
        Route::get('api/karyawan/{id}/detail',  [StrukturOrganisasiController::class, 'getKaryawanData'])->name('api.karyawan.detail');

        // FAQ
        Route::get('/faq', fn() => view('faq'))->name('faq');

        // Laporan
        Route::get('/laporan/bulanan', [LaporanController::class, 'bulanan'])->name('laporan.bulanan');

        // Export Builder (export Excel/PDF custom kolom)
        Route::prefix('export-builder')->name('export_builder.')->group(function () {
            Route::get('/',         [ExportBuilderController::class, 'index'])->name('index');
            Route::post('/preview', [ExportBuilderController::class, 'preview'])->name('preview');
            Route::post('/',        [ExportBuilderController::class, 'export'])->name('export');
        });

        // ===== SUPER ADMIN ONLY =====
        Route::middleware('super_admin')->group(function () {

            Route::prefix('activity-log')->name('activity_log.')->group(function () {
                Route::get('/',    [ActivityLogController::class, 'index'])->name('index');
                Route::delete('/', [ActivityLogController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('backup')->name('backup.')->group(function () {
                Route::get('/',                [BackupController::class, 'index'])->name('index');
                Route::post('/',               [BackupController::class, 'store'])->name('store');
                Route::get('/{file}/download', [BackupController::class, 'download'])->name('download');
                Route::delete('/{file}',       [BackupController::class, 'destroy'])->name('destroy');
            });

            Route::prefix('akun')->name('akun.')->group(function () {
                Route::get('/',          [AkunController::class, 'index'])->name('index');
                Route::post('/',         [AkunController::class, 'store'])->name('store');
                Route::put('/{akun}',    [AkunController::class, 'update'])->name('update');
                Route::delete('/{akun}', [AkunController::class, 'destroy'])->name('destroy');
                Route::post('/{akun}/impersonate', [ImpersonationController::class, 'start'])->name('impersonate');
            });

            Route::prefix('master')->name('master.')->group(function () {
                Route::get('jabatan',               [MasterJabatanController::class, 'index'])->name('jabatan.index');
                Route::post('jabatan',              [MasterJabatanController::class, 'store'])->name('jabatan.store');
                Route::put('jabatan/{id}',          [MasterJabatanController::class, 'update'])->name('jabatan.update');
                Route::delete('jabatan/{id}',       [MasterJabatanController::class, 'destroy'])->name('jabatan.destroy');
                Route::get('direktorat',            [MasterDirektoratController::class, 'index'])->name('direktorat.index');
                Route::post('direktorat',           [MasterDirektoratController::class, 'store'])->name('direktorat.store');
                Route::put('direktorat/{id}',       [MasterDirektoratController::class, 'update'])->name('direktorat.update');
                Route::delete('direktorat/{id}',    [MasterDirektoratController::class, 'destroy'])->name('direktorat.destroy');
                Route::get('kompartemen',           [MasterKompartemenController::class, 'index'])->name('kompartemen.index');
                Route::post('kompartemen',          [MasterKompartemenController::class, 'store'])->name('kompartemen.store');
                Route::put('kompartemen/{id}',      [MasterKompartemenController::class, 'update'])->name('kompartemen.update');
                Route::delete('kompartemen/{id}',   [MasterKompartemenController::class, 'destroy'])->name('kompartemen.destroy');
                Route::get('departemen',            [MasterDepartemenController::class, 'index'])->name('departemen.index');
                Route::post('departemen',           [MasterDepartemenController::class, 'store'])->name('departemen.store');
                Route::put('departemen/{id}',       [MasterDepartemenController::class, 'update'])->name('departemen.update');
                Route::delete('departemen/{id}',    [MasterDepartemenController::class, 'destroy'])->name('departemen.destroy');
                Route::get('job-grade',             [MasterJobGradeController::class, 'index'])->name('job-grade.index');
                Route::post('job-grade',            [MasterJobGradeController::class, 'store'])->name('job-grade.store');
                Route::put('job-grade/{id}',        [MasterJobGradeController::class, 'update'])->name('job-grade.update');
                Route::delete('job-grade/{id}',     [MasterJobGradeController::class, 'destroy'])->name('job-grade.destroy');
                Route::get('person-grade',          [MasterPersonGradeController::class, 'index'])->name('person-grade.index');
                Route::post('person-grade',         [MasterPersonGradeController::class, 'store'])->name('person-grade.store');
                Route::put('person-grade/{id}',     [MasterPersonGradeController::class, 'update'])->name('person-grade.update');
                Route::delete('person-grade/{id}',  [MasterPersonGradeController::class, 'destroy'])->name('person-grade.destroy');
                Route::get('kode-struktur',         [MasterKodeStrukturController::class, 'index'])->name('kode-struktur.index');
                Route::post('kode-struktur',        [MasterKodeStrukturController::class, 'store'])->name('kode-struktur.store');
                Route::put('kode-struktur/{id}',    [MasterKodeStrukturController::class, 'update'])->name('kode-struktur.update');
                Route::delete('kode-struktur/{id}', [MasterKodeStrukturController::class, 'destroy'])->name('kode-struktur.destroy');
            });
        });
    });
});

require __DIR__.'/auth.php';