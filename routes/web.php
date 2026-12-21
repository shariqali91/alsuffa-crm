<?php

use App\Http\Controllers as C;
use Illuminate\Support\Facades\Route;

// ── Public site. The CRM opens on the sign-in page; signed-in users go straight to their dashboard.
Route::get('/', [C\AuthController::class, 'showLogin']);
Route::get('/privacy', [C\PublicController::class, 'privacy']);
Route::get('/enroll/student', [C\EnrollController::class, 'studentForm']);
Route::post('/enroll/student', [C\EnrollController::class, 'student']);
Route::get('/enroll/teacher', [C\EnrollController::class, 'teacherForm']);
Route::redirect('/teach', '/enroll/teacher'); // short link to share on WhatsApp and social media
Route::redirect('/apply', '/enroll/teacher');
Route::post('/enroll/teacher', [C\EnrollController::class, 'teacher']);
Route::get('/r/{token}', [C\PdfController::class, 'shared']); // signed parent report link (no sign-in)
Route::get('/files/{id}', [C\PdfController::class, 'file']); // logo is public; other files check access inside

// ── Sign in
Route::get('/login', [C\AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [C\AuthController::class, 'login']);
Route::post('/logout', [C\AuthController::class, 'logout']);
Route::get('/logout', fn () => redirect('/login'));
Route::get('/auth/google', [C\AuthController::class, 'google']);
Route::get('/auth/google/callback', [C\AuthController::class, 'googleCallback']);
Route::post('/locale', [C\ProfileController::class, 'locale']);

// ── Payments and scheduled jobs called by other systems
Route::match(['get', 'post'], '/payments/jazzcash/return', [C\PaymentController::class, 'jazzcashReturn']);
Route::get('/cron/daily', [C\CronController::class, 'daily']);
Route::get('/cron/reminders', [C\CronController::class, 'reminders']);

// ── One-time installer (protected by INSTALL_KEY)
Route::match(['get', 'post'], '/install', [C\InstallController::class, 'run']);

Route::middleware('auth')->group(function () {
    Route::get('/pending', [C\AuthController::class, 'pending']);

    Route::middleware('active')->group(function () {
        Route::get('/dashboard', [C\DashboardController::class, 'index']);
        Route::get('/board', [C\BoardController::class, 'index']);

        // Accounts the office issues (sign-in details shown once)
        Route::get('/people/new', [C\AccountController::class, 'create']);
        Route::post('/people', [C\AccountController::class, 'store']);
        Route::get('/people/issued', [C\AccountController::class, 'show']);
        Route::post('/people/{id}/reset-password', [C\AccountController::class, 'resetPassword']);

        // Classes
        Route::get('/classes', [C\ClassController::class, 'index']);
        Route::get('/classes/new', [C\ClassController::class, 'create']);
        Route::post('/classes', [C\ClassController::class, 'store']);
        Route::post('/classes/bulk-cancel', [C\ClassController::class, 'bulkCancel']);
        Route::get('/classes/{id}', [C\ClassController::class, 'show']);
        Route::get('/classes/{id}/join', [C\ClassController::class, 'join']);
        Route::post('/classes/{id}/reschedule', [C\ClassController::class, 'reschedule']);
        Route::post('/classes/{id}/cancel', [C\ClassController::class, 'cancel']);
        Route::post('/classes/{id}/makeup', [C\ClassController::class, 'makeup']);
        Route::post('/classes/{id}/attendance', [C\ClassController::class, 'attendance']);
        Route::post('/classes/{id}/report', [C\ClassController::class, 'report']);
        Route::post('/classes/{id}/sync', [C\ClassController::class, 'sync']);
        Route::post('/classes/{id}/meet-link', [C\ClassController::class, 'meetLink']);
        Route::get('/consent', [C\ClassController::class, 'consentPage']);
        Route::post('/consent', [C\ClassController::class, 'consent']);

        // People
        Route::get('/students', [C\StudentController::class, 'index']);
        Route::get('/students/{id}', [C\StudentController::class, 'show']);
        Route::post('/students/{id}', [C\StudentController::class, 'update']);
        Route::post('/students/{id}/status', [C\StudentController::class, 'status']);
        Route::post('/enrollments', [C\StudentController::class, 'enroll']);
        Route::post('/enrollments/{id}', [C\StudentController::class, 'updateEnrollment']);
        Route::get('/teachers', [C\TeacherController::class, 'index']);
        Route::get('/teachers/{id}', [C\TeacherController::class, 'show']);
        Route::post('/teachers/{id}', [C\TeacherController::class, 'update']);
        Route::get('/applications', [C\ApplicationController::class, 'index']);
        Route::post('/applications/approve', [C\ApplicationController::class, 'approve']);
        Route::post('/applications/reject', [C\ApplicationController::class, 'reject']);
        Route::post('/applications/bulk', [C\ApplicationController::class, 'bulk']);
        Route::get('/trials', [C\TrialController::class, 'index']);
        Route::post('/trials/schedule', [C\TrialController::class, 'schedule']);
        Route::post('/trials/assess', [C\TrialController::class, 'assess']);
        Route::post('/trials/decide', [C\TrialController::class, 'decide']);
        Route::get('/my-trials', [C\TrialController::class, 'mine']);

        // Teaching records
        Route::get('/attendance', [C\AttendanceController::class, 'index']);
        Route::get('/progress', [C\ProgressController::class, 'index']);
        Route::get('/reports/monthly', [C\MonthlyReportController::class, 'index']);
        Route::post('/reports/monthly/approve', [C\MonthlyReportController::class, 'approve']);
        Route::post('/reports/monthly/withdraw', [C\MonthlyReportController::class, 'withdraw']);
        Route::post('/progress/whatsapp', [C\ProgressController::class, 'whatsapp']);
        Route::get('/audits', [C\AuditController::class, 'index']);
        Route::get('/audits/{id}', [C\AuditController::class, 'show']);
        Route::post('/audits/{id}', [C\AuditController::class, 'save']);
        Route::post('/audits/{id}/notify', [C\AuditController::class, 'notifyTeacher']);

        // Courses and money
        Route::get('/courses', [C\CourseController::class, 'index']);
        Route::post('/courses', [C\CourseController::class, 'save']);
        Route::post('/fee-plans', [C\CourseController::class, 'savePlan']);
        Route::get('/invoices', [C\InvoiceController::class, 'index']);
        Route::get('/invoices/new', [C\InvoiceController::class, 'create']);
        Route::post('/invoices', [C\InvoiceController::class, 'store']);
        Route::post('/invoices/generate', [C\InvoiceController::class, 'generate']);
        Route::post('/invoices/reminders', [C\InvoiceController::class, 'reminders']);
        Route::get('/invoices/{id}', [C\InvoiceController::class, 'show']);
        Route::post('/invoices/{id}', [C\InvoiceController::class, 'update']);
        Route::post('/invoices/{id}/payment', [C\InvoiceController::class, 'manualPayment']);
        Route::post('/invoices/{id}/proof', [C\InvoiceController::class, 'proof']);
        Route::post('/invoices/{id}/jazzcash', [C\PaymentController::class, 'jazzcashStart']);
        Route::get('/payments', [C\PaymentController::class, 'index']);
        Route::post('/payments', [C\PaymentController::class, 'record']);
        Route::post('/advances/{id}/refund', [C\PaymentController::class, 'refundAdvance']);
        Route::get('/pdf/advance/{id}', [C\PdfController::class, 'advance']);
        Route::post('/payments/{id}/verify', [C\PaymentController::class, 'verify']);
        Route::post('/payments/{id}/refund', [C\PaymentController::class, 'refund']);
        Route::get('/payroll', [C\PayrollController::class, 'index']);
        Route::post('/payroll/run', [C\PayrollController::class, 'run']);
        Route::post('/payroll/{id}/paid', [C\PayrollController::class, 'markPaid']);
        Route::get('/finance', [C\FinanceController::class, 'index']);

        // Communication
        Route::get('/announcements', [C\CommsController::class, 'announcements']);
        Route::post('/announcements', [C\CommsController::class, 'announce']);
        Route::get('/messages', [C\CommsController::class, 'messages']);
        Route::post('/messages', [C\CommsController::class, 'send']);
        Route::get('/notifications', [C\CommsController::class, 'notifications']);
        Route::get('/notifications/{id}', [C\CommsController::class, 'openNotification']);
        Route::post('/notifications/read', [C\CommsController::class, 'readAll']);

        // System
        Route::get('/activity', [C\SettingsController::class, 'activity']);
        Route::get('/settings', [C\SettingsController::class, 'index']);
        Route::post('/settings/{section}', [C\SettingsController::class, 'save'])->whereIn('section', ['academy', 'billing', 'consent', 'templates', 'google-account', 'google-test', 'google-disconnect', 'meet-links']);
        Route::get('/settings/google/connect', [C\SettingsController::class, 'googleConnect']);
        Route::get('/settings/google/callback', [C\SettingsController::class, 'googleCallback']);
        Route::get('/profile', [C\ProfileController::class, 'index']);
        Route::post('/profile', [C\ProfileController::class, 'update']);
        Route::post('/profile/password', [C\ProfileController::class, 'password']);

        // Files, exports and PDFs
        Route::get('/export/{type}', [C\ExportController::class, 'csv'])->whereIn('type', ['students', 'teachers', 'classes', 'attendance', 'invoices', 'payments', 'payroll', 'finance', 'audits']);
        Route::get('/pdf/invoice/{id}', [C\PdfController::class, 'invoice']);
        Route::get('/pdf/receipt/{id}', [C\PdfController::class, 'receipt']);
        Route::get('/pdf/progress', [C\PdfController::class, 'progress']);
        Route::get('/pdf/attendance', [C\PdfController::class, 'attendance']);
    });
});
