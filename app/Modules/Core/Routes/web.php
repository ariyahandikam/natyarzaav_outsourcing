<?php

use App\Modules\Core\Controllers\AccidentCaseController;
use App\Modules\Core\Controllers\AnnouncementController;
use App\Modules\Core\Controllers\AuditLogController;
use App\Modules\Core\Controllers\BpjsController;
use App\Modules\Core\Controllers\CategoryController;
use App\Modules\Core\Controllers\DashboardController;
use App\Modules\Core\Controllers\DriverController;
use App\Modules\Core\Controllers\EquipmentController;
use App\Modules\Core\Controllers\HelpdeskController;
use App\Modules\Core\Controllers\LeaveRequestController;
use App\Modules\Core\Controllers\NotificationController;
use App\Modules\Core\Controllers\ProfileController;
use App\Modules\Core\Controllers\RegistrationController;
use App\Modules\Core\Controllers\RoleController;
use App\Modules\Core\Controllers\SettingController;
use App\Modules\Core\Controllers\TrainingController;
use App\Modules\Core\Controllers\UserController;
use App\Modules\Core\Controllers\WarningController;
use Illuminate\Support\Facades\Route;

// Pendaftaran mandiri publik (tanpa password di registration_requests)
Route::middleware(['web', 'guest'])->group(function () {
    Route::get('/pendaftaran', [RegistrationController::class, 'createPublic'])->name('register.public');
    Route::post('/pendaftaran', [RegistrationController::class, 'storePublic'])
        ->middleware('throttle:10,1')
        ->name('register.public.store');
});

