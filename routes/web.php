<?php

use App\Enums\UserRole;
use App\Http\Controllers\Api\GateScanController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ClassroomManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FailoverAttendanceController;
use App\Http\Controllers\GateDisplayController;
use App\Http\Controllers\GateKioskController;
use App\Http\Controllers\GateManagementController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\StudentImportController;
use App\Http\Controllers\StudentManagementController;
use App\Http\Controllers\StudentPromotionController;
use App\Http\Controllers\StudentQrCardController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\StudentPhotoController;
use App\Http\Controllers\GateComboController;
use App\Http\Controllers\AcademicPeriodController;
use App\Http\Controllers\AttendanceRecapController;
use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\UnrecordedReportController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// display combo pake kode
// Kiosk combo display pakai kode akses per gerbang (tanpa login user)
Route::match(['get', 'post'], '/kiosk/gerbang/{gate:code}/combo', [GateComboController::class, 'combo'])
    ->middleware('throttle:20,1')
    ->name('gates.combo.kiosk');

// Kiosk combo display saat scan
Route::post('/kiosk/gerbang/{gate:code}/scan', [GateComboController::class, 'scan'])
    ->middleware('throttle:120,1')
    ->name('gates.combo.scan');
    
// Kiosk combo display saat sync db lokal ke server
Route::post('/kiosk/gerbang/{gate:code}/scan/sync', [GateComboController::class, 'scanSync'])
    ->middleware('throttle:30,1')
    ->name('gates.combo.scan.sync');



Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // ganti pwd
    Route::get('/ganti-password', [AccountPasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ganti-password', [AccountPasswordController::class, 'update'])->name('password.update');

    Route::get('/', function (Request $request) {
        $user = $request->user();

        return match ($user?->role) {
            UserRole::OperatorGerbang => redirect()->route('kiosk.index'),
            UserRole::Admin, UserRole::Kepsek => redirect()->route('dashboard.index'),
            default => redirect()->route('failover.index'),
        };
    })->name('home');

    Route::middleware('role:superadmin,admin,kepsek')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
        Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
    });

    Route::middleware('role:superadmin,admin,operator_gerbang')->group(function () {
        Route::get('/kios', [GateKioskController::class, 'index'])->name('kiosk.index');
        Route::get('/display/{gate:code}', [GateDisplayController::class, 'show'])->name('display.show');

        Route::post('/api/scan', [GateScanController::class, 'scan'])->name('api.scan');
        Route::post('/api/scan/sync', [GateScanController::class, 'sync'])->name('api.scan.sync');
        Route::get('/gerbang-display/{gate:code}', [GateComboController::class, 'show'])->name('gates.combo.show');
    });

    Route::middleware('role:superadmin,admin,kepsek,wali_kelas')->group(function () {
        Route::get('/presensi-kelas', [FailoverAttendanceController::class, 'index'])->name('failover.index');
        Route::post('/presensi-kelas', [FailoverAttendanceController::class, 'store'])->name('failover.store');
        Route::delete('/presensi-kelas/{attendance}', [FailoverAttendanceController::class, 'destroy'])->name('failover.destroy');
        // rekap semester
        Route::get('/rekap-semester', [AttendanceRecapController::class, 'semester'])
        ->name('recaps.semester');
        Route::get('/rekap-semester/export', [AttendanceRecapController::class, 'exportSemesterCsv'])
            ->name('recaps.semester.export');
        // rekap bulanan
        Route::get('/rekap-bulanan', [AttendanceRecapController::class, 'monthly'])
            ->name('recaps.monthly');
        Route::get('/rekap-bulanan/export', [AttendanceRecapController::class, 'exportMonthlyCsv'])
            ->name('recaps.monthly.export');
        
            // route laporan yg blm lengkap presensinya
        Route::get('/laporan/belum-tercatat', [UnrecordedReportController::class, 'index'])
        ->name('recaps.unrecorded');
        Route::get('/laporan/belum-tercatat/export', [UnrecordedReportController::class, 'export'])
            ->name('recaps.unrecorded.export');
    });

    Route::middleware('role:superadmin,admin,wali_kelas')->group(function () {
        Route::get('/kenaikan-kelas', [StudentPromotionController::class, 'index'])->name('promotions.index');
        Route::post('/kenaikan-kelas/manual/pull', [StudentPromotionController::class, 'pullManual'])->name('promotions.manual.pull');
        Route::delete('/kenaikan-kelas/items/{item}', [StudentPromotionController::class, 'removeDraftItem'])->name('promotions.items.destroy');//hapus draft
        Route::delete('/kenaikan-kelas/{batch}', [StudentPromotionController::class, 'destroy'])->name('promotions.destroy');//hapus siswa dari draft kenaikan kelas 
        Route::post('/kenaikan-kelas/{batch}/finalize', [StudentPromotionController::class, 'finalize'])->name('promotions.finalize');
        
        // route buat foto siswa bisa admin bisa walas
        Route::get('/foto-siswa', [StudentPhotoController::class, 'index'])->name('student-photos.index');
        Route::post('/foto-siswa/{student}', [StudentPhotoController::class, 'store'])->name('student-photos.store');
        Route::delete('/foto-siswa/{student}', [StudentPhotoController::class, 'destroy'])->name('student-photos.destroy');
    });

    Route::middleware('role:superadmin,admin')->group(function () {
        Route::post('/kenaikan-kelas/auto', [StudentPromotionController::class, 'storeAutoGrade'])->name('promotions.auto.store');
        Route::post('/kenaikan-kelas/random', [StudentPromotionController::class, 'storeRandomCohort'])->name('promotions.random.store');
        Route::post('/kenaikan-kelas/{batch}/rollback', [StudentPromotionController::class, 'rollback'])->name('promotions.rollback');

        Route::get('/jenjang', [SchoolSettingController::class, 'edit'])->name('settings.level.edit');
        Route::put('/jenjang', [SchoolSettingController::class, 'update'])->name('settings.level.update');

        Route::get('/pengguna', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/pengguna/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('/pengguna/{user}/toggle', [UserManagementController::class, 'toggle'])->name('users.toggle');

        Route::get('/kelas', [ClassroomManagementController::class, 'index'])->name('classrooms.index');
        Route::post('/kelas', [ClassroomManagementController::class, 'store'])->name('classrooms.store');
        Route::put('/kelas/{classroom}', [ClassroomManagementController::class, 'update'])->name('classrooms.update');
        Route::patch('/kelas/{classroom}/toggle', [ClassroomManagementController::class, 'toggle'])->name('classrooms.toggle');

        Route::get('/siswa', [StudentManagementController::class, 'index'])->name('students.index');
        Route::post('/siswa', [StudentManagementController::class, 'store'])->name('students.store');
        Route::put('/siswa/{student}', [StudentManagementController::class, 'update'])->name('students.update');
        Route::patch('/siswa/{student}/status', [StudentManagementController::class, 'updateStatus'])->name('students.status');
        Route::get('/siswa/template', [StudentImportController::class, 'downloadTemplate'])->name('students.import.template');
        Route::post('/siswa/import', [StudentImportController::class, 'import'])->name('students.import');

        Route::get('/kartu-qr', [StudentQrCardController::class, 'index'])->name('qr-cards.index');
        Route::get('/kartu-qr/cetak', [StudentQrCardController::class, 'print'])->name('qr-cards.print');
        Route::post('/kartu-qr/{student}/regenerate', [StudentQrCardController::class, 'regenerate'])->name('qr-cards.regenerate');

        Route::get('/gerbang', [GateManagementController::class, 'index'])->name('gates.index');
        Route::post('/gerbang', [GateManagementController::class, 'store'])->name('gates.store');
        Route::put('/gerbang/{gate}', [GateManagementController::class, 'update'])->name('gates.update');
        Route::patch('/gerbang/{gate}/toggle', [GateManagementController::class, 'toggle'])->name('gates.toggle');

        // thn ajaran dan semester
        Route::get('/periode-akademik', [AcademicPeriodController::class, 'index'])->name('academic-periods.index');
        Route::post('/periode-akademik/tahun-ajaran', [AcademicPeriodController::class, 'storeYear'])->name('academic-periods.years.store');
        Route::patch('/periode-akademik/tahun-ajaran/{academicYear}/aktifkan', [AcademicPeriodController::class, 'activateYear'])->name('academic-periods.years.activate');
        Route::post('/periode-akademik/semester', [AcademicPeriodController::class, 'storeSemester'])->name('academic-periods.semesters.store');
        Route::patch('/periode-akademik/semester/{semester}/aktifkan', [AcademicPeriodController::class, 'activateSemester'])->name('academic-periods.semesters.activate');
        Route::patch('/periode-akademik/semester/{semester}/toggle-lock', [AcademicPeriodController::class, 'toggleLock'])->name('academic-periods.semesters.toggle-lock');
    });
});
