<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AttendanceExceptionController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockApprovalController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Redirection root page ke login
Route::get('/', function () {
    return redirect()->route('login');
});

// Middleware auth dan active untuk semua modul
Route::middleware(['auth', 'active'])->group(function () {
    
    // 1. Dashboard (Aksesible untuk semua role terautentikasi)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Modul Admin (Role: admin)
    Route::middleware(['role:admin'])->group(function () {
        // Manajemen Pengguna
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/users/{user}/recovery-code', [UserController::class, 'issueRecoveryCode'])->name('users.recovery-code')->middleware('throttle:10,1');
        Route::put('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        
        // Pengaturan Gaji
        Route::get('/payroll/settings', [PayrollController::class, 'settings'])->name('payroll.settings');
        Route::post('/payroll/settings', [PayrollController::class, 'updateSettings'])->name('payroll.settings.update');
        Route::get('/admin/employees', [KaryawanController::class, 'index'])->name('admin.employees');
        Route::get('/admin/master-produk', [StockController::class, 'master'])->name('admin.master-products');
        Route::post('/admin/master-produk', [StockController::class, 'storeItem'])->name('admin.master-products.store');
        Route::put('/admin/master-produk/{item}', [StockController::class, 'updateItem'])->name('admin.master-products.update');
        Route::delete('/admin/master-produk/{item}', [StockController::class, 'destroyItem'])->name('admin.master-products.destroy');
        Route::get('/admin/reports', [ReportController::class, 'index'])->name('admin.reports');
        Route::get('/admin/reports/attendance/pdf', [ReportController::class, 'downloadAttendancePdf'])->name('admin.reports.attendance.pdf');
        Route::get('/admin/reports/payroll/excel', [ReportController::class, 'exportPayrollExcel'])->name('admin.reports.payroll.excel');
        Route::get('/admin/reports/stock/excel', [ReportController::class, 'exportStockExcel'])->name('admin.reports.stock.excel');
    });

    // 3. Modul HR / Keuangan dan Penggajian (Role: hr)
    Route::middleware(['role:hr'])->group(function () {
        // Data Karyawan
        Route::get('/employees', [KaryawanController::class, 'index'])->name('employees.index');
        Route::post('/employees', [KaryawanController::class, 'store'])->name('employees.store');
        Route::put('/employees/{employee}', [KaryawanController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [KaryawanController::class, 'destroy'])->name('employees.destroy');

        // Kehadiran / Absensi
        Route::get('/attendance', [AbsensiController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/ketidakhadiran', [AttendanceExceptionController::class, 'index'])->name('attendance.exceptions.index');
        Route::post('/attendance/ketidakhadiran', [AttendanceExceptionController::class, 'store'])->name('attendance.exceptions.store');
        Route::put('/attendance/ketidakhadiran/aturan', [AttendanceExceptionController::class, 'updateRules'])->name('attendance.exceptions.rules');
        Route::get('/attendance/ketidakhadiran/{ketidakhadiran}', [AttendanceExceptionController::class, 'show'])->name('attendance.exceptions.show');
        Route::get('/attendance/ketidakhadiran/{ketidakhadiran}/bukti', [AttendanceExceptionController::class, 'proof'])->name('attendance.exceptions.proof');
        Route::post('/attendance/ketidakhadiran/{ketidakhadiran}/verifikasi', [AttendanceExceptionController::class, 'review'])->name('attendance.exceptions.review');
        Route::post('/attendance/check-in', [AbsensiController::class, 'checkIn'])->name('attendance.check-in');
        Route::put('/attendance/{attendance}/check-out', [AbsensiController::class, 'checkOut'])->name('attendance.check-out');
        Route::delete('/attendance/{attendance}', [AbsensiController::class, 'destroy'])->name('attendance.destroy');

        // Komponen Gaji & Slip
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/calculate', [PayrollController::class, 'calculatePeriod'])->name('payroll.calculate');
        Route::get('/payroll/{payroll}', [PayrollController::class, 'show'])->whereNumber('payroll')->name('payroll.show');
        Route::put('/payroll/{payroll}/finalize', [PayrollController::class, 'finalize'])->whereNumber('payroll')->name('payroll.finalize');
        Route::get('/payroll/{payroll}/pdf', [PayrollController::class, 'downloadPdf'])->whereNumber('payroll')->name('payroll.pdf');

        // Laporan HR (Unduh PDF/Excel)
        Route::get('/reports/attendance/pdf', [ReportController::class, 'downloadAttendancePdf'])->name('reports.attendance.pdf');
        Route::get('/reports/payroll/excel', [ReportController::class, 'exportPayrollExcel'])->name('reports.payroll.excel');
    });

    // 4. Modul Gudang / Stock (Role: warehouse)
    Route::middleware(['role:warehouse'])->group(function () {

        Route::post('/stock/adjustments', [StockController::class, 'adjust'])->name('stock.adjustments.store');

        // Transaksi Barang Masuk
        Route::get('/stock/incoming', [StockController::class, 'incoming'])->name('stock.incoming');
        Route::post('/stock/incoming', [StockController::class, 'storeIncoming'])->name('stock.incoming.store');

        // Transaksi Barang Keluar
        Route::get('/stock/outgoing', [StockController::class, 'outgoing'])->name('stock.outgoing');
        Route::post('/stock/outgoing', [StockController::class, 'storeOutgoing'])->name('stock.outgoing.store');

        // Notifikasi Stok Kritis
        Route::get('/stock/notifications', [StockController::class, 'notifications'])->name('stock.notifications');
        Route::put('/stock/notifications/{notification}/read', [StockController::class, 'markAsRead'])->name('stock.notifications.read');
        Route::post('/stock/notifications/read-all', [StockController::class, 'readAllNotifications'])->name('stock.notifications.read-all');

    });

    Route::middleware(['role:warehouse,warehouse_head,leadership'])->group(function () {
        Route::get('/stock/available', [StockController::class, 'index'])->name('stock.available');
        Route::get('/stock/approvals', [StockApprovalController::class, 'index'])->name('stock.approvals.index');
        Route::get('/stock/approvals/harian/pdf', [StockApprovalController::class, 'dailyPdf'])->name('stock.approvals.daily-pdf');
        Route::get('/stock/approvals/{pengajuan}', [StockApprovalController::class, 'show'])->name('stock.approvals.show');
        Route::get('/stock/approvals/{pengajuan}/foto/{jenis}', [StockApprovalController::class, 'photo'])
            ->whereIn('jenis', ['bukti', 'kepala', 'pimpinan', 'serah-terima'])->name('stock.approvals.photo');
        Route::get('/stock/approvals/{pengajuan}/pdf/{jenis}', [StockApprovalController::class, 'pdf'])
            ->whereIn('jenis', ['pemeriksaan', 'pengesahan'])->name('stock.approvals.pdf');

        Route::get('/stock/weekly-report', [StockController::class, 'weeklyReport'])->name('stock.weekly-report');
        Route::get('/stock/report/excel', [StockController::class, 'exportStockReportExcel'])->name('stock.report.excel');
        Route::get('/stock/report/pdf', [StockController::class, 'exportStockReportPdf'])->name('stock.report.pdf');
    });

    Route::post('/stock/approvals/{pengajuan}/serah-terima', [StockApprovalController::class, 'handover'])
        ->middleware('role:warehouse')->name('stock.approvals.handover');
    Route::post('/stock/approvals/{pengajuan}/decision', [StockApprovalController::class, 'decide'])
        ->middleware('role:warehouse_head,leadership')->name('stock.approvals.decide');

    // 5. Laporan HR/Keuangan
    Route::get('/reports', [ReportController::class, 'index'])
        ->middleware(['role:hr'])
        ->name('reports.index');
    Route::get('/reports/stock/excel', [ReportController::class, 'exportStockExcel'])
        ->middleware(['role:hr,warehouse'])
        ->name('reports.stock.excel');

    // Profile standard breeze routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