// Area terautentikasi + akun aktif
Route::middleware(['web', 'auth', 'active.user'])->group(function () {
    // Halaman ganti password tetap bisa diakses saat must_change_password = true
    Route::get('/pengaturan-password', [ProfileController::class, 'editPassword'])->name('password.change');
    Route::put('/pengaturan-password', [ProfileController::class, 'updatePassword'])->name('password.change.update');
    Route::post('/pengaturan-password/tetap-pakai', [ProfileController::class, 'keepTemporaryPassword'])->name('password.change.keep');

    // Area utama setelah password sementara diganti
    Route::middleware(['password.changed'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
        Route::post('/profil/foto', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
        Route::get('/users/{user}/photo', [ProfileController::class, 'streamPhoto'])->name('users.photo');

        // Manajemen Sopir
        Route::middleware('permission:drivers.manage')->prefix('sopir')->name('drivers.')->group(function () {
            Route::get('/', [DriverController::class, 'index'])->name('index');
            Route::get('/tambah', [DriverController::class, 'create'])->name('create');
            Route::post('/', [DriverController::class, 'store'])->name('store');
            Route::get('/{driver}', [DriverController::class, 'show'])->name('show');
            Route::get('/{driver}/edit', [DriverController::class, 'edit'])->name('edit');
            Route::put('/{driver}', [DriverController::class, 'update'])->name('update');
        });

        // Manajemen Pengguna
        Route::prefix('pengguna')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->middleware('permission:users.view')->name('index');
            Route::get('/tambah', [UserController::class, 'create'])->middleware('permission:users.create')->name('create');
            Route::post('/', [UserController::class, 'store'])->middleware('permission:users.create')->name('store');
            Route::get('/{user}', [UserController::class, 'show'])->middleware('permission:users.view')->name('show');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.update')->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('update');
            Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus'])->middleware('permission:users.toggle-status')->name('toggle-status');
            Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->middleware('permission:users.reset-password')->name('reset-password');
        });

        // Kategori Pengguna
        Route::middleware('permission:categories.manage')->prefix('kategori-pengguna')->name('categories.')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('index');
            Route::post('/', [CategoryController::class, 'store'])->name('store');
            Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        });

        // Antrean Pendaftaran Mandiri
        Route::prefix('pendaftaran-antrean')->name('registrations.')->group(function () {
            Route::get('/', [RegistrationController::class, 'index'])->middleware('permission:registrations.view')->name('index');
            Route::get('/{registration}', [RegistrationController::class, 'show'])->middleware('permission:registrations.view')->name('show');
            Route::get('/dokumen/{document}', [RegistrationController::class, 'streamDocument'])->middleware('permission:registrations.view-documents')->name('documents.show');
            Route::patch('/dokumen/{document}/verify', [RegistrationController::class, 'verifyDocument'])->middleware('permission:registrations.approve')->name('documents.verify');
            Route::post('/{registration}/approve', [RegistrationController::class, 'approve'])->middleware('permission:registrations.approve')->name('approve');
            Route::post('/{registration}/reject', [RegistrationController::class, 'reject'])->middleware('permission:registrations.approve')->name('reject');
        });

        // Surat Peringatan (SP 1, SP 2, SP 3)
        Route::get('/surat-peringatan-saya', [WarningController::class, 'mine'])->name('warnings.mine');
        Route::prefix('surat-peringatan')->name('warnings.')->group(function () {
            Route::get('/', [WarningController::class, 'index'])->middleware('permission:warnings.view')->name('index');
            Route::get('/buat', [WarningController::class, 'create'])->middleware('permission:warnings.manage')->name('create');
            Route::post('/', [WarningController::class, 'store'])->middleware('permission:warnings.manage')->name('store');
            Route::get('/{warning}', [WarningController::class, 'show'])->middleware('permission:warnings.view')->name('show');
            Route::get('/{warning}/cetak', [WarningController::class, 'print'])->name('print');
            Route::post('/{warning}/unggah-ttd', [WarningController::class, 'uploadSigned'])->middleware('permission:warnings.manage')->name('upload-signed');
            Route::post('/{warning}/cabut', [WarningController::class, 'revoke'])->middleware('permission:warnings.manage')->name('revoke');
            Route::get('/{warning}/berkas/{type}', [WarningController::class, 'streamDocument'])->whereIn('type', ['evidence', 'signed'])->name('document');
        });

        // BPJS Kesehatan & Ketenagakerjaan (JKK)
        Route::get('/bpjs-saya', [BpjsController::class, 'mine'])->name('bpjs.mine');
        Route::prefix('bpjs-pegawai')->name('bpjs.')->group(function () {
            Route::get('/', [BpjsController::class, 'index'])->middleware('permission:bpjs.view')->name('index');
            Route::get('/export-excel', [BpjsController::class, 'exportCsv'])->middleware('permission:bpjs.view')->name('export');
            Route::get('/{user}/atur', [BpjsController::class, 'edit'])->middleware('permission:bpjs.manage')->name('edit');
            Route::put('/{user}', [BpjsController::class, 'update'])->middleware('permission:bpjs.manage')->name('update');
            Route::get('/{user}/kartu/{type}', [BpjsController::class, 'streamCard'])->whereIn('type', ['health', 'employment'])->name('card');
        });

        // Bimtek & Pembinaan Pegawai
        Route::get('/bimtek-saya', [TrainingController::class, 'mine'])->name('trainings.mine');
        Route::post('/bimtek-saya/absen', [TrainingController::class, 'selfCheckIn'])->name('trainings.self-checkin');

        Route::prefix('bimtek')->name('trainings.')->group(function () {
            Route::get('/', [TrainingController::class, 'index'])->middleware('permission:training.view')->name('index');
            Route::get('/rekap', [TrainingController::class, 'recap'])->middleware('permission:training.view')->name('recap');
            Route::get('/rekap/export-excel', [TrainingController::class, 'exportRecapCsv'])->middleware('permission:training.view')->name('recap.export');
            Route::get('/buat', [TrainingController::class, 'create'])->middleware('permission:training.manage')->name('create');
            Route::post('/', [TrainingController::class, 'store'])->middleware('permission:training.manage')->name('store');
            Route::get('/{training}', [TrainingController::class, 'show'])->middleware('permission:training.view')->name('show');
            Route::get('/{training}/kode-dinamis', [TrainingController::class, 'dynamicCode'])->middleware('permission:training.view')->name('dynamic-code');
            Route::get('/{training}/cetak', [TrainingController::class, 'printAttendance'])->middleware('permission:training.view')->name('print');
            Route::patch('/{training}/status', [TrainingController::class, 'updateStatus'])->middleware('permission:training.manage')->name('update-status');
            Route::post('/{training}/absensi', [TrainingController::class, 'saveAttendance'])->middleware('permission:training.manage')->name('save-attendance');
            Route::post('/{training}/hadir-semua', [TrainingController::class, 'markAllPresent'])->middleware('permission:training.manage')->name('mark-all-present');
            Route::post('/{training}/peserta', [TrainingController::class, 'addParticipants'])->middleware('permission:training.manage')->name('add-participants');
        });

        // Kelengkapan Driver (ID Card, Seragam, KIP, dll.)
        Route::get('/kelengkapan-saya', [EquipmentController::class, 'mine'])->name('equipment.mine');
        Route::prefix('kelengkapan-driver')->name('equipment.')->group(function () {
            Route::get('/', [EquipmentController::class, 'index'])->middleware('permission:equipment.view')->name('index');
            Route::get('/export-excel', [EquipmentController::class, 'exportCsv'])->middleware('permission:equipment.view')->name('export');
            Route::get('/jenis', [EquipmentController::class, 'itemsIndex'])->middleware('permission:equipment.manage')->name('items.index');
            Route::post('/jenis', [EquipmentController::class, 'itemsStore'])->middleware('permission:equipment.manage')->name('items.store');
            Route::put('/jenis/{item}', [EquipmentController::class, 'itemsUpdate'])->middleware('permission:equipment.manage')->name('items.update');
            Route::get('/{user}/atur', [EquipmentController::class, 'edit'])->middleware('permission:equipment.manage')->name('edit');
            Route::put('/{user}', [EquipmentController::class, 'update'])->middleware('permission:equipment.manage')->name('update');
            Route::get('/{user}/cetak', [EquipmentController::class, 'printReceipt'])->name('print');
            Route::get('/{user}/foto/{equipment}', [EquipmentController::class, 'streamPhoto'])->name('photo');
        });

        // Kasuistis (Penanganan Kecelakaan, Biaya Kerusakan & Mekanisme Pembiayaan / Talangan)
        Route::prefix('kasuistis-saya')->name('kasuistis.mine')->group(function () {
            Route::get('/', [AccidentCaseController::class, 'mine']);
            Route::get('/lapor', [AccidentCaseController::class, 'createSelf'])->name('.create');
            Route::post('/', [AccidentCaseController::class, 'storeSelf'])->name('.store');
            Route::get('/{accident}', [AccidentCaseController::class, 'showMine'])->name('.show');
        });

        Route::prefix('kasuistis')->name('kasuistis.')->group(function () {
            Route::get('/', [AccidentCaseController::class, 'index'])->middleware('permission:kasuistis.view')->name('index');
            Route::get('/export-excel', [AccidentCaseController::class, 'exportCsv'])->middleware('permission:kasuistis.view')->name('export');
            Route::get('/buat', [AccidentCaseController::class, 'create'])->middleware('permission:kasuistis.manage')->name('create');
            Route::post('/', [AccidentCaseController::class, 'store'])->middleware('permission:kasuistis.manage')->name('store');
            Route::get('/{accident}', [AccidentCaseController::class, 'show'])->middleware('permission:kasuistis.view')->name('show');
            Route::put('/{accident}/penanganan', [AccidentCaseController::class, 'updateHandling'])->middleware('permission:kasuistis.manage')->name('handling.update');
            Route::post('/{accident}/biaya', [AccidentCaseController::class, 'storeCostItem'])->middleware('permission:kasuistis.manage')->name('costs.store');
            Route::delete('/{accident}/biaya/{costItem}', [AccidentCaseController::class, 'destroyCostItem'])->middleware('permission:kasuistis.manage')->name('costs.destroy');
            Route::put('/{accident}/pembiayaan', [AccidentCaseController::class, 'updateFinancing'])->middleware('permission:kasuistis.manage')->name('financing.update');
            Route::post('/{accident}/cicilan', [AccidentCaseController::class, 'storeRepayment'])->middleware('permission:kasuistis.manage')->name('repayments.store');
            Route::delete('/{accident}/cicilan/{repayment}', [AccidentCaseController::class, 'destroyRepayment'])->middleware('permission:kasuistis.manage')->name('repayments.destroy');
            Route::get('/{accident}/cetak', [AccidentCaseController::class, 'printReport'])->name('print');
            Route::get('/{accident}/lampiran/{type}/{itemId?}', [AccidentCaseController::class, 'streamAttachment'])
                ->whereIn('type', ['evidence', 'cost', 'repayment'])
                ->name('attachment');
        });

        // Helpdesk Driver (Pelaporan Permasalahan & Kendala Operasional Driver)
        Route::prefix('helpdesk-saya')->name('helpdesk.mine')->group(function () {
            Route::get('/', [HelpdeskController::class, 'mine']);
            Route::get('/buat', [HelpdeskController::class, 'createSelf'])->name('.create');
            Route::post('/', [HelpdeskController::class, 'storeSelf'])->name('.store');
            Route::get('/{ticket}', [HelpdeskController::class, 'showMine'])->name('.show');
            Route::post('/{ticket}/balas', [HelpdeskController::class, 'replyDriver'])->name('.reply');
        });

        Route::prefix('helpdesk-driver')->name('helpdesk.')->group(function () {
            Route::get('/', [HelpdeskController::class, 'index'])->middleware('permission:helpdesk.view')->name('index');
            Route::get('/export-excel', [HelpdeskController::class, 'exportCsv'])->middleware('permission:helpdesk.view')->name('export');
            Route::get('/buat', [HelpdeskController::class, 'create'])->middleware('permission:helpdesk.manage')->name('create');
            Route::post('/', [HelpdeskController::class, 'store'])->middleware('permission:helpdesk.manage')->name('store');
            Route::get('/{ticket}', [HelpdeskController::class, 'show'])->middleware('permission:helpdesk.view')->name('show');
            Route::put('/{ticket}/status', [HelpdeskController::class, 'updateStatus'])->middleware('permission:helpdesk.manage')->name('status.update');
            Route::post('/{ticket}/balas', [HelpdeskController::class, 'replyAdmin'])->middleware('permission:helpdesk.manage')->name('reply');
            Route::get('/{ticket}/lampiran/{type}/{replyId?}', [HelpdeskController::class, 'streamAttachment'])
                ->whereIn('type', ['ticket', 'reply'])
                ->name('attachment');
        });

        // Berita & Acara (Pengumuman & Kegiatan — Driver Feed)
        Route::prefix('berita')->name('announcements.')->group(function () {
            Route::get('/', [AnnouncementController::class, 'feed'])->name('feed');
            Route::get('/{announcement}', [AnnouncementController::class, 'show'])->whereNumber('announcement')->name('show');
            Route::get('/{announcement}/gambar', [AnnouncementController::class, 'streamImage'])->whereNumber('announcement')->name('image');
            Route::get('/{announcement}/lampiran', [AnnouncementController::class, 'streamAttachment'])->whereNumber('announcement')->name('attachment');
        });

        // Berita & Acara (Kelola Admin & Super Admin)
        Route::prefix('berita-acara')->name('announcements.admin.')->group(function () {
            Route::get('/', [AnnouncementController::class, 'index'])->middleware('permission:announcements.view')->name('index');
            Route::get('/buat', [AnnouncementController::class, 'create'])->middleware('permission:announcements.manage')->name('create');
            Route::post('/', [AnnouncementController::class, 'store'])->middleware('permission:announcements.manage')->name('store');
            Route::get('/{announcement}/edit', [AnnouncementController::class, 'edit'])->middleware('permission:announcements.manage')->name('edit');
            Route::put('/{announcement}', [AnnouncementController::class, 'update'])->middleware('permission:announcements.manage')->name('update');
            Route::patch('/{announcement}/pin', [AnnouncementController::class, 'togglePin'])->middleware('permission:announcements.manage')->name('pin');
            Route::delete('/{announcement}', [AnnouncementController::class, 'destroy'])->middleware('permission:announcements.manage')->name('destroy');
        });

        // Perizinan & Cuti (Izin, Sakit, Cuti — Driver)
        Route::prefix('izin-cuti')->name('leaves.mine')->group(function () {
            Route::get('/', [LeaveRequestController::class, 'mine']);
            Route::get('/ajukan', [LeaveRequestController::class, 'createSelf'])->name('.create');
            Route::post('/', [LeaveRequestController::class, 'storeSelf'])->name('.store');
            Route::get('/{leave}', [LeaveRequestController::class, 'showMine'])->whereNumber('leave')->name('.show');
            Route::post('/{leave}/batal', [LeaveRequestController::class, 'cancelSelf'])->whereNumber('leave')->name('.cancel');
        });

        // Perizinan & Cuti (Kelola Admin, Super Admin & Pimpinan)
        Route::prefix('perizinan-cuti')->name('leaves.admin.')->group(function () {
            Route::get('/', [LeaveRequestController::class, 'index'])->middleware('permission:leaves.view')->name('index');
            Route::get('/export-excel', [LeaveRequestController::class, 'exportExcel'])->middleware('permission:leaves.view')->name('export');
            Route::get('/buat', [LeaveRequestController::class, 'create'])->middleware('permission:leaves.manage')->name('create');
            Route::post('/', [LeaveRequestController::class, 'store'])->middleware('permission:leaves.manage')->name('store');
            Route::get('/{leave}', [LeaveRequestController::class, 'show'])->whereNumber('leave')->middleware('permission:leaves.view')->name('show');
            Route::post('/{leave}/setujui', [LeaveRequestController::class, 'approve'])->whereNumber('leave')->middleware('permission:leaves.manage')->name('approve');
            Route::post('/{leave}/tolak', [LeaveRequestController::class, 'reject'])->whereNumber('leave')->middleware('permission:leaves.manage')->name('reject');
            Route::post('/{leave}/batalkan', [LeaveRequestController::class, 'revoke'])->whereNumber('leave')->middleware('permission:leaves.manage')->name('revoke');
            Route::get('/{leave}/lampiran', [LeaveRequestController::class, 'streamAttachment'])->whereNumber('leave')->name('attachment');
        });

        // Notifikasi Driver & Registrasi Token Push FCM
        Route::prefix('notifikasi')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::get('/{notification}/buka', [NotificationController::class, 'open'])->whereNumber('notification')->name('open');
            Route::post('/baca-semua', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::post('/device-token', [NotificationController::class, 'registerDeviceToken'])->name('device-token.store');
        });

        // Manajemen Role
        Route::middleware('permission:roles.manage')->prefix('role')->name('roles.')->group(function () {
            Route::get('/', [RoleController::class, 'index'])->name('index');
            Route::put('/{role}', [RoleController::class, 'update'])->name('update');
        });

        // Pengaturan Sistem
        Route::middleware('permission:settings.manage')->prefix('pengaturan')->name('settings.')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');
            Route::put('/', [SettingController::class, 'update'])->name('update');
        });

        // Audit Log
        Route::middleware('permission:audit.view')->get('/audit-log', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
