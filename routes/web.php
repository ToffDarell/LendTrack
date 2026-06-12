<?php

declare(strict_types=1);

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanDocumentController;
use App\Http\Controllers\LoanPaymentController;
use App\Http\Controllers\LoanTypeController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberDocumentController;
use App\Http\Controllers\OverdueLoanController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::match(['get', 'post'], '/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/loans/compute-preview', [LoanController::class, 'computePreview'])->name('loans.compute-preview');
    Route::resource('loans', LoanController::class);
    Route::get('/loans/{loan}/print', [LoanController::class, 'printReport'])->name('loans.print');

    Route::post('/loans/{loan}/send-reminder', [OverdueLoanController::class, 'sendReminder'])->name('loans.send-reminder');
    Route::post('/loans/{loan}/apply-penalty', [OverdueLoanController::class, 'applyPenalty'])->name('loans.apply-penalty');
    Route::post('/loans/{loan}/mark-delinquent', [OverdueLoanController::class, 'markDelinquent'])->name('loans.mark-delinquent');
    Route::post('/loans/{loan}/restructure', [OverdueLoanController::class, 'restructureLoan'])->name('loans.restructure');
    Route::get('/loans/{loan}/demand-letter', [OverdueLoanController::class, 'sendDemandLetter'])->name('loans.demand-letter');
    Route::post('/loans/{loan}/write-off', [OverdueLoanController::class, 'writeOff'])->name('loans.write-off');
    Route::post('/loans/{loan}/send-sms', [OverdueLoanController::class, 'sendSmsReminder'])->name('loans.send-sms');

    Route::resource('members', MemberController::class);

    Route::post('/members/{member}/documents', [MemberDocumentController::class, 'store'])->name('member.documents.store');
    Route::delete('/members/documents/{document}', [MemberDocumentController::class, 'destroy'])->name('member.documents.destroy');
    Route::get('/members/documents/{document}/download', [MemberDocumentController::class, 'download'])->name('member.documents.download');

    Route::post('/loans/{loan}/documents', [LoanDocumentController::class, 'store'])->name('loan.documents.store');
    Route::delete('/loans/documents/{document}', [LoanDocumentController::class, 'destroy'])->name('loan.documents.destroy');
    Route::get('/loans/documents/{document}/download', [LoanDocumentController::class, 'download'])->name('loan.documents.download');

    Route::resource('loan-payments', LoanPaymentController::class)->only(['index', 'create', 'store']);

    Route::get('/collections', [CollectionController::class, 'index'])->name('collections');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');

    Route::resource('loan-types', LoanTypeController::class);

    Route::resource('branches', BranchController::class);

    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    Route::get('/users/roles', [RoleController::class, 'index'])->name('users.roles.index');
    Route::get('/users/roles/create', [RoleController::class, 'create'])->name('users.roles.create');
    Route::post('/users/roles', [RoleController::class, 'store'])->name('users.roles.store');
    Route::get('/users/roles/{role}/edit', [RoleController::class, 'edit'])->name('users.roles.edit');
    Route::put('/users/roles/{role}', [RoleController::class, 'update'])->name('users.roles.update');
    Route::delete('/users/roles/{role}', [RoleController::class, 'destroy'])->name('users.roles.destroy');

    Route::resource('users', UserController::class);
    Route::post('/users/{user}/resend-credentials', [UserController::class, 'resendCredentials'])->name('users.resend-credentials');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
});
